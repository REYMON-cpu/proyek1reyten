<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email berisi link membuat kata sandi baru (bahasa Indonesia). */
class ResetSandi extends Notification
{
    public function __construct(private string $link) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi GoPet')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun GoPet Anda.')
            ->action('Buat Kata Sandi Baru', $this->link)
            ->line('Link ini berlaku selama 60 menit dan hanya bisa dipakai sekali.')
            ->line('Kalau Anda tidak meminta ini, abaikan saja email ini. Kata sandi Anda tidak berubah.')
            ->salutation('Salam hangat, Tim GoPet Bandung');
    }
}
