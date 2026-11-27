<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Invoice #{{ $charge->id }}</title></head>
<body>
<h1>Rent Invoice #{{ $charge->id }}</h1>
<p>Organization: {{ $charge->lease->unit->property->name ?? '' }}</p>
<p>Period: {{ $charge->period_start?->toDateString() }} – {{ $charge->period_end?->toDateString() }}</p>
<p>Due date: {{ $charge->due_date?->toDateString() }}</p>
<p>Amount due: {{ $charge->amount_due }} {{ config('localization.currency', 'BDT') }}</p>
<p>Amount paid: {{ $charge->amount_paid }}</p>
<p>Status: {{ $charge->status }}</p>
</body>
</html>
