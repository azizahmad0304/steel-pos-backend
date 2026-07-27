<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\HeldInvoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function products(Request $request): JsonResponse
    {
        $query = Product::where('status', 'active')
            ->with(['category:id,name']);

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->has('category_id') && $request->category_id !== null) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->select([
            'id', 'name', 'product_code', 'barcode', 'category_id',
            'selling_price', 'current_stock', 'unit',
        ])
        ->orderBy('name')
        ->paginate(min($request->get('per_page', 50), 100));

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function createSale(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'cutting_charges' => 'sometimes|numeric|min:0',
            'loading_charges' => 'sometimes|numeric|min:0',
            'discount_type' => 'sometimes|in:fixed,amount,percentage',
            'discount_value' => 'sometimes|numeric|min:0',
            'tax_rate' => 'sometimes|numeric|min:0|max:100',
            'payment_type' => 'required|in:cash,credit,split',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $paidAmount = $request->paid_amount;
        $paymentType = $request->payment_type;
        $totalDiscount = $request->get('discount_value', 0);
        $discountType = $request->get('discount_type', 'fixed') === 'fixed' ? 'amount' : $request->get('discount_type', 'amount');
        $taxRate = $request->get('tax_rate', 0);
        $cuttingCharges = $request->get('cutting_charges', 0);
        $loadingCharges = $request->get('loading_charges', 0);

        $subtotal = 0;
        foreach ($request->items as $item) {
            $subtotal += $item['quantity'] * $item['unit_price'];
        }
        $taxAmount = ($subtotal - $totalDiscount) * ($taxRate / 100);
        $totalAmount = $subtotal - $totalDiscount + $taxAmount + $cuttingCharges + $loadingCharges;
        $dueAmount = max(0, $totalAmount - $paidAmount);

        if ($paymentType === 'cash' && $paidAmount < $totalAmount) {
            throw ValidationException::withMessages([
                'paid_amount' => ['Cash payment must cover the total amount.'],
            ]);
        }
        if ($paymentType === 'credit' && !$request->customer_id) {
            throw ValidationException::withMessages([
                'customer_id' => ['Customer is required for credit sales.'],
            ]);
        }

        $paymentStatus = 'pending';
        if ($paymentType === 'cash' && $paidAmount >= $totalAmount) {
            $paymentStatus = 'paid';
        } elseif ($paymentType === 'credit' || ($paymentType === 'split' && $paidAmount < $totalAmount)) {
            $paymentStatus = 'partial';
        } elseif ($paidAmount >= $totalAmount) {
            $paymentStatus = 'paid';
        }

        $todayPrefix = 'INV-' . date('Ymd');
        $lastSaleToday = Sale::where('invoice_number', 'like', $todayPrefix . '-%')
            ->orderByRaw("CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED) DESC")
            ->first();
        if ($lastSaleToday) {
            $lastNum = intval(substr($lastSaleToday->invoice_number, strrpos($lastSaleToday->invoice_number, '-') + 1));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }
        $invoiceNumber = $todayPrefix . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

        $sale = DB::transaction(function () use ($request, $subtotal, $totalDiscount, $discountType, $taxRate, $taxAmount, $cuttingCharges, $loadingCharges, $totalAmount, $paidAmount, $dueAmount, $paymentType, $invoiceNumber) {
            $sale = Sale::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $request->customer_id,
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'cutting_charges' => $cuttingCharges,
                'loading_charges' => $loadingCharges,
                'discount_type' => $discountType,
                'discount_value' => $totalDiscount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_type' => $paymentType,
                'status' => 'completed',
                'is_hold' => false,
                'notes' => $request->notes,
                'created_by' => $request->user()->id,
            ]);

            foreach ($request->items as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);

                if ($product->current_stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$item['product_id']}" => [
                            "Insufficient stock for {$product->name}. Available: {$product->current_stock}",
                        ],
                    ]);
                }

                $lineTotal = $item['quantity'] * $item['unit_price'] + ($item['cutting_charges'] ?? 0);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? $product->unit,
                    'unit_price' => $item['unit_price'],
                    'cutting_charges' => $item['cutting_charges'] ?? 0,
                    'total_price' => round($lineTotal, 2),
                ]);

                $product->decrement('current_stock', $item['quantity']);
            }

            if ($request->customer_id && $paidAmount > 0) {
                Payment::create([
                    'paymentable_type' => Customer::class,
                    'paymentable_id' => $request->customer_id,
                    'amount' => $paidAmount,
                    'payment_type' => 'receive',
                    'payment_method' => $paymentType === 'split' ? 'split' : 'cash',
                    'reference_number' => $invoiceNumber,
                    'payment_date' => now(),
                    'notes' => 'POS Sale Payment',
                ]);
            }

            if ($request->customer_id && ($paymentType === 'credit' || $paymentType === 'split') && $dueAmount > 0) {
                Customer::where('id', $request->customer_id)->increment('current_balance', $dueAmount);
            }

            $overpayAmount = max(0, $paidAmount - $totalAmount);
            if ($request->customer_id && $overpayAmount > 0) {
                Customer::where('id', $request->customer_id)->decrement('current_balance', $overpayAmount);
            }

            return $sale;
        });

        $sale->load('items.product:id,name,product_code,unit');

        return response()->json([
            'success' => true,
            'message' => 'Sale completed successfully.',
            'data' => ['sale' => $sale],
        ], 201);
    }

    public function holdInvoice(Request $request): JsonResponse
    {
        $request->validate([
            'invoice_data' => 'required|array',
            'invoice_data.items' => 'required|array|min:1',
        ]);

        $heldInvoice = HeldInvoice::create([
            'invoice_data' => $request->invoice_data,
            'held_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invoice held successfully.',
            'data' => ['held_invoice' => $heldInvoice],
        ], 201);
    }

    public function resumeInvoice(HeldInvoice $heldInvoice): JsonResponse
    {
        $data = $heldInvoice->invoice_data;
        $items = $data['items'] ?? [];

        DB::transaction(function () use ($heldInvoice) {
            $heldInvoice->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Held invoice resumed.',
            'data' => [
                'held_invoice_id' => $heldInvoice->id,
                'customer_id' => $data['customer_id'] ?? null,
                'items' => $items,
                'subtotal' => (float) ($data['subtotal'] ?? 0),
                'discount' => (float) ($data['discount'] ?? 0),
                'tax_rate' => (float) ($data['tax_rate'] ?? 0),
                'total_amount' => (float) ($data['total_amount'] ?? 0),
                'payment_type' => $data['payment_type'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
            ],
        ]);
    }

    public function cancelHeldInvoice(HeldInvoice $heldInvoice): JsonResponse
    {
        DB::transaction(function () use ($heldInvoice) {
            $heldInvoice->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Held invoice cancelled.',
        ]);
    }

    public function getHeldInvoices(Request $request): JsonResponse
    {
        $invoices = HeldInvoice::with('heldBy:id,name,phone')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => ['held_invoices' => $invoices],
        ]);
    }
}
