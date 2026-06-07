<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Services\BinanceService;
use App\Services\BinanceKeyService;

class ApiTesterController extends Controller
{
    public function index()
    {
        $accounts = BinanceAccount::where('status', 'Active')->select('id', 'name')->get();
        return Inertia::render('ApiTester', [
            'accounts' => $accounts
        ]);
    }

    public function call(Request $request, BinanceService $binance, BinanceKeyService $keyService)
    {
        $validated = $request->validate([
            'account_id' => 'nullable|integer',
            'function_name' => 'required|string',
            'params' => 'nullable|array'
        ]);

        $functionName = $validated['function_name'];
        $params = $validated['params'] ?? [];

        // If function requires account context, initialize it
        if (in_array($functionName, ['getAccount', 'getMyTrades', 'getSimpleEarnAccount', 'getSimpleEarnFlexiblePositions'])) {
            if (empty($validated['account_id'])) {
                return response()->json(['error' => 'Account ID is required for this function.'], 400);
            }
            
            $keys = $keyService->getKeys($validated['account_id']);
            if (!$keys) {
                return response()->json(['error' => 'API Keys not found for the selected account.'], 400);
            }

            $binance->setKeys($keys['api_key'], $keys['secret_key']);
        }

        try {
            $result = null;
            switch ($functionName) {
                case 'getAccount':
                    $result = $binance->getAccount();
                    break;
                case 'getSimpleEarnAccount':
                    $result = $binance->getSimpleEarnAccount();
                    break;
                case 'getSimpleEarnFlexiblePositions':
                    $asset = $params['symbol'] ?? null;
                    $result = $binance->getSimpleEarnFlexiblePositions($asset);
                    break;
                case 'getMyTrades':
                    $symbol = $params['symbol'] ?? 'BTCUSDT';
                    $limit = $params['limit'] ?? 10;
                    $result = $binance->getMyTrades($symbol, null, null, $limit);
                    break;
                case 'getExchangeInfo':
                    $result = $binance->getExchangeInfo();
                    break;
                case 'getTickerPrice':
                    $symbol = $params['symbol'] ?? 'BTCUSDT';
                    $result = $binance->getTickerPrice($symbol);
                    break;
                case 'getHistoricalKline':
                    $symbol = $params['symbol'] ?? 'BTCUSDT';
                    $interval = $params['interval'] ?? '1d';
                    $result = $binance->getHistoricalKline($symbol, null, null, $interval);
                    break;
                default:
                    return response()->json(['error' => 'Function not supported.'], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
