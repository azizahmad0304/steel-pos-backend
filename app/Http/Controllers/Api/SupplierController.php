<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query();

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status', 'active'));
        }

        if ($request->boolean('has_due')) {
            $query->whereHas('purchases', function ($q) {
                $q->where('payment_status', '!=', 'paid');
            });
        }

        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $allowedSorts = ['name', 'phone', 'company', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $suppliers = $query->paginate($perPage);

        $suppliers->getCollection()->transform(function ($supplier) {
            $supplier->payment_due = $supplier->totalDue();
            return $supplier;
        });

        return response()->json([
            'success' => true,
            'data' => $suppliers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'payment_due' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($request->phone) {
            $existing = Supplier::where('phone', $request->phone)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'phone' => ['A supplier with this phone number already exists.'],
                ]);
            }
        }

        if ($request->email) {
            $existing = Supplier::where('email', $request->email)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'email' => ['A supplier with this email already exists.'],
                ]);
            }
        }

        $supplier = DB::transaction(function () use ($request) {
            return Supplier::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'company' => $request->company,
                'address' => $request->address,
                'payment_due' => $request->input('payment_due', 0),
                'status' => $request->input('status', 'active'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Supplier created successfully.',
            'data' => ['supplier' => $supplier],
        ], 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $supplier->payment_due = $supplier->totalDue();

        return response()->json([
            'success' => true,
            'data' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'email' => 'sometimes|nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'payment_due' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($request->has('phone') && $request->phone !== null) {
            $existing = Supplier::where('phone', $request->phone)->where('id', '!=', $supplier->id)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'phone' => ['A supplier with this phone number already exists.'],
                ]);
            }
        }

        if ($request->has('email') && $request->email !== null) {
            $existing = Supplier::where('email', $request->email)->where('id', '!=', $supplier->id)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'email' => ['A supplier with this email already exists.'],
                ]);
            }
        }

        DB::transaction(function () use ($supplier, $request) {
            $supplier->update($request->only([
                'name', 'phone', 'email', 'company', 'address', 'payment_due', 'status',
            ]));
        });

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated successfully.',
            'data' => ['supplier' => $supplier->fresh()],
        ]);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        DB::transaction(function () use ($supplier) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            $purchaseIds = Purchase::where('supplier_id', $supplier->id)->pluck('id');
            if ($purchaseIds->isNotEmpty()) {
                DB::table('purchase_items')->whereIn('purchase_id', $purchaseIds)->delete();
            }
            Purchase::where('supplier_id', $supplier->id)->delete();
            Payment::where('paymentable_type', Supplier::class)
                ->where('paymentable_id', $supplier->id)
                ->delete();
            $supplier->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        return response()->json([
            'success' => true,
            'message' => 'Supplier deleted successfully.',
        ]);
    }

    public function ledger(Request $request, Supplier $supplier): JsonResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $fromDate = $request->get('from_date') ?? $request->get('date_from');
        $toDate = $request->get('to_date') ?? $request->get('date_to');
        $fromDate = $fromDate ? Carbon::parse($fromDate)->startOfDay() : null;
        $toDate = $toDate ? Carbon::parse($toDate)->endOfDay() : null;

        $openingBalance = $supplier->totalDue();

        $purchasesQuery = Purchase::where('supplier_id', $supplier->id)
            ->orderBy('purchase_date', 'asc');

        if ($fromDate) {
            $purchasesQuery->where('purchase_date', '>=', $fromDate);
        }
        if ($toDate) {
            $purchasesQuery->where('purchase_date', '<=', $toDate);
        }

        $paymentsQuery = Payment::where('paymentable_type', Supplier::class)
            ->where('paymentable_id', $supplier->id)
            ->orderBy('payment_date', 'asc');

        if ($fromDate) {
            $paymentsQuery->where('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $paymentsQuery->where('payment_date', '<=', $toDate);
        }

        $purchases = $purchasesQuery->get(['id', 'purchase_number', 'total', 'paid_amount', 'purchase_date']);
        $payments = $paymentsQuery->get(['id', 'amount', 'payment_type', 'payment_method', 'payment_date', 'reference_number']);

        $transactions = collect();

        foreach ($purchases as $purchase) {
            $transactions->push([
                'date' => $purchase->purchase_date,
                'type' => 'purchase',
                'reference' => $purchase->purchase_number,
                'debit' => (float) $purchase->paid_amount,
                'credit' => (float) $purchase->total,
                'description' => 'Purchase #' . $purchase->purchase_number,
            ]);
        }

        foreach ($payments as $payment) {
            $transactions->push([
                'date' => $payment->payment_date,
                'type' => 'payment',
                'reference' => $payment->reference_number,
                'debit' => $payment->payment_type === 'pay' ? (float) $payment->amount : 0,
                'credit' => $payment->payment_type === 'pay' ? 0 : (float) $payment->amount,
                'description' => 'Payment - ' . ucfirst($payment->payment_type) . ' (' . $payment->payment_method . ')',
            ]);
        }

        $transactions = $transactions->sortBy('date')->values();

        $runningBalance = $openingBalance;
        $transactions = $transactions->map(function ($txn) use (&$runningBalance) {
            $runningBalance += $txn['credit'] - $txn['debit'];
            $txn['balance'] = round($runningBalance, 2);
            return $txn;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'supplier' => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'phone' => $supplier->phone,
                ],
                'opening_balance' => (float) $openingBalance,
                'closing_balance' => (float) $runningBalance,
                'transactions' => $transactions,
            ],
        ]);
    }

    public function statement(Request $request, Supplier $supplier): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->endOfDay();

        $totalPurchases = Purchase::where('supplier_id', $supplier->id)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->sum('total');

        $totalPaid = Payment::where('paymentable_type', Supplier::class)
            ->where('paymentable_id', $supplier->id)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->where('payment_type', 'pay')
            ->sum('amount');

        $totalReturns = Purchase::where('supplier_id', $supplier->id)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->sum('total');

        $purchases = Purchase::where('supplier_id', $supplier->id)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->with('items.product:id,name,product_code')
            ->orderBy('purchase_date', 'asc')
            ->get();

        $payments = Payment::where('paymentable_type', Supplier::class)
            ->where('paymentable_id', $supplier->id)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->orderBy('payment_date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'supplier' => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'phone' => $supplier->phone,
                    'company' => $supplier->company,
                ],
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_purchases' => (float) $totalPurchases,
                    'total_paid' => (float) $totalPaid,
                    'total_returns' => (float) $totalReturns,
                    'balance' => round($totalPurchases - $totalPaid - $totalReturns, 2),
                ],
                'purchases' => $purchases,
                'payments' => $payments,
            ],
        ]);
    }

    public function dueReport(Request $request): JsonResponse
    {
        $suppliers = Supplier::where('status', 'active')
            ->whereHas('purchases', function ($q) {
                $q->where('payment_status', '!=', 'paid');
            })
            ->with(['purchases' => function ($q) {
                $q->where('payment_status', '!=', 'paid')
                  ->select('id', 'purchase_number', 'supplier_id', 'total', 'paid_amount', 'purchase_date', 'payment_status');
            }])
            ->get()
            ->map(function ($supplier) {
                $dueAmount = $supplier->purchases->sum(function ($purchase) {
                    return $purchase->total - $purchase->paid_amount;
                });

                return [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'phone' => $supplier->phone,
                    'company' => $supplier->company,
                    'due_amount' => round($dueAmount, 2),
                    'pending_invoices' => $supplier->purchases->count(),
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
                'suppliers' => $suppliers,
                'summary' => [
                    'total_suppliers_with_due' => $suppliers->count(),
                    'total_due_amount' => round($suppliers->sum('due_amount'), 2),
                ],
            ],
        ]);
    }
}
