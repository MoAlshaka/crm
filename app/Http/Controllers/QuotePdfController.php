<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Services\PdfService;
use Illuminate\Http\Request;

class QuotePdfController extends Controller
{
    public function show(Request $request, PdfService $pdf)
    {
        abort_unless(auth()->user()->can('quotes.view'), 403);

        $quote = Quote::query()->findOrFail($request->route('quote'));

        $content = $pdf->quote($quote);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$quote->number.'.pdf"',
        ]);
    }
}
