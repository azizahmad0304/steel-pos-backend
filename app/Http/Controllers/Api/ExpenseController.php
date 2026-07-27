<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Expense::with('creator');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('expense_number', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->date_from) {
            $query->where('expense_date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('expense_date', '<=', $request->date_to);
        }

        $perPage = $request->per_page ?? 20;
        $expenses = $query->orderBy('expense_date', 'desc')->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $expenses,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'description' => 'nullable|string|max:1000',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque,card,online',
            'reference' => 'nullable|string|max:255',
        ]);

        $validated['expense_number'] = Expense::generateExpenseNumber();
        $validated['created_by'] = $request->user()->id;

        $expense = Expense::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Expense created successfully',
            'data' => $expense,
        ], 201);
    }

    public function show(Expense $expense): JsonResponse
    {
        $expense->load('creator');

        return response()->json([
            'success' => true,
            'data' => $expense,
        ]);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'description' => 'nullable|string|max:1000',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque,card,online',
            'reference' => 'nullable|string|max:255',
        ]);

        $expense->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Expense updated successfully',
            'data' => $expense,
        ]);
    }

    public function destroy(Expense $expense): JsonResponse
    {
        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Expense deleted successfully',
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Expense::distinct()->pluck('category')->sort()->values();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $query = Expense::query();

        if ($request->date_from) {
            $query->where('expense_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('expense_date', '<=', $request->date_to);
        }

        $total = (clone $query)->sum('amount');
        $byCategory = (clone $query)->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
        $byPayment = (clone $query)->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'by_category' => $byCategory,
                'by_payment_method' => $byPayment,
                'count' => (clone $query)->count(),
            ],
        ]);
    }
}
