<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetOtpNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $otp)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Lupa Kata Sandi ASKI-PTMA')
            ->greeting('Halo '.($notifiable->name ?: 'Pengguna ASKI-PTMA').',')
            ->line('Gunakan kode OTP berikut untuk memverifikasi permintaan pengaturan ulang kata sandi:')
            ->line('### '.$this->otp)
            ->line('Kode berlaku selama 10 menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.')
            ->salutation('Salam, ASKI-PTMA');
    }
}
