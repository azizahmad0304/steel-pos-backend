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
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function sales(Request $request): StreamedResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'format' => 'required|in:csv,excel',
        ]);

        $query = Sale::with(['customer:id,name,phone', 'createdBy:id,name'])
            ->where('status', 'completed');

        if ($request->from_date) {
            $query->where('sale_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }
        if ($request->to_date) {
            $query->where('sale_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        $sales = $query->orderBy('sale_date', 'desc')->get();

        $headers = [
            'Invoice #', 'Date', 'Customer', 'Phone', 'Subtotal', 'Discount',
            'Tax', 'Total', 'Paid', 'Due', 'Payment Type', 'Status', 'Cashier',
        ];

        $filename = 'sales_report_' . date('Y-m-d') . '.' . ($request->format === 'excel' ? 'csv' : 'csv');
        $contentType = $request->format === 'excel' ? 'text/csv' : 'text/csv';

        return response()->stream(function () use ($sales, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($sales as $sale) {
                fputcsv($handle, [
                    $sale->invoice_number,
                    $sale->sale_date->format('Y-m-d H:i'),
                    $sale->customer->name ?? 'Walk-in',
                    $sale->customer->phone ?? '',
                    number_format($sale->subtotal, 2),
                    number_format($sale->discount, 2),
                    number_format($sale->tax_amount, 2),
                    number_format($sale->total, 2),
                    number_format($sale->paid_amount, 2),
                    number_format($sale->total - $sale->paid_amount, 2),
                    ucfirst($sale->payment_type),
                    ucfirst($sale->due_amount > 0 ? 'pending' : 'paid'),
                    $sale->user->name ?? '',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }

    public function purchases(Request $request): StreamedResponse
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'format' => 'required|in:csv,excel',
        ]);

        $query = Purchase::with(['supplier:id,name,phone,company', 'createdBy:id,name'])
            ->where('status', 'received');

        if ($request->from_date) {
            $query->where('purchase_date', '>=', Carbon::parse($request->from_date)->startOfDay());
        }
        if ($request->to_date) {
            $query->where('purchase_date', '<=', Carbon::parse($request->to_date)->endOfDay());
        }

        $purchases = $query->orderBy('purchase_date', 'desc')->get();

        $headers = [
            'Reference #', 'Date', 'Supplier', 'Company', 'Phone', 'Subtotal',
            'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Payment Type', 'Status',
        ];

        $filename = 'purchases_report_' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($purchases, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($purchases as $purchase) {
                fputcsv($handle, [
                    $purchase->reference_number,
                    $purchase->purchase_date->format('Y-m-d H:i'),
                    $purchase->supplier->name ?? '',
                    $purchase->supplier->company ?? '',
                    $purchase->supplier->phone ?? '',
                    number_format($purchase->subtotal, 2),
                    number_format($purchase->discount, 2),
                    number_format($purchase->tax_amount, 2),
                    number_format($purchase->total, 2),
                    number_format($purchase->paid_amount, 2),
                    number_format($purchase->total - $purchase->paid_amount, 2),
                    ucfirst($purchase->payment_type),
                    ucfirst($purchase->payment_status),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }

    public function customers(Request $request): StreamedResponse
    {
        $request->validate([
            'format' => 'required|in:csv,excel',
        ]);

        $customers = Customer::where('status', 'active')
            ->orderBy('name')
            ->get();

        $headers = [
            'ID', 'Name', 'Phone', 'Email', 'Address', 'City',
            'Opening Balance', 'Current Balance', 'Status', 'Created At',
        ];

        $filename = 'customers_report_' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($customers, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($customers as $customer) {
                fputcsv($handle, [
                    $customer->id,
                    $customer->name,
                    $customer->phone ?? '',
                    $customer->email ?? '',
                    $customer->address ?? '',
                    $customer->city ?? '',
                    number_format($customer->opening_balance, 2),
                    number_format($customer->current_balance, 2),
                    $customer->status === 'active' ? 'Active' : 'Inactive',
                    $customer->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }

    public function suppliers(Request $request): StreamedResponse
    {
        $request->validate([
            'format' => 'required|in:csv,excel',
        ]);

        $suppliers = Supplier::where('status', 'active')
            ->orderBy('name')
            ->get();

        $headers = [
            'ID', 'Name', 'Phone', 'Email', 'Company', 'Address', 'City',
            'Tax Number', 'Opening Balance', 'Current Balance', 'Status', 'Created At',
        ];

        $filename = 'suppliers_report_' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($suppliers, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($suppliers as $supplier) {
                fputcsv($handle, [
                    $supplier->id,
                    $supplier->name,
                    $supplier->phone ?? '',
                    $supplier->email ?? '',
                    $supplier->company ?? '',
                    $supplier->address ?? '',
                    $supplier->city ?? '',
                    $supplier->tax_number ?? '',
                    number_format($supplier->opening_balance, 2),
                    number_format($supplier->current_balance, 2),
                    $supplier->status === 'active' ? 'Active' : 'Inactive',
                    $supplier->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }

    public function inventory(Request $request): StreamedResponse
    {
        $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'format' => 'required|in:csv,excel',
        ]);

        $query = Product::where('status', 'active')
            ->with(['category:id,name', 'supplier:id,name']);

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->get();

        $headers = [
            'Code', 'Name', 'Barcode', 'Category', 'Supplier', 'Unit',
            'Cost Price', 'Sale Price', 'Stock', 'Min Stock', 'Stock Value',
            'Potential Revenue', 'Status',
        ];

        $filename = 'inventory_report_' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($products, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($products as $product) {
                $stockValue = $product->current_stock * $product->purchase_price;
                $status = $product->current_stock <= 0 ? 'Out of Stock' :
                    ($product->current_stock <= $product->minimum_stock ? 'Low Stock' : 'In Stock');

                fputcsv($handle, [
                    $product->product_code,
                    $product->name,
                    $product->barcode ?? '',
                    $product->category->name ?? '',
                    $product->supplier->name ?? '',
                    $product->unit,
                    number_format($product->purchase_price, 2),
                    number_format($product->selling_price, 2),
                    $product->current_stock,
                    $product->minimum_stock,
                    number_format($stockValue, 2),
                    number_format($product->current_stock * $product->selling_price, 2),
                    $status,
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }

    public function profit(Request $request): StreamedResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'format' => 'required|in:csv,excel',
        ]);

        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->endOfDay();

        $salesData = Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->select(
                DB::raw('DATE(sale_date) as date'),
                DB::raw('SUM(sales.total) as total_sales'),
                DB::raw('SUM(discount) as total_discount'),
                DB::raw('SUM(tax_amount) as total_tax'),
                DB::raw('SUM(paid_amount) as total_collected')
            )
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('date')
            ->get();

        $costData = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$fromDate, $toDate])
            ->select(
                DB::raw('DATE(sales.sale_date) as date'),
                DB::raw('SUM(sale_items.quantity * products.purchase_price) as total_cost')
            )
            ->groupBy(DB::raw('DATE(sales.sale_date)'))
            ->get()
            ->pluck('total_cost', 'date');

        $headers = [
            'Date', 'Sales', 'Discount', 'Tax', 'Cost', 'Profit', 'Margin %', 'Collected',
        ];

        $filename = 'profit_report_' . $fromDate->format('Y-m-d') . '_to_' . $toDate->format('Y-m-d') . '.csv';

        return response()->stream(function () use ($salesData, $costData, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($salesData as $row) {
                $cost = $costData->get($row->date, 0);
                $profit = $row->total_sales - $cost;
                $margin = $row->total_sales > 0 ? round(($profit / $row->total_sales) * 100, 2) : 0;

                fputcsv($handle, [
                    $row->date,
                    number_format($row->total_sales, 2),
                    number_format($row->total_discount, 2),
                    number_format($row->total_tax, 2),
                    number_format($cost, 2),
                    number_format($profit, 2),
                    $margin . '%',
                    number_format($row->total_collected, 2),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate',
            'Expires' => '0',
        ]);
    }
}
