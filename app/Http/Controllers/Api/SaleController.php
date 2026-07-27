<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sale::with(['customer:id,name,phone', 'createdBy:id,name']);

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('customer_id') && $request->customer_id !== null) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->has('payment_type') && $request->payment_type !== null) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->has('status') && $request->status !== null) {
            $query->where('status', $request->status);
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('sale_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('sale_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        if ($request->has('product_id') && $request->product_id !== null) {
            $query->whereHas('items', function ($iq) use ($request) {
                $iq->where('product_id', $request->product_id);
            });
        }

        $sortBy = $request->get('sort_by', 'sale_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['invoice_number', 'total', 'sale_date', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $sales = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $sales,
        ]);
    }

    public function show(Sale $sale): JsonResponse
    {
        $sale->load([
            'customer:id,name,phone,email,address',
            'createdBy:id,name',
            'items' => function ($q) {
                $q->with('product:id,name,product_code,barcode,unit');
            },
            'payments',
        ]);

        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }

    public function update(Request $request, Sale $sale): JsonResponse
    {
        if ($sale->status === 'cancelled' || $sale->status === 'returned') {
            throw ValidationException::withMessages([
                'sale' => ['Cannot update a cancelled or returned sale.'],
            ]);
        }

        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'discount' => 'sometimes|numeric|min:0',
            'tax_rate' => 'sometimes|numeric|min:0|max:100',
            'paid_amount' => 'sometimes|numeric|min:0',
            'payment_type' => 'sometimes|in:cash,credit,split',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $sale) {
            $data = $request->only([
                'customer_id', 'discount', 'tax_rate', 'paid_amount', 'payment_type', 'notes',
            ]);

            if (isset($data['discount'])) {
                $data['discount_type'] = 'fixed';
                $data['discount_value'] = $data['discount'];
                unset($data['discount']);
            }

            if (isset($data['discount_value']) || isset($data['tax_rate'])) {
                $discount = $data['discount_value'] ?? $sale->discount_value;
                $taxRate = $data['tax_rate'] ?? $sale->tax_rate;
                $taxAmount = ($sale->subtotal - $discount) * ($taxRate / 100);
                $data['tax_amount'] = $taxAmount;
                $data['total'] = $sale->subtotal - $discount + $taxAmount;
            }

            if (isset($data['paid_amount'])) {
                $totalAmount = $data['total'] ?? $sale->total;
                if ($data['paid_amount'] >= $totalAmount) {
                    $data['due_amount'] = 0;
                } else {
                    $data['due_amount'] = $totalAmount - $data['paid_amount'];
                }
            }

            $sale->update($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale updated successfully.',
            'data' => ['sale' => $sale->fresh()],
        ]);
    }

    public function destroy(Sale $sale): JsonResponse
    {
        DB::transaction(function () use ($sale) {
            // Restore stock
            foreach ($sale->items as $item) {
                Product::where('id', $item->product_id)
                    ->increment('current_stock', $item->quantity);
            }

            // Update customer balance
            if ($sale->customer_id) {
                $dueAmount = $sale->total - $sale->paid_amount;
                if ($dueAmount > 0) {
                    Customer::where('id', $sale->customer_id)
                        ->decrement('current_balance', $dueAmount);
                }
            }

            // Delete payments for this sale
            if ($sale->customer_id) {
                Payment::where('paymentable_type', Customer::class)
                    ->where('paymentable_id', $sale->customer_id)
                    ->where('reference_number', $sale->invoice_number)
                    ->delete();
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            SaleItem::where('sale_id', $sale->id)->delete();
            $sale->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale deleted successfully.',
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:sales,id',
        ]);

        DB::transaction(function () use ($request) {
            $sales = Sale::whereIn('id', $request->ids)->get();

            foreach ($sales as $sale) {
                foreach ($sale->items as $item) {
                    Product::where('id', $item->product_id)
                        ->increment('current_stock', $item->quantity);
                }

                if ($sale->customer_id) {
                    $dueAmount = $sale->total - $sale->paid_amount;
                    if ($dueAmount > 0) {
                        Customer::where('id', $sale->customer_id)
                            ->decrement('current_balance', $dueAmount);
                    }

                    Payment::where('paymentable_type', Customer::class)
                        ->where('paymentable_id', $sale->customer_id)
                        ->where('reference_number', $sale->invoice_number)
                        ->delete();
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            SaleItem::whereIn('sale_id', $request->ids)->delete();
            Sale::whereIn('id', $request->ids)->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        return response()->json([
            'success' => true,
            'message' => 'Selected sales deleted successfully.',
        ]);
    }

    public function returnSale(Request $request, Sale $sale): JsonResponse
    {
        if ($sale->status !== 'completed') {
            throw ValidationException::withMessages([
                'sale' => ['Only completed sales can be returned.'],
            ]);
        }

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        $return = DB::transaction(function () use ($request, $sale) {
            $returnSubtotal = 0;
            $items = [];

            foreach ($request->items as $item) {
                $saleItem = SaleItem::where('id', $item['sale_item_id'])
                    ->where('sale_id', $sale->id)
                    ->first();

                if (!$saleItem) {
                    throw ValidationException::withMessages([
                        "items.{$item['sale_item_id']}" => ['Sale item not found.'],
                    ]);
                }

                if ($item['quantity'] > $saleItem->quantity) {
                    throw ValidationException::withMessages([
                        "items.{$item['sale_item_id']}" => [
                            "Return quantity cannot exceed sold quantity ({$saleItem->quantity}).",
                        ],
                    ]);
                }

                $returnSubtotal += $item['quantity'] * $saleItem->unit_price;
                $items[] = [
                    'product_id' => $saleItem->product_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $saleItem->unit_price,
                    'total_price' => $item['quantity'] * $saleItem->unit_price,
                ];

                // Restore stock
                Product::where('id', $saleItem->product_id)
                    ->increment('current_stock', $item['quantity']);
            }

            // Generate return number
            $todayPrefix = 'RET-' . date('Ymd');
            $lastReturn = Sale::where('invoice_number', 'like', $todayPrefix . '-%')
                ->orderBy('invoice_number', 'desc')
                ->first();
            if ($lastReturn) {
                $lastNum = intval(substr($lastReturn->invoice_number, strrpos($lastReturn->invoice_number, '-') + 1));
                $nextNum = $lastNum + 1;
            } else {
                $nextNum = 1;
            }
            $returnNumber = $todayPrefix . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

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
                'notes' => $request->reason ?? 'Return for ' . $sale->invoice_number,
                'created_by' => $request->user()->id,
            ]);

            foreach ($items as $item) {
                SaleItem::create([
                    'sale_id' => $returnSale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? 'kg',
                    'unit_price' => $item['unit_price'],
                    'cutting_charges' => $item['cutting_charges'] ?? 0,
                    'total_price' => $item['total_price'],
                ]);
            }

            // Adjust customer balance
            if ($sale->customer_id) {
                Customer::where('id', $sale->customer_id)
                    ->decrement('current_balance', $returnSubtotal);
            }

            // Record refund payment if originally paid
            if ($sale->paid_amount > 0) {
                $refundAmount = min($returnSubtotal, $sale->paid_amount);
                Payment::create([
                    'paymentable_type' => Customer::class,
                    'paymentable_id' => $sale->customer_id,
                    'amount' => $refundAmount,
                    'payment_type' => 'pay',
                    'payment_method' => 'cash',
                    'reference_number' => $returnNumber,
                    'payment_date' => now(),
                    'notes' => 'Refund for return',
                ]);
            }

            return $returnSale;
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale return processed successfully.',
            'data' => ['return_sale' => $return->load('items.product:id,name,product_code')],
        ], 201);
    }

    public function reprintInvoice(Sale $sale): JsonResponse
    {
        $sale->load([
            'customer:id,name,phone,email,address',
            'items.product:id,name,product_code,unit',
            'createdBy:id,name',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => [
                    'sale' => $sale,
                    'company' => [
                        'name' => setting('company_name', 'Steel POS'),
                        'address' => setting('company_address', ''),
                        'phone' => setting('company_phone', ''),
                        'email' => setting('company_email', ''),
                        'tax_number' => setting('company_tax_number', ''),
                    ],
                    'totals' => [
                        'subtotal' => (float) $sale->subtotal,
                        'discount' => (float) $sale->discount_value,
                        'tax_amount' => (float) $sale->tax_amount,
                        'total_amount' => (float) $sale->total,
                        'paid_amount' => (float) $sale->paid_amount,
                        'due_amount' => round($sale->total - $sale->paid_amount, 2),
                    ],
                ],
            ],
        ]);
    }

    public function salesAnalytics(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->get('from_date') ? Carbon::parse($request->from_date)->startOfDay() : Carbon::now()->startOfMonth();
        $toDate = $request->get('to_date') ? Carbon::parse($request->to_date)->endOfDay() : Carbon::now()->endOfDay();

        $sales = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate]);

        $totalSales = (clone $sales)->sum('total');
        $totalCost = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->sum(DB::raw('sale_items.quantity * products.purchase_price'));

        $dailySales = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->select(
                DB::raw('DATE(sale_date) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as amount')
            )
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('date')
            ->get();

        $paymentTypeBreakdown = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->select('payment_type', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as amount'))
            ->groupBy('payment_type')
            ->get();

        $topProducts = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->select(
                'products.id',
                'products.name',
                'products.product_code',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total_price) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.product_code')
            ->orderByDesc('total_revenue')
            ->limit(20)
            ->get();

        $topCustomers = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->whereNotNull('customer_id')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->select(
                'customers.id',
                'customers.name',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(sales.total) as total_spent')
            )
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total_spent')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate instanceof Carbon ? $fromDate->format('Y-m-d') : $fromDate,
                    'to' => $toDate instanceof Carbon ? $toDate->format('Y-m-d') : $toDate,
                ],
                'summary' => [
                    'total_sales' => (float) $totalSales,
                    'total_cost' => (float) $totalCost,
                    'total_profit' => round($totalSales - $totalCost, 2),
                    'total_orders' => (clone $sales)->count(),
                    'average_order_value' => (clone $sales)->count() > 0 ? round($totalSales / (clone $sales)->count(), 2) : 0,
                ],
                'daily_sales' => $dailySales,
                'payment_type_breakdown' => $paymentTypeBreakdown,
                'top_products' => $topProducts,
                'top_customers' => $topCustomers,
            ],
        ]);
    }
}
