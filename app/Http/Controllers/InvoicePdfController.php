<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Http\Request;

class InvoicePdfController extends Controller
{
    public function show(Request $request, PdfService $pdf)
    {
        abort_unless(auth()->user()->can('invoices.view'), 403);

        $invoice = Invoice::query()->findOrFail($request->route('invoice'));

        $content = $pdf->invoice($invoice);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$invoice->number.'.pdf"',
        ]);
    }
}
