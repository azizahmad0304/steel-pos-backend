<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sale::where('status', 'returned')
            ->with(['customer:id,name,phone', 'createdBy:id,name']);

        if ($request->has('type') && $request->type !== null) {
            if ($request->type === 'sale_return') {
                //
            }
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('sale_date', '>=', now()->parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('sale_date', '<=', now()->parse($request->to_date)->endOfDay());
        }

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where('invoice_number', 'like', "%{$search}%");
        }

        $perPage = min($request->get('per_page', 15), 100);
        $returns = $query->orderBy('sale_date', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $returns,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:sale_return,purchase_return',
            'reference_id' => 'required|integer',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($request->type === 'sale_return') {
            return $this->processSaleReturn($request);
        } else {
            return $this->processPurchaseReturn($request);
        }
    }

    private function processSaleReturn(Request $request): JsonResponse
    {
        $sale = Sale::where('id', $request->reference_id)
            ->where('status', 'completed')
            ->first();

        if (!$sale) {
            throw ValidationException::withMessages([
                'reference_id' => ['Completed sale not found.'],
            ]);
        }

        $return = DB::transaction(function () use ($request, $sale) {
            $returnSubtotal = 0;

            foreach ($request->items as $item) {
                $saleItem = SaleItem::where('id', $item['item_id'])
                    ->where('sale_id', $sale->id)
                    ->first();

                if (!$saleItem) {
                    throw ValidationException::withMessages([
                        "items.{$item['item_id']}" => ['Sale item not found.'],
                    ]);
                }

                if ($item['quantity'] > $saleItem->quantity) {
                    throw ValidationException::withMessages([
                        "items.{$item['item_id']}" => [
                            "Return quantity ({$item['quantity']}) exceeds sold quantity ({$saleItem->quantity}).",
                        ],
                    ]);
                }

                $returnSubtotal += $item['quantity'] * $saleItem->unit_price;

                Product::where('id', $saleItem->product_id)
                    ->increment('current_stock', $item['quantity']);
            }

            $lastReturn = Sale::where('status', 'returned')->orderBy('id', 'desc')->first();
            $nextNum = $lastReturn ? intval(substr($lastReturn->invoice_number, 4)) + 1 : 1;
            $returnNumber = 'SR-' . date('Ymd') . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

            $returnSale = Sale::create([
                'invoice_number' => $returnNumber,
                'customer_id' => $sale->customer_id,
                'sale_date' => now(),
                'subtotal' => $returnSubtotal,
                'cutting_charges' => 0,
                'loading_charges' => 0,
                'discount_type' => 'fixed',
                'discount_value' => 0,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => $returnSubtotal,
                'paid_amount' => 0,
                'due_amount' => $returnSubtotal,
                'payment_type' => 'cash',
                'status' => 'returned',
                'is_hold' => false,
                'notes' => 'Return for ' . $sale->invoice_number . ($request->reason ? ' - ' . $request->reason : ''),
                'created_by' => $request->user()->id,
            ]);

            foreach ($request->items as $item) {
                $saleItem = SaleItem::find($item['item_id']);
                $product = Product::find($saleItem->product_id);
                SaleItem::create([
                    'sale_id' => $returnSale->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $item['quantity'],
                    'unit' => $saleItem->unit,
                    'unit_price' => $saleItem->unit_price,
                    'cutting_charges' => $saleItem->cutting_charges ?? 0,
                    'total_price' => $item['quantity'] * $saleItem->unit_price,
                ]);
            }

            if ($sale->customer_id && $sale->paid_amount > 0) {
                $refundAmount = min($returnSubtotal, $sale->paid_amount);
                Customer::where('id', $sale->customer_id)
                    ->decrement('current_balance', $refundAmount);

                Payment::create([
                    'paymentable_type' => Customer::class,
                    'paymentable_id' => $sale->customer_id,
                    'amount' => $refundAmount,
                    'payment_type' => 'pay',
                    'payment_method' => 'cash',
                    'reference_number' => $returnNumber,
                    'payment_date' => now(),
                    'notes' => 'Refund for sale return',
                ]);
            }

            return $returnSale;
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale return processed successfully.',
            'data' => ['return' => $return->load('items.product:id,name,product_code')],
        ], 201);
    }

    private function processPurchaseReturn(Request $request): JsonResponse
    {
        $purchase = Purchase::where('id', $request->reference_id)
            ->first();

        if (!$purchase) {
            throw ValidationException::withMessages([
                'reference_id' => ['Received purchase not found.'],
            ]);
        }

        DB::transaction(function () use ($request, $purchase) {
            $returnSubtotal = 0;

            foreach ($request->items as $item) {
                $purchaseItem = PurchaseItem::where('id', $item['item_id'])
                    ->where('purchase_id', $purchase->id)
                    ->first();

                if (!$purchaseItem) {
                    throw ValidationException::withMessages([
                        "items.{$item['item_id']}" => ['Purchase item not found.'],
                    ]);
                }

                if ($item['quantity'] > $purchaseItem->quantity) {
                    throw ValidationException::withMessages([
                        "items.{$item['item_id']}" => [
                            "Return quantity ({$item['quantity']}) exceeds purchased quantity ({$purchaseItem->quantity}).",
                        ],
                    ]);
                }

                $returnSubtotal += $item['quantity'] * $purchaseItem->unit_price;

                Product::where('id', $purchaseItem->product_id)
                    ->decrement('current_stock', $item['quantity']);
            }

            if ($purchase->supplier_id) {
                Supplier::where('id', $purchase->supplier_id)
                    ->decrement('payment_due', $returnSubtotal);
            }

            if ($purchase->paid_amount > 0) {
                $refundAmount = min($returnSubtotal, $purchase->paid_amount);
                Payment::create([
                    'paymentable_type' => Supplier::class,
                    'paymentable_id' => $purchase->supplier_id,
                    'purchase_id' => $purchase->id,
                    'amount' => $refundAmount,
                    'payment_type' => 'refund',
                    'payment_method' => 'cash',
                    'reference_number' => $purchase->purchase_number . '-RET',
                    'payment_date' => now(),
                    'notes' => 'Refund for purchase return',
                ]);
            }

            $purchase->update([
                'notes' => ($purchase->notes ? $purchase->notes . ' | ' : '') .
                    'Return: ' . ($request->reason ?? 'No reason specified'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase return processed and stock adjusted.',
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $return = Sale::where('id', $id)
            ->where('status', 'returned')
            ->with([
                'customer:id,name,phone',
                'items.product:id,name,product_code,unit',
            ])
            ->first();

        if (!$return) {
            throw ValidationException::withMessages([
                'return' => ['Return record not found.'],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => ['return' => $return],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $return = Sale::where('id', $id)
            ->where('status', 'returned')
            ->first();

        if (!$return) {
            throw ValidationException::withMessages([
                'return' => ['Return record not found.'],
            ]);
        }

        DB::transaction(function () use ($return) {
            foreach ($return->items as $item) {
                Product::where('id', $item->product_id)
                    ->decrement('current_stock', $item->quantity);
            }

            if ($return->customer_id) {
                Customer::where('id', $return->customer_id)
                    ->increment('current_balance', $return->total);
            }

            // Delete refund payment (polymorphic: Customer + invoice_number)
            if ($return->customer_id) {
                Payment::where('paymentable_type', Customer::class)
                    ->where('paymentable_id', $return->customer_id)
                    ->where('reference_number', $return->invoice_number)
                    ->delete();
            }

            foreach ($return->items as $item) {
                $item->delete();
            }

            $return->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Return record deleted and stock reversed.',
        ]);
    }
}
