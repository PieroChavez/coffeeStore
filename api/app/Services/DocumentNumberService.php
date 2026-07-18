<?php

namespace App\Services;

use App\Models\DocumentSeries;
use Illuminate\Validation\ValidationException;

class DocumentNumberService
{
    /**
     * Debe ejecutarse dentro de una transacción.
     *
     * @return array{model: DocumentSeries, number: int, full_number: string}
     */
    public function next(int $branchId, string $documentType): array
    {
        $series = DocumentSeries::query()
            ->where('branch_id', $branchId)
            ->where('document_type', $documentType)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (!$series) {
            throw ValidationException::withMessages([
                'document_type' => 'No existe una serie activa para este tipo de comprobante.',
            ]);
        }

        $number = $series->current_number + 1;

        $series->update([
            'current_number' => $number,
        ]);

        return [
            'model' => $series,
            'number' => $number,
            'full_number' => sprintf(
                '%s-%s',
                $series->series,
                str_pad(
                    (string) $number,
                    $series->padding,
                    '0',
                    STR_PAD_LEFT,
                ),
            ),
        ];
    }
}
