<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Customer::query();

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status', 'active'));
        }

        if ($request->boolean('has_due')) {
            $query->whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0);
            });
        }

        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $allowedSorts = ['name', 'phone', 'email', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $customers = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'opening_balance' => 'sometimes|numeric|min:0',
            'credit_limit' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($request->phone) {
            $existing = Customer::where('phone', $request->phone)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'phone' => ['A customer with this phone number already exists.'],
                ]);
            }
        }

        if ($request->email) {
            $existing = Customer::where('email', $request->email)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'email' => ['A customer with this email already exists.'],
                ]);
            }
        }

        $customer = DB::transaction(function () use ($request) {
            return Customer::create([
                'name' => $request->name,
                'company' => $request->company,
                'phone' => $request->phone,
                'whatsapp' => $request->whatsapp,
                'email' => $request->email,
                'address' => $request->address,
                'opening_balance' => $request->opening_balance ?? 0,
                'current_balance' => $request->opening_balance ?? 0,
                'credit_limit' => $request->credit_limit ?? 999999999,
                'status' => $request->input('status', 'active'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully.',
            'data' => $customer,
        ], 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'company' => 'nullable|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'email' => 'sometimes|nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'opening_balance' => 'sometimes|numeric|min:0',
            'credit_limit' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($request->has('phone') && $request->phone !== null) {
            $existing = Customer::where('phone', $request->phone)->where('id', '!=', $customer->id)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'phone' => ['A customer with this phone number already exists.'],
                ]);
            }
        }

        if ($request->has('email') && $request->email !== null) {
            $existing = Customer::where('email', $request->email)->where('id', '!=', $customer->id)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'email' => ['A customer with this email already exists.'],
                ]);
            }
        }

        DB::transaction(function () use ($customer, $request) {
            $data = $request->only([
                'name', 'company', 'phone', 'whatsapp', 'email', 'address', 'opening_balance', 'current_balance', 'credit_limit', 'status',
            ]);

            if ($request->has('opening_balance')) {
                $hasSales = Sale::where('customer_id', $customer->id)->exists();
                if (!$hasSales) {
                    $data['current_balance'] = $request->opening_balance;
                }
            }

            $customer->update($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully.',
            'data' => ['customer' => $customer->fresh()],
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        DB::transaction(function () use ($customer) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            $saleIds = Sale::where('customer_id', $customer->id)->pluck('id');
            if ($saleIds->isNotEmpty()) {
                SaleItem::whereIn('sale_id', $saleIds)->delete();
            }
            Sale::where('customer_id', $customer->id)->delete();
            Payment::where('paymentable_type', Customer::class)
                ->where('paymentable_id', $customer->id)
                ->delete();
            $customer->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }

    public function ledger(Request $request, Customer $customer): JsonResponse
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

        $openingBalance = $customer->opening_balance;

        $salesQuery = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->orderBy('sale_date', 'asc');

        if ($fromDate) {
            $salesQuery->where('sale_date', '>=', $fromDate);
        }
        if ($toDate) {
            $salesQuery->where('sale_date', '<=', $toDate);
        }

        $paymentsQuery = Payment::where('paymentable_type', Customer::class)
            ->where('paymentable_id', $customer->id)
            ->orderBy('payment_date', 'asc');

        if ($fromDate) {
            $paymentsQuery->where('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $paymentsQuery->where('payment_date', '<=', $toDate);
        }

        $sales = $salesQuery->get(['id', 'invoice_number', 'total', 'paid_amount', 'sale_date']);
        $payments = $paymentsQuery->get(['id', 'amount', 'payment_type', 'payment_method', 'payment_date', 'reference_number']);

        $transactions = collect();

        foreach ($sales as $sale) {
            $transactions->push([
                'date' => $sale->sale_date,
                'type' => 'sale',
                'reference' => $sale->invoice_number,
                'debit' => (float) $sale->total,
                'credit' => (float) $sale->paid_amount,
                'description' => 'Sale #' . $sale->invoice_number,
            ]);
        }

        foreach ($payments as $payment) {
            $transactions->push([
                'date' => $payment->payment_date,
                'type' => 'payment',
                'reference' => $payment->reference_number,
                'debit' => $payment->payment_type === 'pay' ? (float) $payment->amount : 0,
                'credit' => $payment->payment_type === 'receive' ? (float) $payment->amount : 0,
                'description' => 'Payment - ' . ucfirst($payment->payment_type) . ' (' . $payment->payment_method . ')',
            ]);
        }

        $transactions = $transactions->sortBy('date')->values();

        $runningBalance = $openingBalance;
        $transactions = $transactions->map(function ($txn) use (&$runningBalance) {
            $runningBalance += $txn['debit'] - $txn['credit'];
            $txn['balance'] = round($runningBalance, 2);
            return $txn;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                ],
                'opening_balance' => (float) $openingBalance,
                'closing_balance' => (float) $runningBalance,
                'transactions' => $transactions,
            ],
        ]);
    }

    public function statement(Request $request, Customer $customer): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->endOfDay();

        $totalSales = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->sum('total');

        $totalPaid = Payment::where('paymentable_type', Customer::class)
            ->where('paymentable_id', $customer->id)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->where('payment_type', 'receive')
            ->sum('amount');

        $totalReturns = Sale::where('customer_id', $customer->id)
            ->where('status', 'returned')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->sum('total');

        $sales = Sale::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->with('items.product:id,name,product_code')
            ->orderBy('sale_date', 'asc')
            ->get();

        $payments = Payment::where('paymentable_type', Customer::class)
            ->where('paymentable_id', $customer->id)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->orderBy('payment_date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                ],
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_sales' => (float) $totalSales,
                    'total_paid' => (float) $totalPaid,
                    'total_returns' => (float) $totalReturns,
                    'balance' => round($totalSales - $totalPaid - $totalReturns, 2),
                ],
                'sales' => $sales,
                'payments' => $payments,
            ],
        ]);
    }

    public function dueReport(Request $request): JsonResponse
    {
        $customers = Customer::where('status', 'active')
            ->where('current_balance', '>', 0)
            ->with('sales:id,invoice_number,customer_id,total,paid_amount,due_amount,sale_date,status')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    public function sendReminder(Request $request, Customer $customer): JsonResponse
    {
        $request->validate([
            'message' => 'nullable|string|max:1000',
            'method' => 'required|in:sms,whatsapp,email',
        ]);

        $dueAmount = $customer->sales()
            ->where('due_amount', '>', 0)
            ->where('status', 'completed')
            ->get()
            ->sum(function ($sale) {
                return $sale->total - $sale->paid_amount;
            });

        if ($dueAmount <= 0) {
            throw ValidationException::withMessages([
                'customer' => ['This customer has no outstanding dues.'],
            ]);
        }

        $defaultMessage = "Dear {$customer->name}, your outstanding balance is {$dueAmount}. Please clear your dues at the earliest. Thank you.";
        $message = $request->get('message', $defaultMessage);

        // In production, integrate with SMS/WhatsApp/Email service
        // For now, we log the reminder
        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => 'send_reminder',
            'model_type' => Customer::class,
            'model_id' => $customer->id,
            'description' => "Reminder sent via {$request->method}: {$message}",
            'properties' => json_encode([
                'method' => $request->method,
                'message' => $message,
                'due_amount' => $dueAmount,
            ]),
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment reminder sent successfully.',
            'data' => [
                'customer' => $customer->name,
                'due_amount' => (float) $dueAmount,
                'method' => $request->method,
            ],
        ]);
    }
}
