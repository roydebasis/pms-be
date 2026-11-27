<?php

namespace App\Notifications;

use App\Models\RentCharge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class RentInvoiceAvailable extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public RentCharge $charge,
        public string $pdfPath,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your rent invoice is available')
            ->line('Your rent invoice for period '.$this->charge->period_start?->toDateString().' is attached.')
            ->line('Amount due: '.$this->charge->amount_due.' '.config('localization.currency', 'BDT'))
            ->attach(Storage::path($this->pdfPath), ['as' => 'invoice-'.$this->charge->id.'.pdf']);
    }

    public function toArray($notifiable): array
    {
        return [
            'rent_charge_id' => $this->charge->id,
            'lease_id' => $this->charge->lease_id,
            'amount_due' => $this->charge->amount_due,
            'due_date' => $this->charge->due_date?->toDateString(),
        ];
    }
}
