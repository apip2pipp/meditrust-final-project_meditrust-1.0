<?php
if (!defined('MT_CRYPTO_KEY')) {
    define('MT_CRYPTO_KEY', hash('sha256', 'MediTrust-2026-demo-key', true));
}

function mt_start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function mt_require_login(): void
{
    mt_start_secure_session();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

function mt_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function mt_encrypt_nik(string $plainText): string
{
    $iv = random_bytes(16);
    $cipherText = openssl_encrypt($plainText, 'aes-256-cbc', MT_CRYPTO_KEY, OPENSSL_RAW_DATA, $iv);

    if ($cipherText === false) {
        throw new RuntimeException('Enkripsi NIK gagal.');
    }

    return base64_encode($iv . $cipherText);
}

function mt_decrypt_nik(string $payload): string
{
    $decoded = base64_decode($payload, true);

    if ($decoded === false || strlen($decoded) < 17) {
        return '';
    }

    $iv = substr($decoded, 0, 16);
    $cipherText = substr($decoded, 16);
    $plainText = openssl_decrypt($cipherText, 'aes-256-cbc', MT_CRYPTO_KEY, OPENSSL_RAW_DATA, $iv);

    return $plainText === false ? '' : $plainText;
}

function mt_is_valid_id($value): bool
{
    return is_numeric($value) && (int) $value > 0;
}
