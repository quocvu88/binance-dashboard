<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\BinanceKeyService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;

class BinanceKeyServiceTest extends TestCase
{
    private BinanceKeyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock Storage to not touch real filesystem
        Storage::fake('local');
        
        $this->service = new BinanceKeyService();
    }

    public function test_save_keys_encrypts_and_saves_to_storage()
    {
        $accountId = 1;
        $apiKey = 'test-api-key';
        $secretKey = 'test-secret-key';

        $result = $this->service->saveKeys($accountId, $apiKey, $secretKey);
        
        $this->assertTrue($result);
        Storage::disk('local')->assertExists('binance_keys/account_1.json');
        
        // Ensure the data is encrypted (doesn't contain raw keys)
        $content = Storage::disk('local')->get('binance_keys/account_1.json');
        $this->assertStringNotContainsString('test-api-key', $content);
        $this->assertStringNotContainsString('test-secret-key', $content);
    }

    public function test_get_keys_decrypts_and_returns_data()
    {
        $accountId = 1;
        $apiKey = 'test-api-key';
        $secretKey = 'test-secret-key';

        $this->service->saveKeys($accountId, $apiKey, $secretKey);
        
        $keys = $this->service->getKeys($accountId);
        
        $this->assertIsArray($keys);
        $this->assertEquals($apiKey, $keys['api_key']);
        $this->assertEquals($secretKey, $keys['secret_key']);
    }

    public function test_get_keys_returns_null_if_not_found()
    {
        $keys = $this->service->getKeys(999);
        $this->assertNull($keys);
    }

    public function test_delete_keys_removes_file()
    {
        $accountId = 1;
        $this->service->saveKeys($accountId, 'api', 'secret');
        Storage::disk('local')->assertExists('binance_keys/account_1.json');
        
        $result = $this->service->deleteKeys($accountId);
        
        $this->assertTrue($result);
        Storage::disk('local')->assertMissing('binance_keys/account_1.json');
    }
}
