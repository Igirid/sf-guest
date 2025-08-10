<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class IdentityVerificationOTP extends Notification implements ShouldQueue {
    use Queueable;

    protected $otp;

    public function __construct($otp) {
        $this->otp = $otp;
    }

    public function via($notifiable): array {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('Your Check-In OTP')
            ->greeting("Hello, {$notifiable->name}!")
            ->line("Your OTP for check-in verification is: **{$this->otp}**")
            ->line("Enter this code to confirm your identity.")
            ->line("If you didn't request this, please ignore this email.");
    }
}
