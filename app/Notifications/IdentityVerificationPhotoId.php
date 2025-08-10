<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class IdentityVerificationPhotoId extends Notification implements ShouldQueue {
    use Queueable;

    protected $otp;

    public function __construct() {

    }

    public function via($notifiable): array {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('Your Check-In Verification')
            ->greeting("Hello, {$notifiable->name}!")
            ->line("Please Upload A photo for verification")
            ->line("If you didn't request this, please ignore this email.");
    }
}
