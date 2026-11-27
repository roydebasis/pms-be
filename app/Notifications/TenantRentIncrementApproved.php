<?php

namespace App\Notifications;

use App\Models\RentIncrementProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantRentIncrementApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RentIncrementProposal $proposal) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $lease = $this->proposal->lease;

        return (new MailMessage)
            ->subject('Your rent is changing')
            ->line("Your rent for unit {$lease->unit->unit_number} is being updated.")
            ->line("Previous rent: {$this->proposal->current_rent}")
            ->line("New rent: {$this->proposal->approved_rent}")
            ->line("Effective from: {$this->proposal->effective_from->toFormattedDateString()}")
            ->line('Please reach out to your property manager if you have any questions.');
    }

    public function toArray($notifiable): array
    {
        return [
            'proposal_id' => $this->proposal->id,
            'lease_id' => $this->proposal->lease_id,
            'previous_rent' => $this->proposal->current_rent,
            'new_rent' => $this->proposal->approved_rent,
            'effective_from' => $this->proposal->effective_from->toDateString(),
        ];
    }
}
