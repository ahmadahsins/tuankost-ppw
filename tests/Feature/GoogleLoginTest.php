<?php

namespace Tests\Feature;

use App\Mail\AccountActivityMail;
use App\Models\User;
use App\Notifications\NewGoogleUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_stores_state_and_invalid_callback_is_rejected(): void
    {
        config([
            'services.google.client_id' => 'tuankost-test',
            'services.google.client_secret' => 'test',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $response = $this->get(route('google.redirect'));
        $response->assertRedirect()->assertSessionHas('state');
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame(config('services.google.redirect'), $query['redirect_uri']);
        $this->assertSame(session('state'), $query['state']);

        $this->get(route('google.callback', ['state' => 'invalid']))
            ->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_new_google_account_queues_welcome_and_admin_notification(): void
    {
        Mail::fake();
        Notification::fake();
        $admin = $this->admin();
        $this->fakeGoogle();

        $this->withSession(['url.intended' => url('/rooms')])
            ->get(route('google.callback'))->assertRedirect('/rooms');

        $user = User::where('google_id', 'google-123')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::LEVEL_USER, $user->level);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        Mail::assertQueuedCount(1);
        Mail::assertQueued(AccountActivityMail::class, fn ($mail) => $mail->registered && $mail->viaGoogle);
        Notification::assertSentTo($admin, NewGoogleUser::class, fn ($notification, $channels) => $channels === ['mail', 'database']);
    }

    public function test_existing_admin_must_link_google_from_their_authenticated_account(): void
    {
        Mail::fake();
        Notification::fake();
        $admin = $this->admin();
        $this->fakeGoogle($admin->email);

        $this->get(route('google.callback'))->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);

        $this->actingAs($admin)->withSession(['google.link_user_id' => $admin->id])
            ->get(route('google.callback'))->assertRedirect('/dashboard');
        $this->assertSame('google-123', $admin->fresh()->google_id);
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();

        auth()->logout();
        $this->fakeGoogle($admin->email);
        $this->get(route('google.callback'))->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        Mail::assertQueued(AccountActivityMail::class, fn ($mail) => ! $mail->registered);
        Notification::assertNothingSent();
    }

    public function test_unverified_google_email_cannot_create_an_account(): void
    {
        $this->fakeGoogle(verified: false);

        $this->get(route('google.callback'))->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_can_view_and_mark_database_notifications_as_read(): void
    {
        $admin = $this->admin();
        $notification = new NewGoogleUser(123, 'Akun Google Uji', 'uji@example.test');
        $admin->notifyNow($notification, ['database']);
        $regular = User::create(['name' => 'User', 'email' => 'user@example.test', 'password' => 'password-uji']);

        $this->actingAs($regular)->get('/dashboard')->assertDontSee('Akun Google Uji');
        $this->post(route('notifications.read'))->assertForbidden();
        $this->actingAs($admin)->get('/dashboard')->assertSee('Akun Google Uji');
        $this->post(route('notifications.read'))->assertRedirect('/dashboard');
        $this->assertFalse($admin->unreadNotifications()->exists());
    }

    private function admin(): User
    {
        $user = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password-uji']);
        $user->level = User::LEVEL_ADMIN;
        $user->save();

        return $user;
    }

    private function fakeGoogle(string $email = 'google@example.test', bool $verified = true): void
    {
        Socialite::fake('google', (new GoogleUser)->setRaw(['email_verified' => $verified])->map([
            'id' => 'google-123',
            'name' => 'Akun Google Uji',
            'email' => $email,
            'avatar' => 'https://example.test/avatar.png',
        ]));
    }
}
