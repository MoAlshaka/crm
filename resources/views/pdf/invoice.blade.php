@php
    $t = fn ($key) => __('crm.pdf.'.$key);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: naskh, sans-serif; font-size: 11px; color: #111827; }
        .doc-title { font-size: 20px; font-weight: bold; color: #4f46e5; margin: 6px 0 2px; }
        .meta { font-size: 10px; color: #4b5563; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.items th { background: #eef2ff; color: #3730a3; font-size: 10px; padding: 6px; border: 1px solid #c7d2fe; }
        table.items td { padding: 6px; border: 1px solid #e5e7eb; font-size: 10px; }
        .totals { width: 45%; margin-top: 10px; margin-inline-start: auto; }
        .totals td { padding: 4px 6px; font-size: 10px; }
        .totals .grand { font-size: 12px; font-weight: bold; color: #4338ca; border-top: 1px solid #c7d2fe; }
        .box { border: 1px solid #e5e7eb; padding: 8px; margin-top: 10px; font-size: 10px; }
        .muted { color: #6b7280; }
        .footer { position: fixed; bottom: -10px; font-size: 8px; color: #9ca3af; text-align: center; width: 100%; }
    </style>
</head>
<body>
@include('pdf.partials.letterhead', ['tenant' => $tenant])

<div class="doc-title">{{ $t('invoice') }}</div>
<div class="meta">
    {{ $t('date') }}: {{ $document->issue_date?->format('Y-m-d') }}
    @if ($document->due_date) · {{ $t('due_date') }}: {{ $document->due_date->format('Y-m-d') }} @endif
    · {{ __('crm.invoices.number') }}: {{ $document->number }}
</div>

<div class="box">
    <strong>{{ $t('bill_to') }}:</strong>
    {{ $document->company?->name ?? $document->contact?->fullName() ?? '-' }}
    @if ($document->company?->address) — {{ $document->company->address }} @endif
    @if ($document->company?->tax_number) — {{ $t('tax_number') }}: {{ $document->company->tax_number }} @endif
    @if ($document->contact?->phone) — {{ $document->contact->phone }} @endif
</div>

<table class="items">
    <thead>
        <tr>
            <th style="width:5%">#</th>
            <th>{{ $t('item') }}</th>
            <th style="width:10%">{{ $t('qty') }}</th>
            <th style="width:15%">{{ $t('price') }}</th>
            <th style="width:12%">{{ $t('discount') }}</th>
            <th style="width:10%">{{ $t('tax') }}</th>
            <th style="width:15%">{{ $t('total') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($document->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ num($item->quantity, 2) }}</td>
                <td>{{ num($item->unit_price) }}</td>
                <td>{{ num($item->line_discount) }}</td>
                <td>{{ num($item->line_tax) }}</td>
                <td>{{ num($item->line_total) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td class="muted">{{ $t('subtotal') }}</td><td style="text-align:left">{{ money($document->subtotal, $document->currency) }}</td></tr>
    <tr><td class="muted">{{ $t('discount') }}</td><td style="text-align:left">{{ money($document->discount_amount, $document->currency) }}</td></tr>
    <tr><td class="muted">{{ $t('tax') }}</td><td style="text-align:left">{{ money($document->tax_amount, $document->currency) }}</td></tr>
    <tr class="grand"><td>{{ $t('total') }}</td><td style="text-align:left">{{ money($document->total, $document->currency) }}</td></tr>
    <tr><td class="muted">{{ __('crm.invoices.amount_paid') }}</td><td style="text-align:left">{{ money($document->amount_paid, $document->currency) }}</td></tr>
    <tr><td class="muted">{{ __('crm.invoices.balance') }}</td><td style="text-align:left">{{ money($document->balance, $document->currency) }}</td></tr>
</table>

@if ($document->notes)
    <div class="box"><strong>{{ $t('notes') }}:</strong><br>{{ $document->notes }}</div>
@endif
@if ($document->terms)
    <div class="box"><strong>{{ $t('terms') }}:</strong><br>{{ $document->terms }}</div>
@endif

<div class="footer">{{ $tenant?->name }} — {{ $t('thanks') }}</div>
</body>
</html>
