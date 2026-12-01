@props(['id'])
<button type="button" {{ $attributes->class(['theme-toggle']) }} data-theme-toggle aria-label="Switch color theme" hidden>
  <svg class="theme-toggle-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
    <defs><mask id="{{ $id }}-eclipse"><rect width="24" height="24" fill="white"/><circle class="theme-toggle-cutout" cx="20" cy="4" r="8" fill="black"/></mask></defs>
    <g mask="url(#{{ $id }}-eclipse)"><circle class="theme-toggle-disc" cx="12" cy="12" r="5" fill="currentColor"/></g>
    <path class="theme-toggle-rays" d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4 19 5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
    <path class="theme-toggle-star" d="m19 3 .7 1.8L21.5 5l-1.8.7L19 7.5l-.7-1.8L16.5 5l1.8-.2Z" fill="currentColor"/>
  </svg>
  <span class="theme-toggle-tip" aria-hidden="true" data-theme-label>Switch color theme</span>
</button>
