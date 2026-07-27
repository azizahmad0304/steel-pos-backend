<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\PurchaseItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category:id,name', 'supplier:id,name']);

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('category_id') && $request->category_id !== null) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('supplier_id') && $request->supplier_id !== null) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status', 'active'));
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('current_stock', '<=', 'minimum_stock');
        }

        if ($request->boolean('out_of_stock')) {
            $query->where('current_stock', '<=', 0);
        }

        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $allowedSorts = ['name', 'product_code', 'selling_price', 'purchase_price', 'current_stock', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'product_code' => 'nullable|string|max:50|unique:products,product_code',
            'barcode' => 'nullable|string|max:50|unique:products,barcode',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'description' => 'nullable|string|max:1000',
            'unit' => 'required|string|max:20',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0|gte:purchase_price',
            'minimum_stock' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $existing = Product::where('name', $request->name)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'name' => ['A product with this name already exists.'],
            ]);
        }

        if ($request->barcode) {
            $existingBarcode = Product::where('barcode', $request->barcode)->first();
            if ($existingBarcode) {
                throw ValidationException::withMessages([
                    'barcode' => ['A product with this barcode already exists.'],
                ]);
            }
        }

        $product = DB::transaction(function () use ($request) {
            $code = $request->product_code;
            if (!$code) {
                $lastProduct = Product::orderBy('id', 'desc')->first();
                $nextNum = $lastProduct ? intval(substr($lastProduct->product_code, 3)) + 1 : 1;
                $code = 'PRD' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
            }

            $barcode = $request->barcode;
            if (!$barcode) {
                $barcode = $this->generateBarcode();
            }

            return Product::create([
                'name' => $request->name,
                'product_code' => $code,
                'barcode' => $barcode,
                'category_id' => $request->category_id,
                'supplier_id' => $request->supplier_id,
                'description' => $request->description,
                'unit' => $request->unit,
                'purchase_price' => $request->purchase_price,
                'selling_price' => $request->selling_price,
                'minimum_stock' => $request->minimum_stock,
                'current_stock' => $request->current_stock,
                'status' => $request->input('status', 'active'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data' => ['product' => $product->load(['category:id,name', 'supplier:id,name'])],
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category:id,name', 'supplier:id,name']);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'product_code' => 'sometimes|string|max:50|unique:products,product_code,' . $product->id,
            'barcode' => 'sometimes|nullable|string|max:50|unique:products,barcode,' . $product->id,
            'category_id' => 'sometimes|required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'description' => 'nullable|string|max:1000',
            'unit' => 'sometimes|string|max:20',
            'purchase_price' => 'sometimes|numeric|min:0',
            'selling_price' => 'sometimes|numeric|min:0',
            'minimum_stock' => 'sometimes|numeric|min:0',
            'current_stock' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($request->has('name')) {
            $existing = Product::where('name', $request->name)->where('id', '!=', $product->id)->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'name' => ['A product with this name already exists.'],
                ]);
            }
        }

        if ($request->has('barcode') && $request->barcode !== null) {
            $existingBarcode = Product::where('barcode', $request->barcode)->where('id', '!=', $product->id)->first();
            if ($existingBarcode) {
                throw ValidationException::withMessages([
                    'barcode' => ['A product with this barcode already exists.'],
                ]);
            }
        }

        DB::transaction(function () use ($product, $request) {
            $product->update($request->only([
                'name', 'product_code', 'barcode', 'category_id', 'supplier_id',
                'description', 'unit', 'purchase_price', 'selling_price',
                'minimum_stock', 'current_stock', 'status',
            ]));
        });

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'data' => ['product' => $product->fresh()->load(['category:id,name', 'supplier:id,name'])],
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        DB::transaction(function () use ($product) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            SaleItem::where('product_id', $product->id)->delete();
            PurchaseItem::where('product_id', $product->id)->delete();
            $product->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function lowStock(Request $request): JsonResponse
    {
        $query = Product::where('status', 'active')
            ->whereColumn('current_stock', '<=', 'minimum_stock');

        if ($request->has('category_id') && $request->category_id !== null) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->with(['category:id,name', 'supplier:id,name'])
            ->orderBy('current_stock', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => ['products' => $products],
        ]);
    }

    public function stockReport(Request $request): JsonResponse
    {
        $query = Product::where('status', 'active');

        if ($request->has('category_id') && $request->category_id !== null) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->with(['category:id,name', 'supplier:id,name'])
            ->orderBy('name')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'product_code' => $product->product_code,
                    'barcode' => $product->barcode,
                    'category' => $product->category->name ?? null,
                    'supplier' => $product->supplier->name ?? null,
                    'unit' => $product->unit,
                    'purchase_price' => (float) $product->purchase_price,
                    'selling_price' => (float) $product->selling_price,
                    'current_stock' => (int) $product->current_stock,
                    'minimum_stock' => (int) $product->minimum_stock,
                    'stock_value' => round($product->current_stock * $product->purchase_price, 2),
                    'status' => $product->current_stock <= 0 ? 'out_of_stock' : ($product->current_stock <= $product->minimum_stock ? 'low_stock' : 'in_stock'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $products,
                'summary' => [
                    'total_products' => $products->count(),
                    'in_stock' => $products->where('status', 'in_stock')->count(),
                    'low_stock' => $products->where('status', 'low_stock')->count(),
                    'out_of_stock' => $products->where('status', 'out_of_stock')->count(),
                    'total_stock_value' => $products->sum('stock_value'),
                ],
            ],
        ]);
    }

    private function generateBarcode(): string
    {
        do {
            $barcode = str_pad(mt_rand(1, 9999999999999), 13, '0', STR_PAD_LEFT);
            $exists = Product::where('barcode', $barcode)->exists();
        } while ($exists);

        return $barcode;
    }
}
