<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

class CnicSecurityService
{
    /**
     * Normalize CNIC input to 13 digits without hyphens.
     */
    public function normalize(string $cnic): string
    {
        return preg_replace('/\D+/', '', trim($cnic)) ?? '';
    }

    public function isValid(string $cnic): bool
    {
        return preg_match('/^\d{13}$/', $this->normalize($cnic)) === 1;
    }

    public function format(string $cnic): string
    {
        $digits = $this->normalize($cnic);
        if (! preg_match('/^\d{13}$/', $digits)) {
            throw new InvalidArgumentException('Invalid CNIC format. Expected 13 digits.');
        }

        return substr($digits, 0, 5).'-'.substr($digits, 5, 7).'-'.substr($digits, 12, 1);
    }

    /**
     * Deterministic HMAC-SHA256 hash for unique DB indexing without exposing plaintext.
     */
    public function hash(string $cnic): string
    {
        $normalized = $this->normalize($cnic);
        if (! preg_match('/^\d{13}$/', $normalized)) {
            throw new InvalidArgumentException('Invalid CNIC format for hashing.');
        }

        $key = (string) (config('matrimonial.cnic_hash_key') ?: config('app.key'));

        return hash_hmac('sha256', $normalized, $key);
    }

    public function encrypt(string $cnic): string
    {
        return Crypt::encryptString($this->format($cnic));
    }

    public function decrypt(string $encryptedCnic): string
    {
        return Crypt::decryptString($encryptedCnic);
    }

    public function last4(string $cnic): string
    {
        $normalized = $this->normalize($cnic);

        return substr($normalized, -4);
    }
}
