<?php

namespace App\Services\Orders;

class OrderCalculator
{
    /**
     * @param  array<int, array{unit_price: float|string, quantity: int, discount?: float|string, tax?: float|string}>  $items
     * @return array{subtotal: string, discount_total: string, tax_total: string, grand_total: string}
     */
    public function calculate(array $items, float|string $orderDiscount = 0, float|string $shipping = 0): array
    {
        $subtotal = '0.00';
        $lineDiscountTotal = '0.00';
        $taxTotal = '0.00';

        foreach ($items as $item) {
            $lineSubtotal = bcmul($this->decimal($item['unit_price']), (string) (int) $item['quantity'], 2);
            $lineDiscount = $this->decimal($item['discount'] ?? 0);
            $lineTax = $this->decimal($item['tax'] ?? 0);

            $subtotal = bcadd($subtotal, $lineSubtotal, 2);
            $lineDiscountTotal = bcadd($lineDiscountTotal, $lineDiscount, 2);
            $taxTotal = bcadd($taxTotal, $lineTax, 2);
        }

        $discountTotal = bcadd($lineDiscountTotal, $this->decimal($orderDiscount), 2);
        $beforeTax = bcadd(bcsub($subtotal, $discountTotal, 2), $this->decimal($shipping), 2);
        $grandTotal = bcadd($beforeTax, $taxTotal, 2);

        return [
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'grand_total' => bccomp($grandTotal, '0.00', 2) < 0 ? '0.00' : $grandTotal,
        ];
    }

    public function lineTotal(float|string $unitPrice, int $quantity, float|string $discount = 0, float|string $tax = 0): string
    {
        $subtotal = bcmul($this->decimal($unitPrice), (string) $quantity, 2);
        $afterDiscount = bcsub($subtotal, $this->decimal($discount), 2);

        return bcadd($afterDiscount, $this->decimal($tax), 2);
    }

    protected function decimal(float|string|null $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
