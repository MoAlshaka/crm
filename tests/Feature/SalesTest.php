<?php

namespace Tests\Feature;

use App\Livewire\Deals\Board;
use App\Livewire\Invoices\Show as InvoiceShow;
use App\Livewire\Quotes\Form as QuoteForm;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pipeline;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Stage;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant();
        $this->user = $this->makeUser($this->tenant, 'owner', 'owner@test.test');
        app(TenantContext::class)->set($this->tenant);
        $this->actingAs($this->user);

        $this->company = Company::create(['tenant_id' => $this->tenant->id, 'name' => 'شركة الدلتا', 'owner_id' => $this->user->id]);
        $this->contact = Contact::create(['tenant_id' => $this->tenant->id, 'first_name' => 'هاني', 'owner_id' => $this->user->id]);
    }

    public function test_moving_a_deal_updates_stage_probability_and_win_status(): void
    {
        $pipeline = Pipeline::where('type', 'deal')->where('is_default', true)->first();
        $first = $pipeline->stages()->orderBy('sort_order')->first();
        $won = $pipeline->stages()->where('is_won', true)->first();

        $deal = Deal::create([
            'tenant_id' => $this->tenant->id,
            'title' => 'توريد أجهزة',
            'company_id' => $this->company->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $first->id,
            'value' => 50000,
            'probability' => $first->probability,
            'owner_id' => $this->user->id,
        ]);

        Livewire::test(Board::class)
            ->call('moveDeal', $deal->id, $won->id)
            ->assertHasNoErrors();

        $deal->refresh();
        $this->assertSame($won->id, $deal->stage_id);
        $this->assertSame(100, $deal->probability);
        $this->assertSame('won', $deal->status);
        $this->assertNotNull($deal->won_at);
    }

    public function test_quote_totals_include_line_discounts_tax_and_document_discount(): void
    {
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'جهاز نقاط بيع',
            'price' => 1000,
            'tax_rate' => 14,
        ]);

        $component = Livewire::test(QuoteForm::class)
            ->set('company_id', $this->company->id)
            ->set('items.0.product_id', $product->id)
            ->set('items.0.quantity', '2')
            ->set('items.0.unit_price', '1000')
            ->set('items.0.discount_percent', '10')
            ->set('items.0.tax_rate', '14')
            ->set('discount_type', 'percent')
            ->set('discount_value', '5')
            ->call('save')
            ->assertHasNoErrors();

        $quote = Quote::first();
        $this->assertNotNull($quote);
        $this->assertEquals(2000, $quote->subtotal);
        // line discount 10% = 200, tax on 1800 = 252, document discount 5% of 1800 = 90
        $this->assertEquals(200, $quote->items->first()->line_discount);
        $this->assertEquals(252, $quote->tax_amount);
        $this->assertEquals(90, $quote->discount_amount);
        $this->assertEquals(1962, $quote->total);
        $this->assertStringStartsWith('QTN-', $quote->number);
    }

    public function test_a_quote_can_be_converted_to_an_invoice_with_the_same_lines(): void
    {
        $component = Livewire::test(QuoteForm::class)
            ->set('company_id', $this->company->id)
            ->set('items.0.description', 'خدمة تركيب')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '3000')
            ->set('items.0.tax_rate', '14')
            ->call('save')
            ->assertHasNoErrors();

        $quote = Quote::first();
        $this->assertSame(1, $quote->items()->count());

        Livewire::test(QuoteForm::class, ['quote' => $quote])->call('convertToInvoice');

        $invoice = Invoice::first();
        $this->assertNotNull($invoice);
        $this->assertSame($quote->id, $invoice->quote_id);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertEquals($quote->total, $invoice->total);
    }

    public function test_payments_reduce_the_invoice_balance_and_set_status(): void
    {
        $invoice = Invoice::create([
            'tenant_id' => $this->tenant->id,
            'number' => 'INV-2026-00001',
            'company_id' => $this->company->id,
            'status' => 'sent',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'EGP',
            'owner_id' => $this->user->id,
        ]);
        $invoice->items()->create(['description' => 'بند', 'quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 14]);
        $invoice->recalculate();
        $invoice->refresh();
        $this->assertEquals(1140, $invoice->total);

        Livewire::test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('amount', '400')
            ->set('paid_at', now()->toDateString())
            ->set('method', 'cash')
            ->call('addPayment')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertEquals(400, $invoice->amount_paid);
        $this->assertEquals(740, $invoice->balance);
        $this->assertSame('partial', $invoice->status);

        Livewire::test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('amount', '740')
            ->set('paid_at', now()->toDateString())
            ->set('method', 'bank_transfer')
            ->call('addPayment')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertEquals(0, $invoice->balance);
        $this->assertSame('paid', $invoice->status);
    }

    public function test_payment_cannot_exceed_the_balance(): void
    {
        $invoice = Invoice::create([
            'tenant_id' => $this->tenant->id,
            'number' => 'INV-2026-00002',
            'status' => 'sent',
            'issue_date' => now()->toDateString(),
            'currency' => 'EGP',
            'owner_id' => $this->user->id,
        ]);
        $invoice->items()->create(['description' => 'بند', 'quantity' => 1, 'unit_price' => 100, 'tax_rate' => 0]);
        $invoice->recalculate();
        $invoice->refresh();

        Livewire::test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('amount', '500')
            ->set('paid_at', now()->toDateString())
            ->call('addPayment')
            ->assertHasErrors(['amount']);

        $this->assertSame(0, Payment::count());
    }

    public function test_quote_pdf_is_generated_in_arabic(): void
    {
        $quote = Quote::create([
            'tenant_id' => $this->tenant->id,
            'number' => 'QTN-2026-00009',
            'company_id' => $this->company->id,
            'status' => 'sent',
            'issue_date' => now()->toDateString(),
            'currency' => 'EGP',
            'owner_id' => $this->user->id,
        ]);
        $quote->items()->create(['description' => 'بند تجريبي', 'quantity' => 1, 'unit_price' => 500, 'tax_rate' => 14]);
        $quote->recalculate();

        $response = $this->get('/ar/quotes/'.$quote->id.'/pdf');
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_invoice_pdf_is_titled_as_an_invoice_in_both_locales(): void
    {
        $invoice = Invoice::create([
            'tenant_id' => $this->tenant->id,
            'number' => 'INV-2026-00077',
            'company_id' => $this->company->id,
            'status' => 'sent',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'EGP',
            'owner_id' => $this->user->id,
        ]);
        $invoice->items()->create(['description' => 'بند فاتورة', 'quantity' => 1, 'unit_price' => 800, 'tax_rate' => 14]);
        $invoice->recalculate();

        // Arabic: assert on the rendered document HTML (pdftotext returns Arabic in
        // presentation forms, so exact Arabic words are checked before shaping).
        $this->app->setLocale('ar');
        $html = view('pdf.invoice', ['document' => $invoice, 'tenant' => $this->tenant, 'type' => 'invoice'])->render();
        $this->assertStringContainsString('فاتورة', $html);
        $this->assertStringNotContainsString('عرض سعر', $html);
        $this->assertStringContainsString(__('crm.pdf.due_date'), $html);
        $this->assertStringNotContainsString(__('crm.pdf.valid_until'), $html);

        // English: the PDF text layer is ASCII-safe for these labels.
        $this->app->setLocale('en');
        $text = $this->pdfText(app(\App\Services\PdfService::class)->invoice($invoice));
        $this->assertStringContainsString('INVOICE', $text);
        $this->assertStringNotContainsString('QUOTATION', $text);
        $this->assertStringNotContainsString('Valid until', $text);
    }

    public function test_quote_pdf_is_titled_as_a_quotation_in_both_locales(): void
    {
        $quote = Quote::create([
            'tenant_id' => $this->tenant->id,
            'number' => 'QTN-2026-00077',
            'company_id' => $this->company->id,
            'status' => 'sent',
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(14)->toDateString(),
            'currency' => 'EGP',
            'owner_id' => $this->user->id,
        ]);
        $quote->items()->create(['description' => 'بند عرض', 'quantity' => 1, 'unit_price' => 500, 'tax_rate' => 14]);
        $quote->recalculate();

        $this->app->setLocale('ar');
        $html = view('pdf.quote', ['document' => $quote, 'tenant' => $this->tenant, 'type' => 'quote'])->render();
        $this->assertStringContainsString('عرض سعر', $html);
        $this->assertStringNotContainsString('فاتورة', $html);
        $this->assertStringContainsString(__('crm.pdf.valid_until'), $html);

        $this->app->setLocale('en');
        $text = $this->pdfText(app(\App\Services\PdfService::class)->quote($quote));
        $this->assertStringContainsString('QUOTATION', $text);
        $this->assertStringNotContainsString('INVOICE', $text);
        $this->assertStringContainsString('Valid until', $text);
    }

    /**
     * Extract the text layer of a generated PDF with pdftotext.
     */
    protected function pdfText(string $pdf): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pdf').'.pdf';
        file_put_contents($tmp, $pdf);

        $out = shell_exec('pdftotext '.escapeshellarg($tmp).' - 2>/dev/null');
        @unlink($tmp);

        return (string) $out;
    }
}
