<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\QueuedPasswordReset;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class FoundationAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_customer_can_sign_in_and_out_and_is_forbidden_from_admin(): void
    {
        $customer = User::factory()->create();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/login', ['email' => $customer->email, 'password' => 'foundation-test-password'])
            ->assertRedirect('/account');

        $this->assertAuthenticatedAs($customer);
        $this->get('/account')->assertOk()->assertSeeText($customer->name);
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_sign_in_does_not_expose_unknown_accounts_and_throttles_failures(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, 'absent@example.test'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'incorrect'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'foundation-test-password'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_registers_customer_and_requires_signed_email_verification(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Foundation Customer',
            'email' => 'CUSTOMER@example.test',
            'password' => 'fixture-password',
            'password_confirmation' => 'fixture-password',
        ])->assertRedirect('/verify-email');

        $user = User::where('email', 'customer@example.test')->firstOrFail();
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->can('admin.access'));
        $this->get('/account')->assertRedirect('/verify-email');

        $parameters = ['id' => $user->id, 'hash' => sha1($user->email)];
        $this->get(route('verification.verify', $parameters))->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), $parameters))
            ->assertRedirect('/account');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_password_reset_changes_password_and_revokes_the_previous_session_version(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, QueuedPasswordReset::class);

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-fixture-password',
            'password_confirmation' => 'new-fixture-password',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('new-fixture-password', $user->password));
        $this->assertSame(1, $user->auth_version);

        $this->actingAs($user)
            ->withSession(['identity.version' => 0])
            ->get('/account')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_staff_requires_mfa_and_rejects_the_same_code_twice(): void
    {
        $this->seed();
        $totp = new Google2FA;
        $secret = $totp->generateSecretKey(32);
        $user = User::factory()->create();
        $user->forceFill(['totp_secret' => $secret])->save();
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());
        $this->assertNotSame($secret, $user->getRawOriginal('totp_secret'));

        $login = ['email' => $user->email, 'password' => 'foundation-test-password'];

        $this->post('/login', $login)->assertSessionHasErrors('email');
        $this->post('/admin/login', $login)->assertRedirect('/admin/mfa');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/mfa')->assertOk()->assertDontSee($secret);
        $this->post('/admin/mfa', ['code' => 'bad-input'])->assertSessionHasErrors('code');

        $step = $totp->getTimestamp();
        $code = $totp->oathTotp($secret, $step);
        $this->post('/admin/mfa', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertSame($step, $user->fresh()->totp_last_step);
        $this->get('/admin')->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/admin/login', $login)->assertRedirect('/admin/mfa');
        $this->post('/admin/mfa', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_removing_staff_role_blocks_an_active_staff_session(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $user->forceFill([
            'totp_secret' => (new Google2FA)->generateSecretKey(32),
            'auth_version' => 1,
        ])->save();
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());

        $this->actingAs($user)->withSession([
            'identity.version' => 1,
            'staff.verified' => [$user->id, 1],
        ])->get('/admin')->assertOk();

        $user->roles()->detach();
        $this->get('/admin')->assertForbidden();
    }

    public function test_operator_revokes_existing_customer_sessions(): void
    {
        $user = User::factory()->create();

        $this->artisan('identity:revoke-sessions', ['email' => $user->email])->assertSuccessful();

        $this->actingAs($user->fresh())
            ->withSession(['identity.version' => 0])
            ->get('/account')
            ->assertRedirect('/login');
        $this->assertGuest();
    }
}
