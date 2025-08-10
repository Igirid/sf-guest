<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class CheckInReminder extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected Booking $booking)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('Check-In Reminder')
            ->greeting("Hello, {$notifiable->name}!")
            ->line("Your check-in date for is a booking is approaching.")
            ->line("You have booked #{$this->booking->listing->name} at {$this->booking->check_in_date}")
            ->line("Please ensure all necessary details are prepared.")
            ->action('View Booking', url('/api/bookings/' . $this->booking->id))
            ->line('Thank you for using our Stayfindar!');
    }

    public function toArray($notifiable): array {
        return [
            'message' => 'Check-in reminder for booking: ' . $this->booking->name,
        ];
    }
}
