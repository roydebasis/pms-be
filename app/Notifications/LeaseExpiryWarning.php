<?php

namespace App\Notifications;

use App\Models\Lease;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaseExpiryWarning extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lease $lease) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Lease expiring soon')
            ->line('Your lease ends on '.$this->lease->end_date?->toFormattedDateString().'.');
    }

    public function toArray($notifiable): array
    {
        return [
            'lease_id' => $this->lease->id,
            'end_date' => $this->lease->end_date?->toDateString(),
        ];
    }
}
