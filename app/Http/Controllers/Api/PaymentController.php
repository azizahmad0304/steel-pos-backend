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
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query();

        if ($request->has('type') && $request->type !== null) {
            $query->where('payment_type', $request->type);
        }

        if ($request->has('payment_method') && $request->payment_method !== null) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('payment_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('payment_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        if ($request->has('customer_id') && $request->customer_id !== null) {
            $query->where('paymentable_type', Customer::class)
                  ->where('paymentable_id', $request->customer_id);
        }

        if ($request->has('supplier_id') && $request->supplier_id !== null) {
            $query->where('paymentable_type', Supplier::class)
                  ->where('paymentable_id', $request->supplier_id);
        }

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->get('sort_by', 'payment_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['amount', 'payment_date', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $payments = $query->paginate($perPage);

        $payments->getCollection()->transform(function ($payment) {
            if ($payment->paymentable_type === Customer::class) {
                $customer = Customer::find($payment->paymentable_id);
                $payment->entity_name = $customer ? $customer->name : null;
                $payment->entity_type = 'customer';
            } elseif ($payment->paymentable_type === Supplier::class) {
                $supplier = Supplier::find($payment->paymentable_id);
                $payment->entity_name = $supplier ? $supplier->name : null;
                $payment->entity_type = 'supplier';
            }
            return $payment;
        });

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'payable_type' => 'required|in:customer,supplier',
            'payable_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'sometimes|in:receive,pay',
            'payment_method' => 'required|in:cash,card,bank_transfer,check,cheque,mobile_payment,online,split',
            'reference' => 'nullable|string|max:100',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'sale_id' => 'nullable|exists:sales,id',
            'purchase_id' => 'nullable|exists:purchases,id',
        ]);

        $payableClass = $request->payable_type === 'customer' ? Customer::class : Supplier::class;
        $entity = $payableClass::find($request->payable_id);

        if (!$entity) {
            throw ValidationException::withMessages([
                'payable_id' => ['The selected entity does not exist.'],
            ]);
        }

        $paymentType = $request->type ?? ($request->payable_type === 'customer' ? 'receive' : 'pay');

        $payment = DB::transaction(function () use ($request, $payableClass, $entity, $paymentType) {
            $payment = Payment::create([
                'paymentable_type' => $payableClass,
                'paymentable_id' => $request->payable_id,
                'amount' => $request->amount,
                'payment_type' => $paymentType,
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number ?? $request->reference,
                'payment_date' => Carbon::parse($request->payment_date),
                'notes' => $request->notes,
            ]);

            if ($paymentType === 'receive') {
                $column = $payableClass === Customer::class ? 'current_balance' : 'payment_due';
                $entity->decrement($column, $request->amount);

                if ($request->sale_id) {
                    $sale = Sale::find($request->sale_id);
                    if ($sale) {
                        $applied = min($request->amount, $sale->due_amount);
                        if ($applied > 0) {
                            Sale::where('id', $request->sale_id)->increment('paid_amount', $applied);
                            Sale::where('id', $request->sale_id)->decrement('due_amount', $applied);
                        }
                    }
                }
            } elseif ($paymentType === 'pay') {
                $column = $payableClass === Supplier::class ? 'payment_due' : 'current_balance';
                $entity->decrement($column, $request->amount);

                if ($request->purchase_id) {
                    $purchase = Purchase::find($request->purchase_id);
                    if ($purchase) {
                        $applied = min($request->amount, $purchase->due_amount);
                        if ($applied > 0) {
                            Purchase::where('id', $request->purchase_id)->increment('paid_amount', $applied);
                            Purchase::where('id', $request->purchase_id)->decrement('due_amount', $applied);
                        }
                    }
                }
            }

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully.',
            'data' => ['payment' => $payment],
        ], 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        if ($payment->paymentable_type === Customer::class) {
            $payment->entity = Customer::find($payment->paymentable_id);
            $payment->entity_type = 'customer';
        } elseif ($payment->paymentable_type === Supplier::class) {
            $payment->entity = Supplier::find($payment->paymentable_id);
            $payment->entity_type = 'supplier';
        }

        return response()->json([
            'success' => true,
            'data' => ['payment' => $payment],
        ]);
    }

    public function destroy(Payment $payment): JsonResponse
    {
        DB::transaction(function () use ($payment) {
            if ($payment->paymentable_type === Customer::class) {
                $entity = Customer::find($payment->paymentable_id);
            } else {
                $entity = Supplier::find($payment->paymentable_id);
            }

            if ($entity) {
                $column = ($payment->paymentable_type === Supplier::class) ? 'payment_due' : 'current_balance';
                if ($payment->payment_type === 'receive' || $payment->payment_type === 'pay') {
                    $entity->increment($column, $payment->amount);
                } else {
                    $entity->decrement($column, $payment->amount);
                }
            }

            $payment->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment deleted and balances restored.',
        ]);
    }
}
