<?php

namespace App\Services;

use RuntimeException;

class QzSecurityService
{
    public function certificate(): string
    {
        $path = $this->certificatePath();

        if (!is_file($path)) {
            throw new RuntimeException(
                'No se encontró el certificado público de QZ Tray.',
            );
        }

        $certificate = file_get_contents($path);

        if ($certificate === false || trim($certificate) === '') {
            throw new RuntimeException(
                'El certificado público de QZ Tray está vacío o no se puede leer.',
            );
        }

        return $certificate;
    }

    public function sign(string $request): string
    {
        $path = $this->privateKeyPath();

        if (!is_file($path)) {
            throw new RuntimeException(
                'No se encontró la clave privada de QZ Tray.',
            );
        }

        $privateKeyContents = file_get_contents($path);

        if ($privateKeyContents === false || trim($privateKeyContents) === '') {
            throw new RuntimeException(
                'La clave privada de QZ Tray está vacía o no se puede leer.',
            );
        }

        $privateKey = openssl_pkey_get_private($privateKeyContents);

        if ($privateKey === false) {
            throw new RuntimeException(
                'La clave privada configurada para QZ Tray no es válida.',
            );
        }

        $signature = '';
        $signed = openssl_sign(
            $request,
            $signature,
            $privateKey,
            OPENSSL_ALGO_SHA512,
        );

        if (!$signed) {
            throw new RuntimeException(
                'No se pudo firmar la solicitud de QZ Tray.',
            );
        }

        return base64_encode($signature);
    }

    /**
     * @return array<string, mixed>
     */
    public function certificateInfo(): array
    {
        $certificate = openssl_x509_read($this->certificate());

        if ($certificate === false) {
            throw new RuntimeException(
                'El certificado configurado para QZ Tray no es válido.',
            );
        }

        $parsed = openssl_x509_parse($certificate, false);

        if (!is_array($parsed)) {
            throw new RuntimeException(
                'No se pudo leer la información del certificado de QZ Tray.',
            );
        }

        return [
            'subject' => $parsed['subject'] ?? [],
            'issuer' => $parsed['issuer'] ?? [],
            'valid_from' => isset($parsed['validFrom_time_t'])
                ? date(DATE_ATOM, (int) $parsed['validFrom_time_t'])
                : null,
            'valid_to' => isset($parsed['validTo_time_t'])
                ? date(DATE_ATOM, (int) $parsed['validTo_time_t'])
                : null,
            'serial_number' => $parsed['serialNumberHex']
                ?? $parsed['serialNumber']
                ?? null,
        ];
    }

    private function certificatePath(): string
    {
        return (string) config(
            'qz.certificate_path',
            storage_path('app/qz/digital-certificate.txt'),
        );
    }

    private function privateKeyPath(): string
    {
        return (string) config(
            'qz.private_key_path',
            storage_path('app/qz/private-key.pem'),
        );
    }
}
