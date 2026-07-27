<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function salesReport(array $params = []): array
    {
        $startDate = isset($params['start_date']) ? Carbon::parse($params['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = isset($params['end_date']) ? Carbon::parse($params['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $sales = Sale::whereBetween('sale_date', [$startDate, $endDate])
            ->with('customer:id,name')
            ->orderByDesc('sale_date')
            ->get();

        $summary = [
            'total_sales' => $sales->sum('total_amount'),
            'total_discount' => $sales->sum('discount_amount'),
            'total_tax' => $sales->sum('tax_amount'),
            'total_net' => $sales->sum('net_amount'),
            'total_paid' => $sales->sum('paid_amount'),
            'total_due' => $sales->sum('due_amount'),
            'total_transactions' => $sales->count(),
            'cash_sales' => $sales->where('payment_method', 'cash')->sum('net_amount'),
            'credit_sales' => $sales->where('payment_method', 'credit')->sum('net_amount'),
            'bank_transfer' => $sales->where('payment_method', 'bank_transfer')->sum('net_amount'),
        ];

        $dailySales = $sales->groupBy(function ($sale) {
            return Carbon::parse($sale->sale_date)->format('Y-m-d');
        })->map(fn ($group) => [
            'date' => $group->first()->sale_date->format('Y-m-d'),
            'total' => $group->sum('net_amount'),
            'count' => $group->count(),
        ])->values();

        $topProducts = SaleItem::whereHas('sale', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('sale_date', [$startDate, $endDate]);
        })
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_revenue'))
            ->with('product:id,name,code')
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        return [
            'summary' => $summary,
            'daily_sales' => $dailySales,
            'top_products' => $topProducts,
            'sales' => $sales,
            'period' => ['start' => $startDate->toDateString(), 'end' => $endDate->toDateString()],
        ];
    }

    public function purchaseReport(array $params = []): array
    {
        $startDate = isset($params['start_date']) ? Carbon::parse($params['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = isset($params['end_date']) ? Carbon::parse($params['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $purchases = Purchase::whereBetween('purchase_date', [$startDate, $endDate])
            ->with('supplier:id,name')
            ->orderByDesc('purchase_date')
            ->get();

        $summary = [
            'total_purchases' => $purchases->sum('total_amount'),
            'total_discount' => $purchases->sum('discount_amount'),
            'total_tax' => $purchases->sum('tax_amount'),
            'total_net' => $purchases->sum('net_amount'),
            'total_paid' => $purchases->sum('paid_amount'),
            'total_due' => $purchases->sum('due_amount'),
            'total_transactions' => $purchases->count(),
        ];

        $dailyPurchases = $purchases->groupBy(function ($purchase) {
            return Carbon::parse($purchase->purchase_date)->format('Y-m-d');
        })->map(fn ($group) => [
            'date' => $group->first()->purchase_date->format('Y-m-d'),
            'total' => $group->sum('net_amount'),
            'count' => $group->count(),
        ])->values();

        $topProducts = PurchaseItem::whereHas('purchase', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('purchase_date', [$startDate, $endDate]);
        })
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_cost'))
            ->with('product:id,name,code')
            ->groupBy('product_id')
            ->orderByDesc('total_cost')
            ->limit(10)
            ->get();

        return [
            'summary' => $summary,
            'daily_purchases' => $dailyPurchases,
            'top_products' => $topProducts,
            'purchases' => $purchases,
            'period' => ['start' => $startDate->toDateString(), 'end' => $endDate->toDateString()],
        ];
    }

    public function profitReport(array $params = []): array
    {
        $startDate = isset($params['start_date']) ? Carbon::parse($params['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = isset($params['end_date']) ? Carbon::parse($params['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $salesTotal = Sale::whereBetween('sale_date', [$startDate, $endDate])->sum('net_amount');
        $purchaseTotal = Purchase::whereBetween('purchase_date', [$startDate, $endDate])->sum('net_amount');

        $salesCost = SaleItem::whereHas('sale', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('sale_date', [$startDate, $endDate]);
        })
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->sum(DB::raw('sale_items.quantity * products.purchase_price'));

        $grossProfit = $salesTotal - $salesCost;

        $dailyProfit = Sale::whereBetween('sale_date', [$startDate, $endDate])
            ->select(
                DB::raw("DATE(sale_date) as date"),
                DB::raw('SUM(net_amount) as revenue'),
            )
            ->groupBy(DB::raw("DATE(sale_date)"))
            ->orderBy('date')
            ->get()
            ->map(function ($row) use ($startDate, $endDate) {
                $date = Carbon::parse($row->date);
                $dayCost = SaleItem::whereHas('sale', function ($q) use ($date) {
                    $q->whereDate('sale_date', $date);
                })
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->sum(DB::raw('sale_items.quantity * products.purchase_price'));

                return [
                    'date' => $date->format('Y-m-d'),
                    'revenue' => $row->revenue,
                    'cost' => $dayCost,
                    'profit' => $row->revenue - $dayCost,
                ];
            });

        $categoryProfit = SaleItem::whereHas('sale', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('sale_date', [$startDate, $endDate]);
        })
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                'categories.name as category_name',
                DB::raw('SUM(sale_items.subtotal) as revenue'),
                DB::raw('SUM(sale_items.quantity * products.purchase_price) as cost'),
            )
            ->groupBy('categories.id', 'categories.name')
            ->get()
            ->map(fn ($row) => array_merge($row->toArray(), ['profit' => $row->revenue - $row->cost]));

        return [
            'summary' => [
                'total_revenue' => $salesTotal,
                'total_cost' => $salesCost,
                'gross_profit' => $grossProfit,
                'gross_margin' => $salesTotal > 0 ? round(($grossProfit / $salesTotal) * 100, 2) : 0,
                'total_purchase_cost' => $purchaseTotal,
            ],
            'daily_profit' => $dailyProfit,
            'category_profit' => $categoryProfit,
            'period' => ['start' => $startDate->toDateString(), 'end' => $endDate->toDateString()],
        ];
    }

    public function inventoryReport(array $params = []): array
    {
        $products = Product::with('category:id,name')
            ->orderBy('name')
            ->get();

        $summary = [
            'total_products' => $products->count(),
            'total_stock_value' => $products->sum(fn ($p) => $p->current_stock * $p->purchase_price),
            'total_retail_value' => $products->sum(fn ($p) => $p->current_stock * $p->selling_price),
            'low_stock_count' => $products->filter(fn ($p) => $p->current_stock <= $p->minimum_stock)->count(),
            'out_of_stock_count' => $products->filter(fn ($p) => $p->current_stock <= 0)->count(),
        ];

        $categoryBreakdown = $products->groupBy(fn ($p) => $p->category->name ?? 'Uncategorized')
            ->map(fn ($group, $name) => [
                'category' => $name,
                'total_products' => $group->count(),
                'total_stock' => $group->sum('current_stock'),
                'stock_value' => $group->sum(fn ($p) => $p->current_stock * $p->purchase_price),
            ])
            ->values();

        $lowStockProducts = $products->filter(fn ($p) => $p->current_stock <= $p->minimum_stock)
            ->values();

        return [
            'summary' => $summary,
            'category_breakdown' => $categoryBreakdown,
            'low_stock_products' => $lowStockProducts,
            'products' => $products,
        ];
    }

    public function customerReport(array $params = []): array
    {
        $customers = Customer::withSum('sales as total_sales_amount', 'net_amount')
            ->withCount('sales')
            ->orderByDesc('total_sales_amount')
            ->get();

        $summary = [
            'total_customers' => $customers->count(),
            'total_receivable' => $customers->sum('balance'),
            'total_sales' => $customers->sum('total_sales_amount'),
            'top_customer' => $customers->first()?->name ?? 'N/A',
        ];

        $topCustomers = $customers->filter(fn ($c) => $c->total_sales_amount > 0)->take(10);

        $overdueCustomers = $customers->filter(fn ($c) => $c->balance > 0)->values();

        return [
            'summary' => $summary,
            'top_customers' => $topCustomers,
            'overdue_customers' => $overdueCustomers,
            'customers' => $customers,
        ];
    }

    public function supplierReport(array $params = []): array
    {
        $suppliers = Supplier::withSum('purchases as total_purchase_amount', 'net_amount')
            ->withCount('purchases')
            ->orderByDesc('total_purchase_amount')
            ->get();

        $summary = [
            'total_suppliers' => $suppliers->count(),
            'total_payable' => $suppliers->sum('balance'),
            'total_purchases' => $suppliers->sum('total_purchase_amount'),
            'top_supplier' => $suppliers->first()?->name ?? 'N/A',
        ];

        $topSuppliers = $suppliers->filter(fn ($s) => $s->total_purchase_amount > 0)->take(10);

        $overdueSuppliers = $suppliers->filter(fn ($s) => $s->balance > 0)->values();

        return [
            'summary' => $summary,
            'top_suppliers' => $topSuppliers,
            'overdue_suppliers' => $overdueSuppliers,
            'suppliers' => $suppliers,
        ];
    }
}
