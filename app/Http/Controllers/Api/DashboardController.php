<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        $weekStart = Carbon::now()->startOfWeek();
        $monthStart = Carbon::now()->startOfMonth();

        $todaySales = Sale::whereDate('sale_date', $today)
            ->where('status', 'completed')
            ->sum('total');

        $yesterdaySales = Sale::whereDate('sale_date', $yesterday)
            ->where('status', 'completed')
            ->sum('total');

        $weeklySales = Sale::whereBetween('sale_date', [$weekStart, $today])
            ->where('status', 'completed')
            ->sum('total');

        $monthlySales = Sale::whereBetween('sale_date', [$monthStart, $today])
            ->where('status', 'completed')
            ->sum('total');

        $totalSales = Sale::where('status', 'completed')->sum('total');

        $totalCost = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->sum(DB::raw('sale_items.quantity * products.purchase_price'));

        $totalProfit = $totalSales - $totalCost;

        $totalStockValue = Product::where('status', 'active')
            ->sum(DB::raw('current_stock * purchase_price'));

        $currentStockQuantity = Product::where('status', 'active')
            ->sum('current_stock');

        $totalStockKg = Product::where('status', 'active')
            ->sum('current_stock');

        $lowStockProducts = Product::where('status', 'active')
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderBy('current_stock', 'asc')
            ->limit(10)
            ->get(['id', 'name', 'product_code', 'current_stock', 'minimum_stock', 'unit']);

        $creditDueAmount = Sale::where('due_amount', '>', 0)
            ->where('status', 'completed')
            ->sum(DB::raw('total - paid_amount'));

        $supplierPaymentDue = Purchase::where('payment_status', '!=', 'paid')
            ->sum(DB::raw('total - paid_amount'));

        $customerCount = Customer::where('status', 'active')->count();
        $supplierCount = Supplier::where('status', 'active')->count();

        $topSellingProducts = SaleItem::select(
                'product_id',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total_price) as total_revenue')
            )
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->groupBy('product_id')
            ->orderByDesc('total_quantity')
            ->limit(50)
            ->with('product:id,name,product_code,unit,selling_price')
            ->get();

        $recentSales = Sale::with('customer:id,name,phone')
            ->where('status', 'completed')
            ->latest('sale_date')
            ->limit(10)
            ->get(['id', 'invoice_number', 'customer_id', 'total', 'paid_amount', 'payment_type', 'sale_date']);

        $recentPurchases = Purchase::with('supplier:id,name,phone')
            ->latest('purchase_date')
            ->limit(10)
            ->get(['id', 'purchase_number', 'supplier_id', 'total', 'paid_amount', 'purchase_date']);

        $salesGraph = Sale::where('status', 'completed')
            ->where('sale_date', '>=', Carbon::now()->subDays(30))
            ->select(
                DB::raw('DATE(sale_date) as date'),
                DB::raw('SUM(total) as total'),
                DB::raw('SUM(total - paid_amount) as credit')
            )
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('date')
            ->get();

        $profitGraph = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->where('sales.sale_date', '>=', Carbon::now()->subDays(30))
            ->select(
                DB::raw('DATE(sales.sale_date) as date'),
                DB::raw('SUM(sale_items.total_price) as profit')
            )
            ->groupBy(DB::raw('DATE(sales.sale_date)'))
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'todaySales' => (float) $todaySales,
                'yesterdaySales' => (float) $yesterdaySales,
                'weeklySales' => (float) $weeklySales,
                'monthlySales' => (float) $monthlySales,
                'totalSales' => (float) $totalSales,
                'totalProfit' => (float) $totalProfit,
                'totalStockValue' => (float) $totalStockValue,
                'currentStockQuantity' => (float) $currentStockQuantity,
                'totalStockKg' => (float) $totalStockKg,
                'lowStockProducts' => $lowStockProducts,
                'creditDueAmount' => (float) $creditDueAmount,
                'supplierPaymentDue' => (float) $supplierPaymentDue,
                'customerCount' => $customerCount,
                'supplierCount' => $supplierCount,
                'topSellingProducts' => $topSellingProducts,
                'recentSales' => $recentSales,
                'recentPurchases' => $recentPurchases,
                'salesGraph' => $salesGraph,
                'profitGraph' => $profitGraph,
            ],
        ]);
    }
}
