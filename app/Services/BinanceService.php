<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class BinanceService
{
    private string $baseUrl;

    public function __construct(
        private ?string $apiKey = null,
        private ?string $secretKey = null
    ) {
        $this->baseUrl = 'https://api.binance.com';
    }

    public function setKeys(string $apiKey, string $secretKey): self
    {
        $this->apiKey = $apiKey;
        $this->secretKey = $secretKey;
        return $this;
    }

    public function getSimpleEarnAccount()
    {
        return $this->request('GET', '/sapi/v1/simple-earn/account', [], true);
    }

    public function getSimpleEarnFlexiblePositions(string $asset = null)
    {
        $params = ['size' => 100];
        if ($asset) $params['asset'] = $asset;
        return $this->request('GET', '/sapi/v1/simple-earn/flexible/position', $params, true);
    }

    public function getSimpleEarnLockedPositions(string $asset = null)
    {
        $params = ['size' => 100];
        if ($asset) $params['asset'] = $asset;
        return $this->request('GET', '/sapi/v1/simple-earn/locked/position', $params, true);
    }

    private function request(string $method, string $endpoint, array $params = [], bool $signed = false)
    {
        $url = $this->baseUrl . $endpoint;
        $headers = [];

        if ($this->apiKey) {
            $headers['X-MBX-APIKEY'] = $this->apiKey;
        }

        if ($signed) {
            if (!$this->apiKey || !$this->secretKey) {
                throw new Exception("API Key and Secret Key are required for signed requests.");
            }
            $params['timestamp'] = (int) (microtime(true) * 1000);
            // http_build_query handles url encoding, Binance requires standard formatting
            $queryStr = http_build_query($params, '', '&', \PHP_QUERY_RFC3986);
            $signature = hash_hmac('sha256', $queryStr, $this->secretKey);
            $params['signature'] = $signature;
        }

        $response = Http::withHeaders($headers)->$method($url, $params);

        if (!$response->successful()) {
            throw new Exception("Binance API Error on {$url}: " . $response->body());
        }

        return $response->json();
    }

    public function getExchangeInfo()
    {
        return $this->request('get', '/api/v3/exchangeInfo');
    }

    public function getAccount()
    {
        return $this->request('get', '/api/v3/account', [], true);
    }

    public function getMyTrades(string $symbol, ?int $startTime = null, ?int $endTime = null, ?int $limit = 1000, ?int $fromId = null)
    {
        $params = ['symbol' => $symbol, 'limit' => $limit];
        if ($startTime) {
            $params['startTime'] = $startTime;
        }
        if ($endTime) {
            $params['endTime'] = $endTime;
        }
        if ($fromId !== null) {
            $params['fromId'] = $fromId;
        }
        return $this->request('GET', '/api/v3/myTrades', $params, true);
    }

    public function getP2PHistory(string $tradeType = 'BUY', ?int $startTimestamp = null, ?int $endTimestamp = null)
    {
        $params = [
            'tradeType' => $tradeType,
            'rows' => 100
        ];
        if ($startTimestamp) {
            $params['startTimestamp'] = $startTimestamp;
        }
        if ($endTimestamp) {
            $params['endTimestamp'] = $endTimestamp;
        }
        return $this->request('GET', '/sapi/v1/c2c/orderMatch/listUserOrderHistory', $params, true);
    }

    public function getWithdrawHistory(?int $startTime = null, ?int $endTime = null)
    {
        $params = [];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/capital/withdraw/history', $params, true);
    }

    public function getDepositHistory(?int $startTime = null, ?int $endTime = null)
    {
        $params = [];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/capital/deposit/hisrec', $params, true);
    }

    public function getAssetDividend(?int $startTime = null, ?int $endTime = null, int $limit = 500)
    {
        $params = ['limit' => $limit];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/asset/assetDividend', $params, true);
    }

    public function getConvertTradeHistory(?int $startTime = null, ?int $endTime = null, int $limit = 1000)
    {
        $params = ['limit' => $limit];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/convert/tradeFlow', $params, true);
    }

    public function getDustLog(?int $startTime = null, ?int $endTime = null)
    {
        $params = [];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        // The API returns max 100 rows per request.
        return $this->request('GET', '/sapi/v1/asset/dribblet', $params, true);
    }

    public function getFlexibleEarnRewards(?int $startTime = null, ?int $endTime = null)
    {
        $params = ['size' => 100];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/simple-earn/flexible/history/rewardsRecord', $params, true);
    }

    public function getLockedEarnRewards(?int $startTime = null, ?int $endTime = null)
    {
        $params = ['size' => 100];
        if ($startTime) $params['startTime'] = $startTime;
        if ($endTime) $params['endTime'] = $endTime;
        return $this->request('GET', '/sapi/v1/simple-earn/locked/history/rewardsRecord', $params, true);
    }

    public function getTickerPrice($symbolOrSymbols = null)
    {
        $params = [];
        if (is_array($symbolOrSymbols)) {
            $params['symbols'] = json_encode($symbolOrSymbols);
        } elseif (is_string($symbolOrSymbols)) {
            $params['symbol'] = $symbolOrSymbols;
        }
        return $this->request('GET', '/api/v3/ticker/price', $params);
    }

    public function getHistoricalKline(string $symbol, int $startTime, string $interval = '1m')
    {
        $params = [
            'symbol' => $symbol,
            'interval' => $interval,
            'startTime' => $startTime,
            'limit' => 1,
        ];
        return $this->request('get', '/api/v3/klines', $params);
    }

    public function getKlines(string $symbol, string $interval, int $startTime, int $endTime, int $limit = 1000)
    {
        $params = [
            'symbol' => $symbol,
            'interval' => $interval,
            'startTime' => $startTime,
            'endTime' => $endTime,
            'limit' => $limit,
        ];
        return $this->request('get', '/api/v3/klines', $params);
    }
}
