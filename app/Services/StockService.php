<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function adjustStock(int $productId, string $type, float $quantity, string $reason, int $userId): StockAdjustment
    {
        return DB::transaction(function () use ($productId, $type, $quantity, $reason, $userId) {
            $product = Product::findOrFail($productId);
            $previousStock = $product->current_stock;

            $incrementTypes = ['addition', 'found'];
            $isIncrement = in_array($type, $incrementTypes);

            if (!$isIncrement && $product->current_stock < $quantity) {
                throw new \Exception("Insufficient stock for product: {$product->name}. Available: {$product->current_stock}");
            }

            if ($isIncrement) {
                $product->increment('current_stock', $quantity);
            } else {
                $product->decrement('current_stock', $quantity);
            }

            $product->refresh();

            return StockAdjustment::create([
                'product_id' => $productId,
                'type' => $type,
                'quantity' => $quantity,
                'previous_stock' => $previousStock,
                'new_stock' => $product->current_stock,
                'reason' => $reason,
                'adjusted_by' => $userId,
            ]);
        });
    }

    public function transferStock(int $fromProductId, int $toProductId, float $quantity, int $userId): array
    {
        return DB::transaction(function () use ($fromProductId, $toProductId, $quantity, $userId) {
            $fromProduct = Product::findOrFail($fromProductId);
            $toProduct = Product::findOrFail($toProductId);

            if ($fromProduct->current_stock < $quantity) {
                throw new \Exception("Insufficient stock for product: {$fromProduct->name}. Available: {$fromProduct->current_stock}");
            }

            $fromPrevious = $fromProduct->current_stock;
            $toPrevious = $toProduct->current_stock;

            $fromProduct->decrement('current_stock', $quantity);
            $toProduct->increment('current_stock', $quantity);

            $fromProduct->refresh();
            $toProduct->refresh();

            return [
                'from_product' => $fromProduct->fresh(),
                'to_product' => $toProduct->fresh(),
            ];
        });
    }

    public function getStockHistory(int $productId, int $limit = 50)
    {
        return StockAdjustment::where('product_id', $productId)
            ->orderByDesc('created_at')
            ->paginate($limit);
    }

    public function checkLowStock(int $productId): bool
    {
        $product = Product::findOrFail($productId);

        return $product->current_stock <= $product->minimum_stock;
    }

    public function getLowStockProducts()
    {
        return Product::whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderByAsc('current_stock')
            ->get();
    }
}
