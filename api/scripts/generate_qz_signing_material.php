<?php

declare(strict_types=1);

$apiRoot = $argv[1] ?? dirname(__DIR__, 2);
$force = in_array('--force', $argv, true);
$targetDirectory = rtrim($apiRoot, '/\\') . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'qz';
$certificatePath = $targetDirectory . DIRECTORY_SEPARATOR . 'digital-certificate.txt';
$privateKeyPath = $targetDirectory . DIRECTORY_SEPARATOR . 'private-key.pem';
$rootCertificatePath = $targetDirectory . DIRECTORY_SEPARATOR . 'override.crt';

if (!extension_loaded('openssl')) {
    fwrite(STDERR, "ERROR: La extensión OpenSSL de PHP no está habilitada.\n");
    exit(1);
}

if (!$force && is_file($certificatePath) && is_file($privateKeyPath)) {
    echo "QZ: se conservaron el certificado y la clave privada existentes.\n";
    exit(0);
}

if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0700, true) && !is_dir($targetDirectory)) {
    fwrite(STDERR, "ERROR: No se pudo crear {$targetDirectory}.\n");
    exit(1);
}

$configPath = $targetDirectory . DIRECTORY_SEPARATOR . 'openssl-qz.cnf';

$configContents = <<<'CONF'
[ req ]
default_bits = 2048
prompt = no
default_md = sha512
distinguished_name = dn
x509_extensions = v3_ca

[ dn ]
C = PE
ST = Junin
L = Huancayo
O = FLOR Y CANELA LOUNGE BAR S.A.C.
OU = Restaurante Pro
CN = Restaurante Pro Local QZ
emailAddress = admin@ventas.com

[ v3_ca ]
subjectKeyIdentifier = hash
authorityKeyIdentifier = keyid:always,issuer
basicConstraints = critical, CA:true
keyUsage = critical, digitalSignature, keyCertSign, cRLSign
extendedKeyUsage = codeSigning
CONF;

file_put_contents($configPath, $configContents);

$config = [
    'config' => $configPath,
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'digest_alg' => 'sha512',
];

$distinguishedName = [
    'countryName' => 'PE',
    'stateOrProvinceName' => 'Junin',
    'localityName' => 'Huancayo',
    'organizationName' => 'FLOR Y CANELA LOUNGE BAR S.A.C.',
    'organizationalUnitName' => 'Restaurante Pro',
    'commonName' => 'Restaurante Pro Local QZ',
    'emailAddress' => 'admin@ventas.com',
];

$privateKey = openssl_pkey_new($config);

if ($privateKey === false) {
    failWithOpenSslErrors('No se pudo generar la clave privada.');
}

$csr = openssl_csr_new($distinguishedName, $privateKey, $config);

if ($csr === false) {
    failWithOpenSslErrors('No se pudo generar la solicitud de certificado.');
}

$certificate = openssl_csr_sign(
    $csr,
    null,
    $privateKey,
    3650,
    $config,
    random_int(100000, 999999999),
);

if ($certificate === false) {
    failWithOpenSslErrors('No se pudo generar el certificado QZ.');
}

$privateKeyPem = '';
$certificatePem = '';

if (!openssl_pkey_export($privateKey, $privateKeyPem, null, $config)) {
    failWithOpenSslErrors('No se pudo exportar la clave privada.');
}

if (!openssl_x509_export($certificate, $certificatePem)) {
    failWithOpenSslErrors('No se pudo exportar el certificado.');
}

file_put_contents($privateKeyPath, $privateKeyPem);
file_put_contents($certificatePath, $certificatePem);
file_put_contents($rootCertificatePath, $certificatePem);

@chmod($privateKeyPath, 0600);
@chmod($certificatePath, 0644);
@chmod($rootCertificatePath, 0644);

$parsed = openssl_x509_parse($certificate, false);
$validTo = is_array($parsed) && isset($parsed['validTo_time_t'])
    ? date(DATE_ATOM, (int) $parsed['validTo_time_t'])
    : 'desconocido';

echo "QZ: certificado y clave generados correctamente.\n";
echo "Certificado: {$certificatePath}\n";
echo "Clave privada: {$privateKeyPath}\n";
echo "Válido hasta: {$validTo}\n";

function failWithOpenSslErrors(string $message): never
{
    fwrite(STDERR, "ERROR: {$message}\n");

    while (($error = openssl_error_string()) !== false) {
        fwrite(STDERR, "OpenSSL: {$error}\n");
    }

    exit(1);
}
