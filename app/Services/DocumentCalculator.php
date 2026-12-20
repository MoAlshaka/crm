<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Quote;

class DocumentCalculator
{
    /**
     * Line math: quantity x unit price, minus the line discount, plus tax on the discounted amount.
     */
    public function lineTotals(array $line): array
    {
        $quantity = (float) ($line['quantity'] ?? 0);
        $unitPrice = (float) ($line['unit_price'] ?? 0);
        $discountPercent = (float) ($line['discount_percent'] ?? 0);
        $taxRate = (float) ($line['tax_rate'] ?? 0);

        $subtotal = round($quantity * $unitPrice, 2);
        $discount = round($subtotal * $discountPercent / 100, 2);
        $tax = round(($subtotal - $discount) * $taxRate / 100, 2);

        return [
            'line_subtotal' => $subtotal,
            'line_discount' => $discount,
            'line_tax' => $tax,
            'line_total' => round($subtotal - $discount + $tax, 2),
        ];
    }

    public function applyToQuote(Quote $quote): void
    {
        $items = $quote->items()->get();

        $subtotal = 0.0;
        $lineDiscounts = 0.0;
        $lineTax = 0.0;

        foreach ($items as $item) {
            $totals = $this->lineTotals($item->toArray());
            $item->forceFill($totals)->saveQuietly();
            $subtotal += $totals['line_subtotal'];
            $lineDiscounts += $totals['line_discount'];
            $lineTax += $totals['line_tax'];
        }

        $discountAmount = $this->documentDiscount($quote->discount_type, (float) $quote->discount_value, $subtotal - $lineDiscounts);
        $total = round($subtotal - $lineDiscounts - $discountAmount + $lineTax, 2);

        $quote->forceFill([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $discountAmount,
            'tax_amount' => round($lineTax, 2),
            'total' => $total,
        ])->saveQuietly();
    }

    public function applyToInvoice(Invoice $invoice): void
    {
        $items = $invoice->items()->get();

        $subtotal = 0.0;
        $lineDiscounts = 0.0;
        $lineTax = 0.0;

        foreach ($items as $item) {
            $totals = $this->lineTotals($item->toArray());
            $item->forceFill($totals)->saveQuietly();
            $subtotal += $totals['line_subtotal'];
            $lineDiscounts += $totals['line_discount'];
            $lineTax += $totals['line_tax'];
        }

        $discountAmount = $this->documentDiscount($invoice->discount_type, (float) $invoice->discount_value, $subtotal - $lineDiscounts);
        $total = round($subtotal - $lineDiscounts - $discountAmount + $lineTax, 2);
        $paid = round((float) $invoice->payments()->sum('amount'), 2);
        $balance = round($total - $paid, 2);

        $status = $invoice->status;
        if (! in_array($status, ['draft', 'cancelled'], true)) {
            if ($balance <= 0.009) {
                $status = 'paid';
            } elseif ($paid > 0) {
                $status = 'partial';
            } else {
                $status = 'sent';
            }
        }

        $invoice->forceFill([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $discountAmount,
            'tax_amount' => round($lineTax, 2),
            'total' => $total,
            'amount_paid' => $paid,
            'balance' => max($balance, 0),
            'status' => $status,
        ])->saveQuietly();
    }

    protected function documentDiscount(?string $type, float $value, float $base): float
    {
        return match ($type) {
            'percent' => round(max($base, 0) * $value / 100, 2),
            'fixed' => round(min($value, max($base, 0)), 2),
            default => 0.0,
        };
    }
}
