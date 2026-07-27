<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function normalizeDates(Request $request): array
    {
        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        $toDate = $request->input('to_date') ?? $request->input('date_to');
        return [$fromDate, $toDate];
    }

    public function salesReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'customer_id' => 'nullable|exists:customers,id',
            'payment_type' => 'nullable|in:cash,credit,split',
            'group_by' => 'nullable|in:day,week,month,year',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $query = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate]);

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->payment_type) {
            $query->where('payment_type', $request->payment_type);
        }

        $sales = $query->with(['customer:id,name,phone', 'createdBy:id,name'])->get();

        $totalSales = $sales->sum('total');
        $totalDiscount = $sales->sum('discount_value');
        $totalTax = $sales->sum('tax_amount');
        $totalCollected = $sales->sum('paid_amount');
        $totalDue = $totalSales - $totalCollected;

        $cost = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->sum(DB::raw('sale_items.quantity * products.purchase_price'));

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_sales' => (float) $totalSales,
                    'total_discount' => (float) $totalDiscount,
                    'total_tax' => (float) $totalTax,
                    'total_cost' => (float) $cost,
                    'total_profit' => round($totalSales - $cost, 2),
                    'total_collected' => (float) $totalCollected,
                    'total_due' => round($totalDue, 2),
                    'total_invoices' => $sales->count(),
                    'average_invoice' => $sales->count() > 0 ? round($totalSales / $sales->count(), 2) : 0,
                ],
                'sales' => $sales,
            ],
        ]);
    }

    public function productWiseReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $items = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.product_code',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as total_qty'),
                DB::raw('SUM(sale_items.total_price) as total_revenue'),
                DB::raw('SUM(sale_items.quantity * products.purchase_price) as total_cost'),
                DB::raw('COUNT(DISTINCT sales.id) as invoice_count')
            )
            ->groupBy('products.id', 'products.name', 'products.product_code', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => ['from' => $fromDate->format('Y-m-d'), 'to' => $toDate->format('Y-m-d')],
                'products' => $items,
            ],
        ]);
    }

    public function categoryWiseReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $items = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->select(
                'categories.id as category_id',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as total_qty'),
                DB::raw('SUM(sale_items.total_price) as total_revenue'),
                DB::raw('SUM(sale_items.quantity * products.purchase_price) as total_cost'),
                DB::raw('COUNT(DISTINCT sales.id) as invoice_count'),
                DB::raw('COUNT(DISTINCT sale_items.product_id) as product_count')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        $grandRevenue = $items->sum('total_revenue');

        $items = $items->map(function ($item) use ($grandRevenue) {
            $item->total_revenue = (float) $item->total_revenue;
            $item->total_cost = (float) $item->total_cost;
            $item->profit = round($item->total_revenue - $item->total_cost, 2);
            $item->share_pct = $grandRevenue > 0 ? round(($item->total_revenue / $grandRevenue) * 100, 1) : 0;
            return $item;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'period' => ['from' => $fromDate->format('Y-m-d'), 'to' => $toDate->format('Y-m-d')],
                'categories' => $items,
            ],
        ]);
    }

    public function purchaseReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'payment_type' => 'nullable|in:cash,credit,split',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $query = Purchase::whereBetween('purchase_date', [$fromDate, $toDate]);

        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->payment_type) {
            $query->where('payment_type', $request->payment_type);
        }

        $purchases = $query->with(['supplier:id,name,company', 'createdBy:id,name'])->get();

        $totalPurchases = $purchases->sum('total');
        $totalDiscount = $purchases->sum('discount');
        $totalTax = $purchases->sum('tax_amount');
        $totalPaid = $purchases->sum('paid_amount');
        $totalDue = $totalPurchases - $totalPaid;

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_purchases' => (float) $totalPurchases,
                    'total_discount' => (float) $totalDiscount,
                    'total_tax' => (float) $totalTax,
                    'total_paid' => (float) $totalPaid,
                    'total_due' => round($totalDue, 2),
                    'total_invoices' => $purchases->count(),
                    'average_invoice' => $purchases->count() > 0 ? round($totalPurchases / $purchases->count(), 2) : 0,
                ],
                'purchases' => $purchases,
            ],
        ]);
    }

    public function profitReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'period' => 'sometimes|in:daily,weekly,monthly,yearly',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();
        $period = $request->get('period') ?? $request->get('group_by', 'daily');
        $periodMap = ['day' => 'daily', 'week' => 'weekly', 'month' => 'monthly', 'year' => 'yearly'];
        $period = $periodMap[$period] ?? $period;

        $groupByFormat = match ($period) {
            'weekly' => '%Y-W%u',
            'monthly' => '%Y-%m',
            'yearly' => '%Y',
            default => 'Y-m-d',
        };

        $salesData = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->select(
                DB::raw("DATE_FORMAT(sale_date, '{$groupByFormat}') as period"),
                DB::raw('SUM(total) as total_sales'),
                DB::raw('SUM(discount_value) as total_discount'),
                DB::raw('SUM(tax_amount) as total_tax'),
                DB::raw('SUM(paid_amount) as total_collected')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $costData = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->select(
                DB::raw("DATE_FORMAT(sales.sale_date, '{$groupByFormat}') as period"),
                DB::raw('SUM(sale_items.quantity * products.purchase_price) as total_cost')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $merged = $salesData->map(function ($sale) use ($costData) {
            $cost = $costData->firstWhere('period', $sale->period);
            $totalCost = $cost ? $cost->total_cost : 0;
            $profit = $sale->total_sales - $totalCost;
            $margin = $sale->total_sales > 0 ? round(($profit / $sale->total_sales) * 100, 2) : 0;

            return [
                'period' => $sale->period,
                'total_sales' => (float) $sale->total_sales,
                'total_discount' => (float) $sale->total_discount,
                'total_tax' => (float) $sale->total_tax,
                'total_cost' => (float) $totalCost,
                'profit' => round($profit, 2),
                'profit_margin' => $margin,
                'total_collected' => (float) $sale->total_collected,
            ];
        });

        $totalSales = $merged->sum('total_sales');
        $totalCost = $merged->sum('total_cost');
        $totalProfit = $totalSales - $totalCost;

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                    'group_by' => $period,
                ],
                'summary' => [
                    'total_sales' => (float) $totalSales,
                    'total_cost' => (float) $totalCost,
                    'total_profit' => round($totalProfit, 2),
                    'average_margin' => $totalSales > 0 ? round(($totalProfit / $totalSales) * 100, 2) : 0,
                ],
                'data' => $merged,
            ],
        ]);
    }

    public function inventoryReport(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $query = Product::where('status', 'active')
            ->with(['category:id,name', 'supplier:id,name']);

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->get();

        $report = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'product_code' => $product->product_code,
                'barcode' => $product->barcode,
                'category' => $product->category->name ?? null,
                'supplier' => $product->supplier->name ?? null,
                'unit' => $product->unit,
                'cost_price' => (float) $product->purchase_price,
                'sale_price' => (float) $product->selling_price,
                'current_stock' => (int) $product->current_stock,
                'minimum_stock' => (int) $product->minimum_stock,
                'stock_value' => round($product->current_stock * $product->purchase_price, 2),
                'potential_revenue' => round($product->current_stock * $product->selling_price, 2),
                'potential_profit' => round($product->current_stock * ($product->selling_price - $product->purchase_price), 2),
                'status' => $product->current_stock <= 0 ? 'out_of_stock' :
                    ($product->current_stock <= $product->minimum_stock ? 'low_stock' : 'in_stock'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $report,
                'summary' => [
                    'total_products' => $report->count(),
                    'in_stock' => $report->where('status', 'in_stock')->count(),
                    'low_stock' => $report->where('status', 'low_stock')->count(),
                    'out_of_stock' => $report->where('status', 'out_of_stock')->count(),
                    'total_stock_value' => round($report->sum('stock_value'), 2),
                    'total_potential_revenue' => round($report->sum('potential_revenue'), 2),
                    'total_potential_profit' => round($report->sum('potential_profit'), 2),
                ],
            ],
        ]);
    }

    public function stockReport(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $query = Product::where('status', 'active')->with(['category:id,name']);

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->get();

        $categories = $products->groupBy(function ($p) {
            return $p->category->name ?? 'Uncategorized';
        })->map(function ($items, $categoryName) {
            return [
                'category' => $categoryName,
                'total_products' => $items->count(),
                'total_stock' => $items->sum('current_stock'),
                'total_value' => round($items->sum(function ($p) {
                    return $p->current_stock * $p->purchase_price;
                }), 2),
                'low_stock_count' => $items->filter(function ($p) {
                    return $p->current_stock <= $p->minimum_stock && $p->current_stock > 0;
                })->count(),
                'out_of_stock_count' => $items->filter(function ($p) {
                    return $p->current_stock <= 0;
                })->count(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
                'summary' => [
                    'total_products' => $products->count(),
                    'total_stock_value' => round($products->sum(function ($p) {
                        return $p->current_stock * $p->purchase_price;
                    }), 2),
                ],
            ],
        ]);
    }

    public function customerReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $customers = Sale::where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->whereNotNull('sales.customer_id')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->select(
                'customers.id',
                'customers.name',
                'customers.phone',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(sales.total) as total_purchased'),
                DB::raw('SUM(sales.paid_amount) as total_paid'),
                DB::raw('SUM(sales.total - sales.paid_amount) as total_due'),
                DB::raw('MAX(sales.sale_date) as last_purchase_date')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.phone')
            ->orderByDesc('total_purchased')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_customers' => $customers->count(),
                    'total_purchased' => round($customers->sum('total_purchased'), 2),
                    'total_paid' => round($customers->sum('total_paid'), 2),
                    'total_due' => round($customers->sum('total_due'), 2),
                ],
                'customers' => $customers,
            ],
        ]);
    }

    public function supplierReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $suppliers = Purchase::whereBetween('purchases.purchase_date', [$fromDate, $toDate])
            ->whereNotNull('purchases.supplier_id')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->select(
                'suppliers.id',
                'suppliers.name',
                'suppliers.phone',
                'suppliers.company',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(purchases.total) as total_purchased'),
                DB::raw('SUM(purchases.paid_amount) as total_paid'),
                DB::raw('SUM(purchases.total - purchases.paid_amount) as total_due'),
                DB::raw('MAX(purchases.purchase_date) as last_purchase_date')
            )
            ->groupBy('suppliers.id', 'suppliers.name', 'suppliers.phone', 'suppliers.company')
            ->orderByDesc('total_purchased')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_suppliers' => $suppliers->count(),
                    'total_purchased' => round($suppliers->sum('total_purchased'), 2),
                    'total_paid' => round($suppliers->sum('total_paid'), 2),
                    'total_due' => round($suppliers->sum('total_due'), 2),
                ],
                'suppliers' => $suppliers,
            ],
        ]);
    }

    public function creditReport(Request $request): JsonResponse
    {
        $customerDue = Sale::where('due_amount', '>', 0)
            ->where('sales.status', 'completed')
            ->whereNotNull('sales.customer_id')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->select(
                'customers.id',
                'customers.name',
                'customers.phone',
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(sales.total - sales.paid_amount) as due_amount'),
                DB::raw('MIN(sales.sale_date) as oldest_invoice'),
                DB::raw('MAX(sales.sale_date) as newest_invoice')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.phone')
            ->orderByDesc('due_amount')
            ->get();

        $supplierDue = Purchase::where('payment_status', '!=', 'paid')
            ->whereNotNull('supplier_id')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->select(
                'suppliers.id',
                'suppliers.name',
                'suppliers.phone',
                'suppliers.company',
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(purchases.total - purchases.paid_amount) as due_amount'),
                DB::raw('MIN(purchases.purchase_date) as oldest_invoice'),
                DB::raw('MAX(purchases.purchase_date) as newest_invoice')
            )
            ->groupBy('suppliers.id', 'suppliers.name', 'suppliers.phone', 'suppliers.company')
            ->orderByDesc('due_amount')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'customer_dues' => [
                    'data' => $customerDue,
                    'total' => round($customerDue->sum('due_amount'), 2),
                ],
                'supplier_dues' => [
                    'data' => $supplierDue,
                    'total' => round($supplierDue->sum('due_amount'), 2),
                ],
                'net_credit' => round($customerDue->sum('due_amount') - $supplierDue->sum('due_amount'), 2),
            ],
        ]);
    }

    public function paymentReport(Request $request): JsonResponse
    {
        [$fromInput, $toInput] = $this->normalizeDates($request);

        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'type' => 'nullable|in:receive,pay,refund',
        ]);

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : Carbon::now()->startOfYear();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : Carbon::now()->endOfDay();

        $query = Payment::whereBetween('payment_date', [$fromDate, $toDate]);

        if ($request->type) {
            $query->where('payment_type', $request->type);
        }

        $payments = $query->get();

        $byMethod = $payments->groupBy('payment_method')->map(function ($items, $method) {
            return [
                'method' => $method,
                'count' => $items->count(),
                'total' => round($items->sum('amount'), 2),
            ];
        })->values();

        $byType = $payments->groupBy('payment_type')->map(function ($items, $type) {
            return [
                'type' => $type,
                'count' => $items->count(),
                'total' => round($items->sum('amount'), 2),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->format('Y-m-d'),
                    'to' => $toDate->format('Y-m-d'),
                ],
                'summary' => [
                    'total_received' => round($payments->where('payment_type', 'receive')->sum('amount'), 2),
                    'total_paid' => round($payments->where('payment_type', 'pay')->sum('amount'), 2),
                    'total_refunded' => round($payments->where('payment_type', 'refund')->sum('amount'), 2),
                    'net_cash_flow' => round(
                        $payments->where('payment_type', 'receive')->sum('amount') -
                        $payments->where('payment_type', 'pay')->sum('amount'), 2
                    ),
                ],
                'by_method' => $byMethod,
                'by_type' => $byType,
                'payments' => $payments,
            ],
        ]);
    }
}
