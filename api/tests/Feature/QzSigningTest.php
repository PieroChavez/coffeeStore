<?php

namespace Tests\Feature;

use App\Services\QzSecurityService;
use Tests\TestCase;

class QzSigningTest extends TestCase
{
    public function test_qz_certificate_is_available_and_signatures_are_valid(): void
    {
        $service = app(QzSecurityService::class);
        $message = '{"call":"printers.find","params":{"query":"Basic 200"}}';

        $certificate = $service->certificate();
        $signature = $service->sign($message);

        $this->assertStringContainsString(
            'BEGIN CERTIFICATE',
            $certificate,
        );

        $decodedSignature = base64_decode($signature, true);

        $this->assertNotFalse($decodedSignature);

        $publicKey = openssl_pkey_get_public($certificate);

        $this->assertNotFalse($publicKey);

        $verified = openssl_verify(
            $message,
            $decodedSignature,
            $publicKey,
            OPENSSL_ALGO_SHA512,
        );

        $this->assertSame(1, $verified);

        $this->get('/api/v1/qz/certificate')
            ->assertOk()
            ->assertSee('BEGIN CERTIFICATE', false);
    }
}
