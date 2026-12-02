<?php

namespace App\Http\Controllers;

use App\Mail\AccountActivityMail;
use App\Models\User;
use App\Notifications\NewGoogleUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GoogleController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $request->session()->forget('google.link_user_id');

        return Socialite::driver('google')->redirect();
    }

    public function link(Request $request): RedirectResponse
    {
        $request->session()->put('google.link_user_id', $request->user()->getKey());

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $linkUserId = $request->session()->pull('google.link_user_id');
        $signedInUserId = $request->user()?->getKey();

        if ($linkUserId !== $signedInUserId) {
            return $this->failure($request, 'Sesi Google berubah. Silakan mulai lagi.');
        }

        try {
            $profile = Socialite::driver('google')->user();
        } catch (\Exception) {
            return $this->failure($request, 'Login Google gagal atau dibatalkan. Silakan coba lagi.');
        }

        $googleId = $profile->getId();
        $email = Str::lower(trim((string) $profile->getEmail()));

        if (! is_string($googleId) || $googleId === '' || strlen($googleId) > 255
            || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($profile->getRaw()['email_verified'] ?? false) !== true) {
            return $this->failure($request, 'Google tidak memberikan identitas dan email terverifikasi.');
        }

        $avatar = $profile->getAvatar();
        $avatar = is_string($avatar) && str_starts_with($avatar, 'https://') && filter_var($avatar, FILTER_VALIDATE_URL)
            ? $avatar
            : null;

        try {
            $user = DB::transaction(function () use ($linkUserId, $googleId, $email, $avatar, $profile) {
                if ($linkUserId !== null) {
                    $user = User::whereKey($linkUserId)->lockForUpdate()->firstOrFail();

                    if (Str::lower($user->email) !== $email || ($user->google_id !== null && $user->google_id !== $googleId)) {
                        throw new ConflictHttpException('Gunakan akun Google dengan email yang sama seperti akun TuanKost.');
                    }
                } else {
                    $user = User::where('google_id', $googleId)->first();

                    if (! $user && User::where('email', $email)->exists()) {
                        throw new ConflictHttpException('Email sudah terdaftar. Masuk dengan kata sandi lalu hubungkan Google dari Dashboard.');
                    }

                    $user ??= new User([
                        'name' => Str::limit(trim((string) $profile->getName()) ?: $email, 255, ''),
                        'email' => $email,
                    ]);
                }

                $user->google_id = $googleId;
                $user->avatar = $avatar;

                if (Str::lower($user->email) === $email) {
                    $user->email_verified_at ??= now();
                }

                $user->save();

                return $user;
            }, 3);
        } catch (ConflictHttpException $exception) {
            return $this->failure($request, $exception->getMessage());
        } catch (UniqueConstraintViolationException) {
            return $this->failure($request, 'Identitas Google atau email sudah terdaftar. Silakan coba lagi.');
        }

        if ($linkUserId !== null) {
            return to_route('dashboard')->with('success', 'Akun Google berhasil dihubungkan.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->wasRecentlyCreated) {
            Mail::to($user->email)->queue(new AccountActivityMail(
                name: $user->name,
                registered: true,
                occurredAt: now()->timezone('Asia/Jakarta')->format('d-m-Y H:i:s').' WIB',
                viaGoogle: true,
            ));
            Notification::send(
                User::where('level', User::LEVEL_ADMIN)->get(),
                new NewGoogleUser($user->id, $user->name, $user->email),
            );
        }

        return redirect()->intended(route('dashboard'));
    }

    private function failure(Request $request, string $message): RedirectResponse
    {
        return to_route($request->user() ? 'dashboard' : 'login')->withErrors(['google' => $message]);
    }
}
