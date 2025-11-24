<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransactionController extends Controller
{
    /**
     * post
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $transaction = DB::transaction(function () use ($request) {
                
                $product = Product::lockForUpdate()->find($request->product_id);

                if (!$product) {
                    throw new \Exception('Product not found');
                }

                // validasi
                if ($product->stock < $request->quantity) {
                    throw new \Exception('Insufficient stock. Available stock: ' . $product->stock);
                }

                $totalPrice = $product->price * $request->quantity;

                $transaction = Transaction::create([
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                    'total_price' => $totalPrice,
                ]);

                $product->decrement('stock', $request->quantity);

                $transaction->load('product');

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaction created successfully',
                'data' => $transaction
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}