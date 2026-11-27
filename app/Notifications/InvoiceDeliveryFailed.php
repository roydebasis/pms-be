<?php

namespace App\Notifications;

use App\Models\RentCharge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceDeliveryFailed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public RentCharge $charge,
        public string $error,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invoice delivery failed')
            ->line("Invoice #{$this->charge->id} could not be delivered.")
            ->line($this->error)
            ->line('Use the manual resend action after correcting the issue.');
    }

    public function toArray($notifiable): array
    {
        return [
            'rent_charge_id' => $this->charge->id,
            'error' => $this->error,
        ];
    }
}
