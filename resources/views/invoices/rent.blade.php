<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Invoice #{{ $charge->id }}</title></head>
<body>
<h1>Rent Invoice #{{ $charge->id }}</h1>
<p>Organization: {{ $charge->lease->unit->property->name ?? '' }}</p>
<p>Period: {{ app(\App\Modules\Localization\Money::class)->uiDate($charge->period_start) }} – {{ app(\App\Modules\Localization\Money::class)->uiDate($charge->period_end) }}</p>
<p>Due date: {{ app(\App\Modules\Localization\Money::class)->uiDate($charge->due_date) }}</p>
<p>Amount due: {{ $charge->amount_due }} {{ $charge->currency }}</p>
@if((float) $charge->vat_amount > 0)
<p>VAT ({{ $charge->vat_rate }}%): {{ $charge->vat_amount }} {{ $charge->currency }}</p>
<p>Total: {{ (float) $charge->amount_due + (float) $charge->vat_amount }} {{ $charge->currency }}</p>
@endif
<p>Amount paid: {{ $charge->amount_paid }}</p>
<p>Status: {{ $charge->status }}</p>
</body>
</html>
