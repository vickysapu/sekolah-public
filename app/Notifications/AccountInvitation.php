<?php

namespace App\Notifications;

use App\Models\School;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountInvitation extends Notification
{
    public function __construct(public string $token, public School $school)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url(route('activation.show', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ], false));

        return (new MailMessage)
            ->subject('Undangan akun SEKOLAH - '.$this->school->name)
            ->greeting('Halo, '.$notifiable->name)
            ->line('Anda diundang bergabung di '.$this->school->name.' pada platform SEKOLAH.')
            ->action('Aktifkan akun', $url)
            ->line('Tautan berlaku 7 hari. Anda akan membuat password sendiri di halaman aktivasi.');
    }
}