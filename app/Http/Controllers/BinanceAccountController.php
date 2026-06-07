<?php

namespace App\Http\Controllers;

use App\Models\BinanceAccount;
use App\Http\Requests\StoreBinanceAccountRequest;
use App\Http\Requests\UpdateBinanceAccountRequest;

class BinanceAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBinanceAccountRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(BinanceAccount $binanceAccount)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BinanceAccount $binanceAccount)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBinanceAccountRequest $request, BinanceAccount $binanceAccount)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BinanceAccount $binanceAccount)
    {
        //
    }
}
