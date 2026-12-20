@php
    $logoPath = $tenant?->logo_path ? storage_path('app/public/'.$tenant->logo_path) : null;
@endphp
<table style="width:100%; border-bottom:2px solid #4f46e5; padding-bottom:8px; margin-bottom:14px;">
    <tr>
        <td style="width:60%; vertical-align:top;">
            <div style="font-size:18px; font-weight:bold; color:#111827;">{{ $tenant?->name }}</div>
            @if ($tenant?->legal_name)
                <div style="font-size:10px; color:#6b7280;">{{ $tenant->legal_name }}</div>
            @endif
            <div style="font-size:10px; color:#374151; margin-top:4px;">
                {{ $tenant?->address }}{{ $tenant?->city ? ' — '.$tenant->city : '' }}
            </div>
            <div style="font-size:10px; color:#374151;">
                @if ($tenant?->phone) {{ __('crm.pdf.phone') }}: {{ $tenant->phone }} @endif
                @if ($tenant?->email) · {{ __('crm.pdf.email') }}: {{ $tenant->email }} @endif
            </div>
            @if ($tenant?->tax_number)
                <div style="font-size:10px; color:#374151;">{{ __('crm.pdf.tax_number') }}: {{ $tenant->tax_number }}</div>
            @endif
        </td>
        <td style="width:40%; text-align:left; vertical-align:top;">
            @if ($logoPath && file_exists($logoPath))
                <img src="{{ $logoPath }}" style="max-height:60px;" alt="">
            @endif
        </td>
    </tr>
</table>
