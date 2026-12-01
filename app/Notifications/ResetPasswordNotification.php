<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    /**
     * Build the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $expire = config('auth.passwords.users.expire');
        $name = $notifiable->name ?? 'Pengguna';

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi - RAM')
            ->greeting("Halo, {$name}!")
            ->line('Anda menerima email ini karena kami menerima permintaan pengaturan ulang kata sandi untuk akun Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line("Tautan ini berlaku selama {$expire} menit.")
            ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.')
            ->salutation("Salam,\n".config('app.name'));
    }
}
