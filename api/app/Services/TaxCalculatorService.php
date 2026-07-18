<?php

namespace App\Services;

class TaxCalculatorService
{
    /**
     * Calcula importes suponiendo que el precio unitario ya incluye impuestos.
     *
     * @return array{subtotal: float, tax_amount: float, total: float}
     */
    public function calculateInclusive(
        float $unitPrice,
        float $quantity,
        float $taxRate,
    ): array {
        $total = round($unitPrice * $quantity, 2);

        if ($taxRate <= 0) {
            return [
                'subtotal' => $total,
                'tax_amount' => 0.0,
                'total' => $total,
            ];
        }

        $subtotal = round(
            $total / (1 + ($taxRate / 100)),
            2,
        );

        return [
            'subtotal' => $subtotal,
            'tax_amount' => round($total - $subtotal, 2),
            'total' => $total,
        ];
    }
}
