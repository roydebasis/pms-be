<?php

namespace App\Notifications;

use App\Models\RentIncrementProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RentIncrementProposalRaised extends Notification implements ShouldQueue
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
            ->subject('Rent increment awaiting your approval')
            ->line("Unit {$lease->unit->unit_number} is due a rent increment.")
            ->line("Current rent: {$this->proposal->current_rent}")
            ->line("Proposed rent: {$this->proposal->proposed_rent}")
            ->line("Effective from: {$this->proposal->effective_from->toFormattedDateString()}")
            ->action('Review proposal', url("/rent-increment-proposals/{$this->proposal->id}"));
    }

    public function toArray($notifiable): array
    {
        return [
            'proposal_id' => $this->proposal->id,
            'lease_id' => $this->proposal->lease_id,
            'current_rent' => $this->proposal->current_rent,
            'proposed_rent' => $this->proposal->proposed_rent,
        ];
    }
}
