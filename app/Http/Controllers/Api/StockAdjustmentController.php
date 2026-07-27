<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function __construct(private StockService $stockService) {}

    public function index(Request $request): JsonResponse
    {
        $query = StockAdjustment::with(['product', 'adjustedBy']);

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $adjustments = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $adjustments,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:addition,subtraction,damage,expired,found,lost',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $adjustment = $this->stockService->adjustStock(
            $request->product_id,
            $request->type,
            $request->quantity,
            $request->reason,
            $request->user()->id
        );

        $product = $adjustment->product;

        return response()->json([
            'success' => true,
            'message' => 'Stock adjustment created successfully.',
            'data' => [
                'adjustment' => $adjustment,
                'new_stock' => $product->current_stock,
            ],
        ]);
    }
}
