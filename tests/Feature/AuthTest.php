<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\FeatureTestCase;

class AuthTest extends FeatureTestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'role' => 'student', 'name' => 'Mahasiswa Baru', 'email' => 'baru@kostkita.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'privacy' => '1',
        ], $over);
    }

    public function test_register_requires_explicit_privacy_consent(): void
    {
        $this->post('/daftar', $this->payload(['privacy' => null]))->assertSessionHasErrors('privacy');
        $this->assertDatabaseMissing('users', ['email' => 'baru@kostkita.test']);
    }

    public function test_student_can_register_and_is_logged_in(): void
    {
        $this->post('/daftar', $this->payload())->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'baru@kostkita.test')->first()->privacy_consented_at);
    }

    public function test_owner_must_provide_valid_whatsapp_number(): void
    {
        $this->post('/daftar', $this->payload(['role' => 'owner']))->assertSessionHasErrors('phone');
        $this->post('/daftar', $this->payload(['role' => 'owner', 'phone' => '12345']))->assertSessionHasErrors('phone');
        $this->post('/daftar', $this->payload(['role' => 'owner', 'phone' => '0812-3456-7890']))->assertRedirect(route('owner.dashboard'));
    }

    public function test_register_rejects_weak_password_and_duplicate_email(): void
    {
        $this->post('/daftar', $this->payload(['password' => 'abc', 'password_confirmation' => 'abc']))->assertSessionHasErrors('password');
        $this->post('/daftar', $this->payload(['email' => 'naya@kostkita.test']))->assertSessionHasErrors('email');
    }

    public function test_login_redirects_by_role(): void
    {
        $this->post('/masuk', ['email' => 'admin@kostkita.test', 'password' => 'password123'])->assertRedirect(route('admin.dashboard'));
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'owner1@kostkita.test', 'password' => 'password123'])->assertRedirect(route('owner.dashboard'));
    }

    public function test_wrong_password_is_rejected_and_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['email' => 'naya@kostkita.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->assertGuest();

        $res = $this->post('/masuk', ['email' => 'naya@kostkita.test', 'password' => 'password123']);
        $res->assertSessionHasErrors('email');
        $errors = session('errors');
        $message = is_array($errors) ? ($errors['default']['email'][0] ?? '') : $errors->first('email');
        $this->assertStringContainsString('Terlalu banyak', $message);
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $this->user('naya@kostkita.test')->update(['is_suspended' => true]);

        $this->post('/masuk', ['email' => 'naya@kostkita.test', 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_delete_own_account_with_password(): void
    {
        $user = $this->user('dewi@kostkita.test');

        $this->actingAs($user)->delete('/profil', ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->delete('/profil', ['current_password' => 'password123'])->assertRedirect(route('home'));
        $this->assertDatabaseMissing('users', ['email' => 'dewi@kostkita.test']);
    }

    public function test_google_login_is_blocked_politely_when_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get('/auth/google')->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_google_redirect_sets_state_and_points_to_google(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);

        $res = $this->get('/auth/google?role=owner');

        $res->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $this->assertNotEmpty(session('oauth.state'));
        $this->assertSame('owner', session('oauth.role'));
    }

    public function test_google_callback_rejects_wrong_state(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);

        $this->withSession(['oauth.state' => 'benar'])->get('/auth/google/callback?state=salah&code=abc')
            ->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_google_callback_creates_student_account_and_logs_in(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);
        \Illuminate\Support\Facades\Http::fake([
            'oauth2.googleapis.com/*'        => \Illuminate\Support\Facades\Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => \Illuminate\Support\Facades\Http::response(['sub' => 'g-123', 'email' => 'Google.User@gmail.com', 'email_verified' => true, 'name' => 'Google User']),
        ]);

        $this->withSession(['oauth.state' => 'abc', 'oauth.role' => 'student'])->get('/auth/google/callback?state=abc&code=xyz')->assertRedirect();

        $this->assertAuthenticated();
        $user = User::where('email', 'google.user@gmail.com')->firstOrFail();
        $this->assertSame('g-123', $user->google_id);
        $this->assertSame('student', $user->role);
        $this->assertFalse($user->password_set);
        $this->assertNotNull($user->privacy_consented_at);
    }

    public function test_google_callback_links_existing_account_by_email(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);
        \Illuminate\Support\Facades\Http::fake([
            'oauth2.googleapis.com/*'        => \Illuminate\Support\Facades\Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => \Illuminate\Support\Facades\Http::response(['sub' => 'g-999', 'email' => 'naya@kostkita.test', 'email_verified' => true, 'name' => 'Naya']),
        ]);

        $this->withSession(['oauth.state' => 'abc'])->get('/auth/google/callback?state=abc&code=xyz');

        $this->assertAuthenticatedAs($this->user('naya@kostkita.test'));
        $this->assertSame('g-999', $this->user('naya@kostkita.test')->google_id);
    }


    public function test_google_only_account_can_create_password_without_current_one(): void
    {
        $u = User::create(['name' => 'Akun Google', 'email' => 'g@kostkita.test', 'password' => \Illuminate\Support\Str::random(40), 'password_set' => false, 'google_id' => 'g-1']);

        $this->actingAs($u)->put(route('profile.password'), ['password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])->assertSessionHas('success');

        $this->assertTrue($u->fresh()->password_set);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandibaru123', $u->fresh()->password));
    }
}
