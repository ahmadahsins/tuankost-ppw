<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewGoogleUser extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $userId, public string $name, public string $email)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengguna Baru Mendaftar via Google')
            ->line('Ada pengguna baru TuanKost yang mendaftar menggunakan akun Google.')
            ->line('Nama: '.$this->name)
            ->line('Email: '.$this->email)
            ->action('Buka Dashboard', route('dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'user_id' => $this->userId,
            'nama' => $this->name,
            'email' => $this->email,
            'pesan' => 'Pengguna baru mendaftar via Google: '.$this->name,
        ];
    }
}
