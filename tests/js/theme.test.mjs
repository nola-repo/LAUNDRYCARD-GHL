import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../public/js/theme.js', import.meta.url), 'utf8');
const storageKey = 'laundrycard.theme';
function events(target = {}) {
  const listeners = new Map();
  return Object.assign(target, {
    addEventListener(name, callback) { listeners.set(name, [...(listeners.get(name) || []), callback]); },
    emit(name, event = {}) { for (const callback of listeners.get(name) || []) callback(event); },
  });
}
function boot({ saved = null, dark = false, reduced = false, blocked = false, animate = false, broken = false } = {}) {
  const classes = new Set();
  const style = new Map();
  const root = { dataset: {}, classList: { add: name => classes.add(name), remove: name => classes.delete(name) }, style: { setProperty: (key, value) => style.set(key, value) } };
  const buttons = Array.from({ length: 2 }, () => events({
    hidden: true, label: { textContent: '' }, attributes: {},
    setAttribute(name, value) { this.attributes[name] = value; },
    querySelector() { return this.label; },
    getBoundingClientRect() { return { left: 20, top: 30, width: 44, height: 44 }; },
  }));
  const system = events({ matches: dark });
  const motion = events({ matches: reduced });
  const window = events({ matchMedia: query => query.includes('color-scheme') ? system : motion });
  const meta = { setAttribute(name, value) { this[name] = value; } };
  const document = events({ documentElement: root, hidden: false, querySelector: () => meta, querySelectorAll: () => document.loaded ? buttons : [] });
  const storage = new Map(saved === null ? [] : [[storageKey, saved]]);
  const localStorage = {
    getItem(key) { if (blocked) throw Error('Storage disabled'); return storage.get(key) ?? null; },
    setItem(key, value) { if (blocked) throw Error('Storage disabled'); storage.set(key, value); },
  };
  const transitions = [];
  if (animate || broken) document.startViewTransition = callback => {
    if (broken) throw Error('Transition unavailable');
    let finish;
    const transition = { callback, skipped: false, ready: Promise.resolve(), finished: new Promise(resolve => { finish = resolve; }), skipTransition() { this.skipped = true; }, finish: () => finish() };
    transitions.push(transition);
    return transition;
  };
  runInNewContext(source, { window, document, localStorage, innerWidth: 1280, innerHeight: 800, Math });
  function ready() { document.loaded = true; document.emit('DOMContentLoaded'); }
  return { root, buttons, system, motion, window, document, meta, storage, classes, style, transitions, ready, click: () => buttons[0].emit('click') };
}

test('applies the saved theme before controls exist, then gives every control the correct action name', () => {
  const app = boot({ saved: 'light', dark: true });
  assert.equal(app.root.dataset.theme, 'light');
  app.ready();
  for (const button of app.buttons) {
    assert.equal(button.hidden, false);
    assert.equal(button.attributes['aria-label'], 'Switch to dark mode');
    assert.equal(button.label.textContent, 'Switch to dark mode');
  }
});

test('follows system changes until an explicit selection is made and persisted', () => {
  const app = boot({ saved: 'unexpected' });
  app.ready();
  app.system.matches = true;
  app.system.emit('change');
  assert.equal(app.root.dataset.theme, 'dark');
  app.click();
  assert.equal(app.storage.get(storageKey), 'light');
  app.system.emit('change');
  assert.equal(app.root.dataset.theme, 'light');
  assert.equal(boot({ saved: app.storage.get(storageKey), dark: true }).root.dataset.theme, 'light');
});

test('storage denial never prevents switching', () => {
  const app = boot({ blocked: true, dark: true });
  app.ready();
  app.click();
  assert.equal(app.root.dataset.theme, 'light');
  assert.equal(app.meta.content, '#f1f0f2');
});

test('synchronizes another tab and falls back to the system when its preference is cleared', () => {
  const app = boot({ saved: 'dark' });
  app.ready();
  app.window.emit('storage', { key: 'unrelated', newValue: 'light' });
  assert.equal(app.root.dataset.theme, 'dark');
  app.window.emit('storage', { key: storageKey, newValue: 'light' });
  assert.equal(app.root.dataset.theme, 'light');
  app.system.matches = true;
  app.window.emit('storage', { key: null, newValue: null });
  assert.equal(app.root.dataset.theme, 'dark');
});

test('restored browser history reads the latest persisted choice', () => {
  const app = boot({ saved: 'light' });
  app.ready();
  app.storage.set(storageKey, 'dark');
  app.window.emit('pageshow', { persisted: true });
  assert.equal(app.root.dataset.theme, 'dark');
});

test('reduced motion and unsupported or failing transitions apply immediately', () => {
  for (const options of [{ reduced: true, animate: true }, {}, { broken: true }]) {
    const app = boot(options);
    app.ready();
    app.click();
    assert.equal(app.root.dataset.theme, 'dark');
    assert.equal(app.classes.has('theme-revealing'), false);
    assert.equal(app.transitions.length, 0);
  }
});

test('a reveal originates from the button and clears itself on completion', async () => {
  const app = boot({ animate: true });
  app.ready();
  app.click();
  assert.equal(app.style.get('--theme-x'), '42px');
  assert.equal(app.style.get('--theme-y'), '52px');
  assert.ok(parseInt(app.style.get('--theme-radius')) > 1280);
  const transition = app.transitions[0];
  transition.callback();
  assert.equal(app.root.dataset.theme, 'dark');
  transition.finish();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(app.classes.has('theme-revealing'), false);
});

test('rapid presses ignore stale callbacks and preserve the latest reveal', async () => {
  const app = boot({ animate: true });
  app.ready();
  app.click();
  const first = app.transitions[0];
  app.click();
  first.callback();
  assert.equal(first.skipped, true);
  assert.equal(app.root.dataset.theme, 'light');
  app.click();
  const latest = app.transitions[1];
  latest.callback();
  first.finish();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(app.root.dataset.theme, 'dark');
  assert.equal(app.classes.has('theme-revealing'), true);
  latest.finish();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(app.classes.has('theme-revealing'), false);
});

test('hiding the page or enabling reduced motion cancels an active reveal safely', () => {
  for (const reason of ['hidden', 'reduced']) {
    const app = boot({ animate: true });
    app.ready();
    app.click();
    if (reason === 'hidden') { app.document.hidden = true; app.document.emit('visibilitychange'); }
    else { app.motion.matches = true; app.motion.emit('change'); }
    assert.equal(app.transitions[0].skipped, true);
    assert.equal(app.root.dataset.theme, 'dark');
    assert.equal(app.classes.has('theme-revealing'), false);
  }
});
