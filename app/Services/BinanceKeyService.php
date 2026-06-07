<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;

class BinanceKeyService
{
    private string $disk = 'local'; // Maps to storage/app/private in Laravel 11
    private string $directory = 'binance_keys';

    public function saveKeys(int $accountId, string $apiKey, string $secretKey): bool
    {
        $data = [
            'api_key' => $apiKey,
            'secret_key' => $secretKey,
        ];

        // Encrypt the JSON payload
        $encryptedData = Crypt::encryptString(json_encode($data));

        $path = $this->getFilePath($accountId);

        return Storage::disk($this->disk)->put($path, $encryptedData);
    }

    public function getKeys(int $accountId): ?array
    {
        $path = $this->getFilePath($accountId);

        if (!Storage::disk($this->disk)->exists($path)) {
            return null;
        }

        $encryptedData = Storage::disk($this->disk)->get($path);

        try {
            $decryptedData = Crypt::decryptString($encryptedData);
            return json_decode($decryptedData, true);
        } catch (\Exception $e) {
            // Log error or handle decryption failure
            return null;
        }
    }

    public function deleteKeys(int $accountId): bool
    {
        $path = $this->getFilePath($accountId);
        if (Storage::disk($this->disk)->exists($path)) {
            return Storage::disk($this->disk)->delete($path);
        }
        return true;
    }

    private function getFilePath(int $accountId): string
    {
        return $this->directory . '/account_' . $accountId . '.json';
    }
}
