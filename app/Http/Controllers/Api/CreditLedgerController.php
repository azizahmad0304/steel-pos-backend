<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CreditLedgerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with([]);

        $query->where(function ($q) {
            $q->whereHas('sale', function ($sq) {
                $sq->where('payment_type', 'credit')
                   ->orWhere('payment_type', 'split');
            })
            ->orWhereHas('purchase', function ($pq) {
                $pq->where('payment_type', 'credit')
                   ->orWhere('payment_type', 'split');
            });
        });

        if ($request->has('type') && $request->type !== null) {
            $query->where('payment_type', $request->type);
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('payment_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('payment_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        $sortBy = $request->get('sort_by', 'payment_date');
        $sortOrder = $request->get('sort_order', 'desc');

        $query->orderBy($sortBy, $sortOrder);

        $perPage = min($request->get('per_page', 15), 100);
        $transactions = $query->paginate($perPage);

        $transactions->getCollection()->transform(function ($payment) {
            if ($payment->paymentable_type === Customer::class) {
                $entity = Customer::find($payment->paymentable_id);
                $payment->entity_name = $entity ? $entity->name : null;
                $payment->entity_type = 'customer';
            } elseif ($payment->paymentable_type === Supplier::class) {
                $entity = Supplier::find($payment->paymentable_id);
                $payment->entity_name = $entity ? $entity->name : null;
                $payment->entity_type = 'supplier';
            }
            return $payment;
        });

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    public function customerLedger(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $customers = Customer::where('status', 'active')
            ->whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0)
                  ->where('status', 'completed');
            })
            ->get();

        $result = $customers->map(function ($customer) use ($request) {
            $fromDate = $request->has('from_date') ? Carbon::parse($request->from_date)->startOfDay() : null;
            $toDate = $request->has('to_date') ? Carbon::parse($request->to_date)->endOfDay() : null;

            $salesQuery = Sale::where('customer_id', $customer->id)
                ->where('status', 'completed');

            if ($fromDate) {
                $salesQuery->where('sale_date', '>=', $fromDate);
            }
            if ($toDate) {
                $salesQuery->where('sale_date', '<=', $toDate);
            }

            $totalSales = $salesQuery->sum('total');

            $paymentsQuery = Payment::where('paymentable_type', Customer::class)
                ->where('paymentable_id', $customer->id)
                ->where('payment_type', 'receive');

            if ($fromDate) {
                $paymentsQuery->where('payment_date', '>=', $fromDate);
            }
            if ($toDate) {
                $paymentsQuery->where('payment_date', '<=', $toDate);
            }

            $totalPaid = $paymentsQuery->sum('amount');
            $totalReturns = Sale::where('customer_id', $customer->id)
                ->where('status', 'returned')
                ->whereBetween('sale_date', [$fromDate ?? Carbon::now()->startOfYear(), $toDate ?? Carbon::now()])
                ->sum('total');

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'total_sales' => (float) $totalSales,
                'total_paid' => (float) $totalPaid,
                'total_returns' => (float) $totalReturns,
                'due_amount' => round($totalSales - $totalPaid - $totalReturns, 2),
                'current_balance' => (float) $customer->current_balance,
            ];
        })
        ->filter(function ($item) {
            return $item['due_amount'] > 0;
        })
        ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'customers' => $result,
                'summary' => [
                    'total_customers' => $result->count(),
                    'total_due' => round($result->sum('due_amount'), 2),
                ],
            ],
        ]);
    }

    public function supplierLedger(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $suppliers = Supplier::where('status', 'active')
            ->whereHas('purchases', function ($q) {
                $q->where('payment_status', '!=', 'paid');
            })
            ->get();

        $result = $suppliers->map(function ($supplier) use ($request) {
            $fromDate = $request->has('from_date') ? Carbon::parse($request->from_date)->startOfDay() : null;
            $toDate = $request->has('to_date') ? Carbon::parse($request->to_date)->endOfDay() : null;

            $purchasesQuery = Purchase::where('supplier_id', $supplier->id);

            if ($fromDate) {
                $purchasesQuery->where('purchase_date', '>=', $fromDate);
            }
            if ($toDate) {
                $purchasesQuery->where('purchase_date', '<=', $toDate);
            }

            $totalPurchases = $purchasesQuery->sum('total');

            $paymentsQuery = Payment::where('paymentable_type', Supplier::class)
                ->where('paymentable_id', $supplier->id)
                ->where('payment_type', 'pay');

            if ($fromDate) {
                $paymentsQuery->where('payment_date', '>=', $fromDate);
            }
            if ($toDate) {
                $paymentsQuery->where('payment_date', '<=', $toDate);
            }

            $totalPaid = $paymentsQuery->sum('amount');

            return [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'phone' => $supplier->phone,
                'company' => $supplier->company,
                'total_purchases' => (float) $totalPurchases,
                'total_paid' => (float) $totalPaid,
                'due_amount' => round($totalPurchases - $totalPaid, 2),
                'current_balance' => (float) $supplier->payment_due,
            ];
        })
        ->filter(function ($item) {
            return $item['due_amount'] > 0;
        })
        ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'suppliers' => $result,
                'summary' => [
                    'total_suppliers' => $result->count(),
                    'total_due' => round($result->sum('due_amount'), 2),
                ],
            ],
        ]);
    }

    public function dueReminders(Request $request): JsonResponse
    {
        $customersWithDue = Customer::where('status', 'active')
            ->whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0)
                  ->where('status', 'completed');
            })
            ->get()
            ->map(function ($customer) {
                $dueAmount = $customer->sales()
                    ->where('due_amount', '>', 0)
                    ->where('status', 'completed')
                    ->get()
                    ->sum(function ($sale) {
                        return $sale->total - $sale->paid_amount;
                    });

                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'due_amount' => round($dueAmount, 2),
                ];
            })
            ->filter(function ($item) {
                return $item['due_amount'] > 0;
            })
            ->sortByDesc('due_amount')
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'reminders' => $customersWithDue,
                'summary' => [
                    'total_customers' => $customersWithDue->count(),
                    'total_due' => round($customersWithDue->sum('due_amount'), 2),
                ],
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $totalCustomerDue = Sale::where('due_amount', '>', 0)
            ->where('status', 'completed')
            ->sum(DB::raw('total - paid_amount'));

        $totalSupplierDue = Purchase::where('payment_status', '!=', 'paid')
            ->sum(DB::raw('total - paid_amount'));

        $customerCount = Customer::where('status', 'active')
            ->whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0)
                  ->where('status', 'completed');
            })
            ->count();

        $supplierCount = Supplier::where('status', 'active')
            ->whereHas('purchases', function ($q) {
                $q->where('payment_status', '!=', 'paid');
            })
            ->count();

        $totalReceived = Payment::where('payment_type', 'receive')
            ->sum('amount');

        $totalPaid = Payment::where('payment_type', 'pay')
            ->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_customer_due' => (float) $totalCustomerDue,
                'total_supplier_due' => (float) $totalSupplierDue,
                'net_credit' => round($totalCustomerDue - $totalSupplierDue, 2),
                'customers_with_due' => $customerCount,
                'suppliers_with_due' => $supplierCount,
                'total_received' => (float) $totalReceived,
                'total_paid' => (float) $totalPaid,
            ],
        ]);
    }
}
