<?php

namespace Tests\Feature;

use App\Mail\AdminAccessRequestDecisionMail;
use App\Mail\AdminAccessRequestReceivedMail;
use App\Mail\AdminAccessRequestReviewMail;
use App\Mail\AdminAccessRequestVerificationMail;
use App\Models\AdminAccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Mail::fake();
    }

    public function test_login_links_to_a_request_form_that_never_asks_for_a_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('admin-access.request'));

        $this->get(route('admin-access.request'))
            ->assertOk()
            ->assertSee('Work email address')
            ->assertSee('Why do you need access?')
            ->assertSee('No password needed.')
            ->assertDontSee('name="password"', false);
    }

    public function test_guest_must_confirm_email_before_request_enters_review_queue(): void
    {
        $admin = $this->makeAdmin('owner@example.test');
        $this->makeAdmin('second-owner@example.test');

        $this->post(route('admin-access.request.store'), [
            'name' => 'Alex Applicant',
            'email' => 'Alex.Applicant@example.test',
            'reason' => 'I manage branch reporting.',
        ])->assertRedirect(route('admin-access.request-sent'));

        $accessRequest = AdminAccessRequest::query()->firstOrFail();
        $this->assertSame('alex.applicant@example.test', $accessRequest->email);
        $this->assertSame(AdminAccessRequest::PENDING, $accessRequest->status);
        $this->assertNull($accessRequest->email_verified_at);
        $this->assertNull($accessRequest->admin_notified_at);
        $this->assertNotNull($accessRequest->verification_token_hash);

        $verificationMail = null;
        Mail::assertSent(AdminAccessRequestVerificationMail::class, function ($mail) use (&$verificationMail, $accessRequest) {
            $verificationMail = $mail;

            return $mail->accessRequest->is($accessRequest) && $mail->token !== '';
        });
        Mail::assertNotSent(AdminAccessRequestReviewMail::class);
        Mail::assertNotSent(AdminAccessRequestReceivedMail::class);

        $token = $verificationMail->token;
        $this->get(route('admin-access.verify', ['token' => $token]))
            ->assertOk()
            ->assertSee('Confirm this is your email');
        $this->assertNull($accessRequest->fresh()->email_verified_at, 'Opening an email link must not change request state.');

        $this->post(route('admin-access.confirm-email', ['token' => $token]))
            ->assertRedirect(route('admin-access.in-review'));

        $accessRequest->refresh();
        $this->assertNotNull($accessRequest->email_verified_at);
        $this->assertNotNull($accessRequest->admin_notified_at);
        $this->assertNotNull($accessRequest->receipt_email_sent_at);
        $this->assertNull($accessRequest->verification_token_hash, 'A completed verification token must be consumed.');
        $this->assertDatabaseMissing('users', ['email' => 'alex.applicant@example.test']);

        $this->assertCount(2, Mail::sent(AdminAccessRequestReviewMail::class));
        Mail::assertSent(AdminAccessRequestReceivedMail::class, fn ($mail) => $mail->accessRequest->is($accessRequest));
    }

    public function test_approval_sends_a_one_time_setup_link_and_activates_new_admin_after_password_is_set(): void
    {
        $admin = $this->makeAdmin('owner@example.test');
        $accessRequest = $this->verifiedRequest('new-admin@example.test');

        $this->actingAs($admin)
            ->get(route('admin.access-requests.index'))
            ->assertOk()
            ->assertSee('new-admin@example.test');

        $this->post(route('admin.access-requests.approve', $accessRequest))
            ->assertRedirect(route('admin.access-requests.show', $accessRequest))
            ->assertSessionHas('success');

        $accessRequest->refresh();
        $this->assertSame(AdminAccessRequest::APPROVED, $accessRequest->status);
        $this->assertNull($accessRequest->account_activated_at);
        $this->assertNotNull($accessRequest->setup_token_hash);
        $this->assertNotNull($accessRequest->decision_email_sent_at);
        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.test']);

        $decisionMail = null;
        Mail::assertSent(AdminAccessRequestDecisionMail::class, function ($mail) use (&$decisionMail, $accessRequest) {
            $decisionMail = $mail;

            return $mail->approved
                && ! $mail->existingAccount
                && $mail->accessRequest->is($accessRequest)
                && filled($mail->setupUrl);
        });

        $setupPath = parse_url($decisionMail->setupUrl, PHP_URL_PATH);
        $token = basename($setupPath);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('admin-access.setup', ['token' => $token]))
            ->assertOk()
            ->assertSee('Choose your password')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->post(route('admin-access.setup.store', ['token' => $token]), [
            'password' => 'new-secure-password-2040',
            'password_confirmation' => 'new-secure-password-2040',
        ])->assertRedirect(route('admin-access.setup-complete'));

        $user = User::query()->where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('new-secure-password-2040', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($accessRequest->fresh()->account_activated_at);
        $this->assertNull($accessRequest->fresh()->setup_token_hash);
        $this->get(route('admin-access.setup', ['token' => $token]))
            ->assertOk()
            ->assertSee('This setup link is unavailable');

        $this->post(route('login.attempt'), [
            'email' => 'new-admin@example.test',
            'password' => 'new-secure-password-2040',
        ])->assertRedirect(route('admin.overview'))->assertSessionHasNoErrors();
    }

    public function test_approval_promotes_an_existing_account_without_changing_its_password(): void
    {
        $admin = $this->makeAdmin('owner@example.test');
        $existing = User::factory()->create([
            'name' => 'Existing Account',
            'email' => 'existing@example.test',
            'password' => Hash::make('existing-account-password'),
        ]);
        $accessRequest = $this->verifiedRequest('existing@example.test');

        $this->actingAs($admin)
            ->post(route('admin.access-requests.approve', $accessRequest))
            ->assertRedirect(route('admin.access-requests.show', $accessRequest));

        $existing->refresh();
        $this->assertTrue($existing->is_admin);
        $this->assertTrue(Hash::check('existing-account-password', $existing->password));
        $this->assertNotNull($accessRequest->fresh()->account_activated_at);

        Mail::assertSent(AdminAccessRequestDecisionMail::class, fn ($mail) => $mail->approved
            && $mail->existingAccount
            && $mail->setupUrl === null);
    }

    public function test_declining_sends_the_optional_note_to_the_applicant(): void
    {
        $admin = $this->makeAdmin('owner@example.test');
        $accessRequest = $this->verifiedRequest('declined@example.test');

        $this->actingAs($admin)
            ->from(route('admin.access-requests.show', $accessRequest))
            ->post(route('admin.access-requests.decline', $accessRequest), [
                'decision_note' => 'Please contact your manager before requesting again.',
            ])
            ->assertRedirect(route('admin.access-requests.show', $accessRequest))
            ->assertSessionHas('success');

        $this->assertSame(AdminAccessRequest::DECLINED, $accessRequest->fresh()->status);
        Mail::assertSent(AdminAccessRequestDecisionMail::class, fn ($mail) => ! $mail->approved
            && $mail->accessRequest->decision_note === 'Please contact your manager before requesting again.');
    }

    public function test_only_admins_can_review_and_unverified_requests_cannot_be_approved(): void
    {
        $this->get(route('admin.access-requests.index'))->assertRedirect(route('login'));

        $nonAdmin = User::factory()->create();
        $this->actingAs($nonAdmin)->get(route('admin.access-requests.index'))->assertForbidden();

        $admin = $this->makeAdmin('owner@example.test');
        $unverified = AdminAccessRequest::query()->create([
            'name' => 'Unverified Applicant',
            'email' => 'unverified@example.test',
            'status' => AdminAccessRequest::PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.access-requests.show', $unverified))
            ->assertOk()
            ->assertDontSee('Approve access');

        $this->from(route('admin.access-requests.show', $unverified))
            ->post(route('admin.access-requests.approve', $unverified))
            ->assertRedirect(route('admin.access-requests.show', $unverified))
            ->assertSessionHasErrors('decision');

        $this->assertSame(AdminAccessRequest::PENDING, $unverified->fresh()->status);
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.test']);
    }

    public function test_log_only_mail_transport_does_not_claim_a_confirmation_email_was_delivered(): void
    {
        config(['mail.default' => 'log']);

        $this->from(route('admin-access.request'))
            ->post(route('admin-access.request.store'), [
                'name' => 'Mail Test',
                'email' => 'mail-test@example.test',
            ])
            ->assertRedirect(route('admin-access.request'))
            ->assertSessionHasErrors('delivery');

        $this->assertDatabaseHas('admin_access_requests', [
            'email' => 'mail-test@example.test',
            'status' => AdminAccessRequest::PENDING,
        ]);
        Mail::assertNotSent(AdminAccessRequestVerificationMail::class);
    }

    public function test_approval_email_delivery_failure_can_be_retried_without_approving_twice(): void
    {
        $admin = $this->makeAdmin('owner@example.test');
        $accessRequest = $this->verifiedRequest('retry@example.test');
        config(['mail.default' => 'log']);

        $this->actingAs($admin)
            ->post(route('admin.access-requests.approve', $accessRequest))
            ->assertRedirect(route('admin.access-requests.show', $accessRequest))
            ->assertSessionHas('warning');

        $accessRequest->refresh();
        $this->assertSame(AdminAccessRequest::APPROVED, $accessRequest->status);
        $this->assertNull($accessRequest->decision_email_sent_at);
        $failedTokenHash = $accessRequest->setup_token_hash;
        $this->assertNotNull($failedTokenHash);
        Mail::assertNotSent(AdminAccessRequestDecisionMail::class);

        config(['mail.default' => 'smtp']);
        $this->post(route('admin.access-requests.resend-decision', $accessRequest))
            ->assertRedirect(route('admin.access-requests.show', $accessRequest))
            ->assertSessionHas('success');

        $accessRequest->refresh();
        $this->assertNotNull($accessRequest->decision_email_sent_at);
        $this->assertNotSame($failedTokenHash, $accessRequest->setup_token_hash);
        Mail::assertSent(AdminAccessRequestDecisionMail::class, fn ($mail) => $mail->approved
            && filled($mail->setupUrl));
    }

    private function makeAdmin(string $email): User
    {
        $admin = User::factory()->create(['email' => $email]);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function verifiedRequest(string $email): AdminAccessRequest
    {
        return AdminAccessRequest::query()->create([
            'name' => 'Verified Applicant',
            'email' => $email,
            'reason' => 'Access needed for reporting.',
            'status' => AdminAccessRequest::PENDING,
            'email_verified_at' => now(),
            'admin_notified_at' => now(),
            'receipt_email_sent_at' => now(),
        ]);
    }
}
