<?php

namespace App\Notifications;

use App\Models\RentCharge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RentDueReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RentCharge $charge) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rent due soon')
            ->line('Your rent of '.$this->charge->amount_due.' is due on '.$this->charge->due_date?->toFormattedDateString().'.');
    }

    public function toArray($notifiable): array
    {
        return [
            'charge_id' => $this->charge->id,
            'lease_id' => $this->charge->lease_id,
            'due_date' => $this->charge->due_date?->toDateString(),
            'amount_due' => $this->charge->amount_due,
        ];
    }
}
