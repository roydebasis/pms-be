<?php

namespace App\Actions;

use App\Models\RentCharge;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Renders an immutable invoice PDF into private storage (FR-RENT-12/DQ-27).
 */
class GenerateInvoicePdfAction
{
    public function execute(RentCharge $charge): string
    {
        if ($charge->invoice_pdf_path !== null && Storage::exists($charge->invoice_pdf_path)) {
            return $charge->invoice_pdf_path;
        }

        $html = view('invoices.rent', ['charge' => $charge->load('lease.unit.property')])->render();
        $path = "invoices/{$charge->organization_id}/charge-{$charge->id}.pdf";

        Storage::put($path, Pdf::loadHTML($html)->output());
        $charge->update(['invoice_pdf_path' => $path]);

        return $path;
    }
}
