<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')->latest();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%")
                    ->orWhere('barcode', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Status filter
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        // Stock filter
        if ($request->filled('stock')) {
            if ($request->stock == 'low') {
                $query->whereRaw('stock <= min_stock AND stock > 0');
            } elseif ($request->stock == 'out') {
                $query->where('stock', '<=', 0);
            } elseif ($request->stock == 'normal') {
                $query->whereRaw('stock > min_stock');
            }
        }

        // Expiry filter
        if ($request->filled('expiry')) {
            $today = Carbon::today();
            if ($request->expiry == 'expiring') {
                $query->whereNotNull('expiry_date')
                    ->where('expiry_date', '<=', $today->copy()->addDays(30))
                    ->where('expiry_date', '>', $today);
            } elseif ($request->expiry == 'expired') {
                $query->whereNotNull('expiry_date')
                    ->where('expiry_date', '<', $today);
            }
        }

        // Get statistics for dashboard
        $stats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'low_stock' => Product::whereRaw('stock <= min_stock AND stock > 0')->count(),
            'out_of_stock' => Product::where('stock', '<=', 0)->count(),
            'total_value' => Product::sum(DB::raw('stock * price')),
            'total_profit' => Product::sum(DB::raw('stock * (price - cost_price)')),
        ];

        // EXPIRY STATISTICS
        $today = Carbon::today();

        // Produk yang akan kadaluarsa dalam 30 hari
        $expiringSoonCount = Product::whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $today->copy()->addDays(30))
            ->where('expiry_date', '>', $today)
            ->count();

        // Produk yang sudah kadaluarsa
        $expiredCount = Product::whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->count();

        // Daftar produk akan kadaluarsa (untuk ditampilkan di card)
        $expiringProducts = Product::with('category')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $today->copy()->addDays(30))
            ->where('expiry_date', '>', $today)
            ->orderBy('expiry_date', 'asc')
            ->limit(10)
            ->get()
            ->map(function ($product) {
                $product->days_left = Carbon::today()->diffInDays($product->expiry_date, false);
                return $product;
            });

        // Daftar produk kadaluarsa (untuk ditampilkan di card)
        $expiredProducts = Product::with('category')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->orderBy('expiry_date', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($product) {
                $product->days_expired = Carbon::parse($product->expiry_date)->diffInDays(Carbon::today(), false);
                return $product;
            });

        $perPage = $request->per_page ?? 20;
        $products = $query->paginate($perPage);
        $categories = Category::where('is_active', true)
        ->withCount('products')
        ->get();

        return view('products.index', compact(
            'products',
            'categories',
            'stats',
            'expiringSoonCount',
            'expiredCount',
            'expiringProducts',
            'expiredProducts'
        ));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->get();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:products',
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:1',
            'cost_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'unit' => 'required|string|max:20',
            'barcode' => 'nullable|string|max:100|unique:products',
            'weight' => 'nullable|numeric|min:0',
            'dimensions' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'is_active' => 'boolean',
        ]);

        // Set default min_stock if not provided
        if (empty($validated['min_stock'])) {
            $validated['min_stock'] = 10; // Default minimum stock
        }

        // Handle image upload
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        // Calculate profit
        $profit = $validated['price'] - $validated['cost_price'];
        $validated['profit_margin'] = $validated['cost_price'] > 0 ? ($profit / $validated['cost_price']) * 100 : 0;
        $validated['total_value'] = $validated['stock'] * $validated['price'];
        $validated['total_cost'] = $validated['stock'] * $validated['cost_price'];
        $validated['total_profit'] = $validated['stock'] * $profit;

        // Set created_by
        $validated['created_by'] = auth()->id();

        try {
            $product = Product::create($validated);

            return redirect()->route('products.index')
                ->with('success', 'Produk "' . $product->name . '" berhasil ditambahkan!')
                ->with('new_product_id', $product->id);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan produk: ' . $e->getMessage());
        }
    }

    public function quickView($id)
    {
        $product = Product::with('category')->findOrFail($id);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'price' => $product->price,
            'stock' => $product->stock,
            'unit' => $product->unit,
            'cost_price' => $product->cost_price,
            'description' => $product->description,
            'image_url' => $product->image ? Storage::url($product->image) : null,
            'category_name' => $product->category->name ?? null,
            'expiry_date' => $product->expiry_date ? $product->expiry_date->format('Y-m-d') : null,
            'expiry_status' => $product->expiry_date ? $this->getExpiryStatus($product->expiry_date) : null,
            'min_stock' => $product->min_stock,
            'barcode' => $product->barcode,
            'weight' => $product->weight,
            'dimensions' => $product->dimensions,
        ]);
    }

    private function getExpiryStatus($expiryDate)
    {
        $today = Carbon::today();
        $expiry = Carbon::parse($expiryDate);

        if ($expiry < $today) {
            return 'expired';
        } elseif ($expiry <= $today->copy()->addDays(7)) {
            return 'critical';
        } elseif ($expiry <= $today->copy()->addDays(30)) {
            return 'warning';
        } else {
            return 'good';
        }
    }

    public function show(Product $product)
    {
        $product->load('category', 'creator');

        // Get related products
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        // Get stock history
        $stockHistory = DB::table('stock_histories')
            ->where('product_id', $product->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('products.show', compact('product', 'relatedProducts', 'stockHistory'));
    }

    public function edit(Product $product)
    {
        $categories = Category::where('is_active', true)->get();
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:products,code,' . $product->id,
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:1',
            'cost_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'unit' => 'required|string|max:20',
            'barcode' => 'nullable|string|max:100|unique:products,barcode,' . $product->id,
            'weight' => 'nullable|numeric|min:0',
            'dimensions' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'is_active' => 'boolean',
        ]);

        // Handle image update
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        // Calculate updated profit metrics
        $profit = $validated['price'] - $validated['cost_price'];
        $validated['profit_margin'] = $validated['cost_price'] > 0 ? ($profit / $validated['cost_price']) * 100 : 0;
        $validated['total_value'] = $validated['stock'] * $validated['price'];
        $validated['total_cost'] = $validated['stock'] * $validated['cost_price'];
        $validated['total_profit'] = $validated['stock'] * $profit;

        // Record stock change if stock was modified
        if ($product->stock != $validated['stock']) {
            $changeType = $validated['stock'] > $product->stock ? 'add' : 'subtract';
            $quantity = abs($validated['stock'] - $product->stock);

            DB::table('stock_histories')->insert([
                'product_id' => $product->id,
                'type' => $changeType,
                'quantity' => $quantity,
                'previous_stock' => $product->stock,
                'new_stock' => $validated['stock'],
                'note' => 'Manual update via edit form',
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk "' . $product->name . '" berhasil diperbarui!')
            ->with('updated_product_id', $product->id);
    }

    public function destroy(Product $product)
    {
        try {
            // Delete image if exists
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $productName = $product->name;
            $product->delete();

            return redirect()->route('products.index')
                ->with('success', 'Produk "' . $productName . '" berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->route('products.index')
                ->with('error', 'Gagal menghapus produk: ' . $e->getMessage());
        }
    }

    public function updateStock(Request $request, Product $product)
    {
        $request->validate([
            'type' => 'required|in:add,subtract',
            'quantity' => 'required|integer|min:1',
            'note' => 'nullable|string|max:255'
        ]);

        try {
            DB::beginTransaction();

            $previousStock = $product->stock;

            if ($request->type == 'add') {
                $product->increment('stock', $request->quantity);
            } else {
                if ($product->stock < $request->quantity) {
                    throw new \Exception('Stok tidak mencukupi untuk pengurangan');
                }
                $product->decrement('stock', $request->quantity);
            }

            // Record stock history
            DB::table('stock_histories')->insert([
                'product_id' => $product->id,
                'type' => $request->type,
                'quantity' => $request->quantity,
                'previous_stock' => $previousStock,
                'new_stock' => $product->fresh()->stock,
                'note' => $request->note,
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            return back()->with('success', 'Stok berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui stok: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Product $product)
    {
        $product->update(['is_active' => !$product->is_active]);

        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', 'Produk berhasil ' . $status . '!');
    }

    public function export(Request $request)
    {
        // Export functionality will be implemented with Excel
        return response()->json(['message' => 'Export feature coming soon']);
    }

    public function quickEdit(Request $request, Product $product)
    {
        $request->validate([
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);

        $product->update($request->only(['price', 'stock']));

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui',
            'product' => $product->fresh()
        ]);
    }

    public function getProductData(Product $product)
    {
        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'category' => $product->category?->name,
                'price' => number_format($product->price, 0, ',', '.'),
                'cost_price' => number_format($product->cost_price, 0, ',', '.'),
                'stock' => $product->stock,
                'min_stock' => $product->min_stock,
                'unit' => $product->unit,
                'profit_margin' => round($product->profit_margin, 2),
                'total_value' => number_format($product->total_value, 0, ',', '.'),
                'image_url' => $product->image ? asset('storage/' . $product->image) : null,
                'description' => $product->description,
                'barcode' => $product->barcode,
                'weight' => $product->weight,
                'dimensions' => $product->dimensions,
                'expiry_date' => $product->expiry_date?->format('d/m/Y'),
                'expiry_status' => $product->expiry_date ? $this->getExpiryStatus($product->expiry_date) : null,
                'created_at' => $product->created_at->format('d/m/Y H:i'),
                'status' => $product->is_active ? 'Aktif' : 'Nonaktif',
            ]
        ]);
    }

    // Additional method untuk mendapatkan produk kadaluarsa via API
    public function getExpiredProducts()
    {
        $today = Carbon::today();

        $expired = Product::with('category')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->orderBy('expiry_date', 'desc')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code,
                    'stock' => $product->stock,
                    'unit' => $product->unit,
                    'expiry_date' => $product->expiry_date->format('d/m/Y'),
                    'days_expired' => Carbon::parse($product->expiry_date)->diffInDays($today, false),
                    'category' => $product->category?->name,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $expired
        ]);
    }

    // Additional method untuk mendapatkan produk akan kadaluarsa via API
    public function getExpiringProducts()
    {
        $today = Carbon::today();

        $expiring = Product::with('category')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $today->copy()->addDays(30))
            ->where('expiry_date', '>', $today)
            ->orderBy('expiry_date', 'asc')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code,
                    'stock' => $product->stock,
                    'unit' => $product->unit,
                    'expiry_date' => $product->expiry_date->format('d/m/Y'),
                    'days_left' => Carbon::today()->diffInDays($product->expiry_date, false),
                    'category' => $product->category?->name,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $expiring
        ]);
    }
}
