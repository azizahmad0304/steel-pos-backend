<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::with(['supplier:id,name,phone,company', 'createdBy:id,name']);

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('supplier_id') && $request->supplier_id !== null) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->has('payment_status') && $request->payment_status !== null) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('purchase_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('purchase_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        $sortBy = $request->get('sort_by', 'purchase_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['purchase_number', 'total', 'purchase_date', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $purchases = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $purchases,
        ]);
    }

    public function show(Purchase $purchase): JsonResponse
    {
        $purchase->load([
            'supplier:id,name,phone,company,email,address',
            'createdBy:id,name',
            'items' => function ($q) {
                $q->with('product:id,name,product_code,barcode,unit');
            },
        ]);

        return response()->json([
            'success' => true,
            'data' => ['purchase' => $purchase],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount' => 'sometimes|numeric|min:0',
            'tax_rate' => 'sometimes|numeric|min:0|max:100',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $purchase = DB::transaction(function () use ($request) {
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }

            $discount = $request->get('discount', 0);
            $taxRate = $request->get('tax_rate', 0);
            $taxAmount = ($subtotal - $discount) * ($taxRate / 100);
            $totalAmount = $subtotal - $discount + $taxAmount;

            $paidAmount = $request->paid_amount ?? 0;

            $paymentStatus = 'pending';
            if ($paidAmount >= $totalAmount) {
                $paymentStatus = 'paid';
            } else {
                $paymentStatus = 'partial';
            }

            $paymentMethod = $request->payment_method ?? 'cash';

            // Generate reference number
            $todayPrefix = 'PUR-' . date('Ymd');
            $lastPurchase = Purchase::where('purchase_number', 'like', $todayPrefix . '-%')
                ->orderBy('purchase_number', 'desc')
                ->first();
            if ($lastPurchase) {
                $lastNum = intval(substr($lastPurchase->purchase_number, strrpos($lastPurchase->purchase_number, '-') + 1));
                $nextNum = $lastNum + 1;
            } else {
                $nextNum = 1;
            }
            $referenceNumber = $todayPrefix . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

            $purchase = Purchase::create([
                'purchase_number' => $referenceNumber,
                'supplier_id' => $request->supplier_id,
                'purchase_date' => now(),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'discount' => $discount,
                'total' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => max(0, $totalAmount - $paidAmount),
                'payment_status' => $paymentStatus,
                'notes' => $request->notes,
                'created_by' => $request->user()->id,
            ]);

            foreach ($request->items as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);
                $lineTotal = $item['quantity'] * $item['unit_price'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => round($lineTotal, 2),
                ]);

                $product->increment('current_stock', $item['quantity']);

                if ($item['unit_price'] > 0) {
                    $product->update(['purchase_price' => $item['unit_price']]);
                }
            }

            $dueAmount = max(0, $totalAmount - $paidAmount);
            $overpayAmount = max(0, $paidAmount - $totalAmount);

            if ($dueAmount > 0) {
                Supplier::where('id', $request->supplier_id)
                    ->increment('payment_due', $dueAmount);
            }

            if ($overpayAmount > 0) {
                Supplier::where('id', $request->supplier_id)
                    ->decrement('payment_due', $overpayAmount);
            }

            if ($paidAmount > 0) {
                Payment::create([
                    'paymentable_type' => Supplier::class,
                    'paymentable_id' => $request->supplier_id,
                    'amount' => $paidAmount,
                    'payment_type' => 'pay',
                    'payment_method' => $paymentMethod,
                    'reference_number' => $referenceNumber,
                    'payment_date' => now(),
                    'notes' => 'Purchase Payment',
                ]);
            }

            $purchase->load('items.product:id,name,product_code,unit');

            return $purchase;
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase created and stock updated.',
            'data' => ['purchase' => $purchase],
        ], 201);
    }

    public function update(Request $request, Purchase $purchase): JsonResponse
    {
        $request->validate([
            'supplier_id' => 'sometimes|exists:suppliers,id',
            'discount' => 'sometimes|numeric|min:0',
            'tax_rate' => 'sometimes|numeric|min:0|max:100',
            'paid_amount' => 'sometimes|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $purchase) {
            $data = $request->only([
                'supplier_id', 'discount', 'tax_rate', 'paid_amount', 'notes',
            ]);

            if (isset($data['discount']) || isset($data['tax_rate'])) {
                $discount = $data['discount'] ?? $purchase->discount;
                $taxRate = $data['tax_rate'] ?? $purchase->tax_rate;
                $taxAmount = ($purchase->subtotal - $discount) * ($taxRate / 100);
                $data['tax_amount'] = $taxAmount;
                $data['total'] = $purchase->subtotal - $discount + $taxAmount;
            }

            if (isset($data['paid_amount'])) {
                $totalAmount = $data['total'] ?? $purchase->total;
                if ($data['paid_amount'] >= $totalAmount) {
                    $data['payment_status'] = 'paid';
                } else {
                    $data['payment_status'] = 'partial';
                }
            }

            $purchase->update($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase updated successfully.',
            'data' => ['purchase' => $purchase->fresh()],
        ]);
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                Product::where('id', $item->product_id)
                    ->decrement('current_stock', $item->quantity);
            }

            if ($purchase->supplier_id) {
                $dueAmount = $purchase->total - $purchase->paid_amount;
                if ($dueAmount > 0) {
                    Supplier::where('id', $purchase->supplier_id)
                        ->decrement('payment_due', $dueAmount);
                }
            }

            // Delete payments for this purchase (polymorphic: Supplier + purchase_number)
            if ($purchase->supplier_id) {
                Payment::where('paymentable_type', Supplier::class)
                    ->where('paymentable_id', $purchase->supplier_id)
                    ->where('reference_number', $purchase->purchase_number)
                    ->delete();
            }
            $purchase->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase cancelled and stock restored.',
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:purchases,id',
        ]);

        DB::transaction(function () use ($request) {
            $purchases = Purchase::whereIn('id', $request->ids)
                ->get();

            foreach ($purchases as $purchase) {
                foreach ($purchase->items as $item) {
                    Product::where('id', $item->product_id)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($purchase->supplier_id) {
                    $dueAmount = $purchase->total - $purchase->paid_amount;
                    if ($dueAmount > 0) {
                        Supplier::where('id', $purchase->supplier_id)
                            ->decrement('payment_due', $dueAmount);
                    }
                }

                // Delete payments for this purchase (polymorphic: Supplier + purchase_number)
                if ($purchase->supplier_id) {
                    Payment::where('paymentable_type', Supplier::class)
                        ->where('paymentable_id', $purchase->supplier_id)
                        ->where('reference_number', $purchase->purchase_number)
                        ->delete();
                }
                $purchase->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Selected purchases cancelled and stock restored.',
        ]);
    }

    public function returnPurchase(Request $request, Purchase $purchase): JsonResponse
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $purchase) {
            $returnSubtotal = 0;

            foreach ($request->items as $item) {
                $purchaseItem = PurchaseItem::where('id', $item['purchase_item_id'])
                    ->where('purchase_id', $purchase->id)
                    ->first();

                if (!$purchaseItem) {
                    throw ValidationException::withMessages([
                        "items.{$item['purchase_item_id']}" => ['Purchase item not found.'],
                    ]);
                }

                if ($item['quantity'] > $purchaseItem->quantity) {
                    throw ValidationException::withMessages([
                        "items.{$item['purchase_item_id']}" => [
                            "Return quantity cannot exceed purchased quantity ({$purchaseItem->quantity}).",
                        ],
                    ]);
                }

                $returnSubtotal += $item['quantity'] * $purchaseItem->unit_price;

                Product::where('id', $purchaseItem->product_id)
                    ->decrement('current_stock', $item['quantity']);
            }

            // Adjust supplier balance
            if ($purchase->supplier_id) {
                $refundAmount = $returnSubtotal;
                Supplier::where('id', $purchase->supplier_id)
                    ->decrement('payment_due', $refundAmount);
            }

            // Record refund payment
            if ($purchase->paid_amount > 0) {
                $refundAmount = min($returnSubtotal, $purchase->paid_amount);
                Payment::create([
                    'paymentable_type' => Supplier::class,
                    'paymentable_id' => $purchase->supplier_id,
                    'amount' => $refundAmount,
                    'payment_type' => 'receive',
                    'payment_method' => 'cash',
                    'reference_number' => $purchase->purchase_number . '-RET',
                    'payment_date' => now(),
                    'notes' => 'Refund for return',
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
}
