<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Role-based dashboard routing
        switch ($user->role) {
            case 'owner':
                return $this->ownerDashboard();
            case 'kasir':
                return $this->kasirDashboard();
            case 'gudang':
                return $this->gudangDashboard();
            case 'logistik':
                return $this->logistikDashboard();
            default:
                return $this->ownerDashboard();
        }
    }

    // =====================
    // OWNER DASHBOARD
    // =====================
    public function ownerDashboard()
    {
        $totalUsers = User::count();
        $totalProducts = Product::count();
        $totalTransactions = Transaction::count();

        // TOTAL PENDAPATAN
        $totalRevenue = DB::table('transaction_items')
            ->select(DB::raw('SUM(qty * price) as total'))
            ->value('total') ?? 0;

        // RATA-RATA TRANSAKSI
        $avgTransaction = DB::table('transaction_items')
            ->select(DB::raw('AVG(qty * price) as avg'))
            ->value('avg') ?? 0;

        // TRANSAKSI HARI INI
        $todayTransactions = Transaction::whereDate('created_at', today())->count();

        // PRODUK TERLARIS
        $topProducts = DB::table('transaction_items')
            ->join('products', 'products.id', '=', 'transaction_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select(
                'products.id',
                'products.name',
                'products.code',
                'categories.name as category_name',
                DB::raw('SUM(transaction_items.qty) as total_sold'),
                DB::raw('SUM(transaction_items.qty * transaction_items.price) as revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.code', 'categories.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // TRANSAKSI TERAKHIR
        $recentTransactions = Transaction::with(['user', 'items.product'])
            ->select('id', 'invoice_number', 'customer_name', 'total_amount', 'created_at')
            ->latest()
            ->limit(5)
            ->get();

        $todayRevenue = Transaction::whereDate('created_at', today())
            ->sum('total_amount');

        // ========== DATA STOK DAN KADALUARSA ==========

        // Statistik stok
        $lowStockCount = Product::where(function($query) {
            $query->where('stock', '<', 10)
                ->orWhereRaw('stock < COALESCE(min_stock, 10)');
        })->count();

        $criticalStockCount = Product::where(function($query) {
            $query->where('stock', '<', 5)
                ->orWhereRaw('stock < COALESCE(min_stock, 5) * 0.3');
        })->count();

        $normalStockCount = Product::where(function($query) {
            $query->where('stock', '>=', 10)
                ->whereRaw('stock >= COALESCE(min_stock, 10)');
        })->count();

        // Statistik kadaluarsa
        $expiringSoonCount = Product::whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays(30))
            ->where('expiry_date', '>', now())
            ->count();

        $expiredCount = Product::whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->count();

        // Daftar produk stok rendah
        $lowStockProducts = Product::with('category')
            ->where(function($query) {
                $query->where('stock', '<', 10)
                    ->orWhereRaw('stock < COALESCE(min_stock, 10)');
            })
            ->orderBy('stock', 'asc')
            ->limit(10)
            ->get();

        // Daftar produk akan kadaluarsa
        $expiringProducts = Product::with('category')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays(30))
            ->orderBy('expiry_date', 'asc')
            ->limit(10)
            ->get();

        // Ringkasan stok
        $totalStock = Product::sum('stock');

        $totalStockValue = Product::select(DB::raw('SUM(stock * price) as total'))->value('total') ?? 0;

        $productCategories = Category::count();

        // Data chart - default 7 hari
        $chartRange = 7;
        $chartData = $this->getChartDataInternal($chartRange);

        return view('dashboard.owner', compact(
            'totalUsers',
            'totalProducts',
            'totalTransactions',
            'totalRevenue',
            'avgTransaction',
            'todayTransactions',
            'topProducts',
            'recentTransactions',
            'todayRevenue',
            // Data stok dan kadaluarsa
            'lowStockCount',
            'criticalStockCount',
            'normalStockCount',
            'expiringSoonCount',
            'expiredCount',
            'lowStockProducts',
            'expiringProducts',
            'totalStock',
            'totalStockValue',
            'productCategories',
            'chartData',
            'chartRange'
        ));
    }

    /**
     * Method internal untuk mendapatkan data chart
     */
    private function getChartDataInternal($days = 7)
    {
        $labels = [];
        $salesData = [];
        $stockOutData = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateString = $date->format('Y-m-d');

            // Label untuk chart
            if ($days <= 7) {
                $labels[] = $date->format('D'); // Sen, Sel, Rab
            } elseif ($days <= 30) {
                $labels[] = $date->format('d M'); // 01 Jan, 02 Jan
            } else {
                $labels[] = $date->format('d/m'); // 01/01, 02/01
            }

            // Data penjualan per hari (dalam Rupiah)
            $dailySales = Transaction::whereDate('created_at', $dateString)
                ->sum('total_amount');
            $salesData[] = $dailySales ?: 0;

            // Data stok keluar per hari (dalam unit)
            $dailyStockOut = TransactionItem::whereHas('transaction', function($query) use ($dateString) {
                    $query->whereDate('created_at', $dateString);
                })
                ->sum('qty');
            $stockOutData[] = $dailyStockOut ?: 0;
        }

        return [
            'labels' => $labels,
            'sales' => $salesData,
            'stock_out' => $stockOutData,
        ];
    }

    /**
     * API endpoint untuk mendapatkan data chart berdasarkan range
     */
    public function getChartData($range = 7)
    {
        $data = $this->getChartDataInternal($range);
        return response()->json($data);
    }

    // =====================
    // KASIR DASHBOARD
    // =====================
    public function kasirDashboard()
    {
        $user = auth()->user();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // STATISTIK HARI INI
        $todayTransactions = Transaction::where('cashier_id', $user->id)
            ->whereDate('created_at', $today)
            ->count();

        $todayRevenue = Transaction::where('cashier_id', $user->id)
            ->whereDate('created_at', $today)
            ->sum('total_amount');

        $todayItemsSold = TransactionItem::whereHas('transaction', function ($query) use ($user, $today) {
            $query->where('cashier_id', $user->id)
                ->whereDate('created_at', $today);
        })
            ->sum('qty');

        // RATA-RATA TRANSAKSI HARI INI
        $avgTransaction = $todayTransactions > 0 ? $todayRevenue / $todayTransactions : 0;

        // PERBANDINGAN DENGAN KEMARIN
        $yesterdayTransactions = Transaction::where('cashier_id', $user->id)
            ->whereDate('created_at', $yesterday)
            ->count();

        $yesterdayRevenue = Transaction::where('cashier_id', $user->id)
            ->whereDate('created_at', $yesterday)
            ->sum('total_amount');

        $transactionGrowth = $yesterdayTransactions > 0
            ? round((($todayTransactions - $yesterdayTransactions) / $yesterdayTransactions) * 100, 1)
            : ($todayTransactions > 0 ? 100 : 0);

        // PRODUK POPULER HARI INI
        $popularProducts = Product::select('products.*')
            ->selectSub(function ($query) use ($user, $today) {
                $query->from('transaction_items')
                    ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
                    ->whereColumn('transaction_items.product_id', 'products.id')
                    ->where('transactions.cashier_id', $user->id)
                    ->whereDate('transactions.created_at', $today)
                    ->select(DB::raw('COALESCE(SUM(transaction_items.qty), 0)'));
            }, 'sold_today')
            ->orderByDesc('sold_today')
            ->limit(6)
            ->get();

        // TRANSAKSI TERAKHIR
        $recentTransactions = Transaction::where('cashier_id', $user->id)
            ->with(['items.product'])
            ->select('id', 'invoice_number', 'customer_name', 'total_amount', 'created_at')
            ->latest()
            ->limit(5)
            ->get();

        $topProductToday = $popularProducts->isNotEmpty() ? $popularProducts->first()->name : '-';

        return view('dashboard.kasir', compact(
            'todayTransactions',
            'todayRevenue',
            'todayItemsSold',
            'avgTransaction',
            'transactionGrowth',
            'popularProducts',
            'recentTransactions',
            'topProductToday'
        ));
    }

    // =====================
    // GUDANG DASHBOARD
    // =====================
    public function gudangDashboard()
    {
        // STATISTIK PRODUK
        $totalProducts = Product::count();
        $totalCategories = Category::count();
        $activeProducts = Product::where('is_active', true)->count();

        // STOK RENDAH (stok < 10 atau stok < min_stock jika ada)
        $lowStockProducts = Product::where(function ($query) {
            $query->where('stock', '<', 10)
                ->orWhereRaw('stock < COALESCE(min_stock, 10)');
        })
            ->count();

        // NILAI INVENTORI
        $inventoryValue = Product::sum(DB::raw('stock * price'));

        // STATISTIK HARI INI
        $today = now()->toDateString();
        $todayItemsSold = TransactionItem::whereHas('transaction', function ($query) use ($today) {
            $query->whereDate('created_at', $today);
        })
            ->sum('qty');

        $todayRevenue = Transaction::whereDate('created_at', $today)
            ->sum('total_amount');

        // PRODUK STOK RENDAH DETAIL
        $lowStockItems = Product::where(function ($query) {
            $query->where('stock', '<', 10)
                ->orWhereRaw('stock < COALESCE(min_stock, 10)');
        })
            ->with('category')
            ->select('id', 'name', 'code', 'stock', 'min_stock', 'category_id')
            ->orderBy('stock')
            ->limit(5)
            ->get();

        // PRODUK PER KATEGORI
        $productCategories = Category::withCount(['products as products_count'])
            ->withCount(['products as low_stock_count' => function ($query) {
                $query->where(function ($q) {
                    $q->where('stock', '<', 10)
                        ->orWhereRaw('stock < COALESCE(min_stock, 10)');
                });
            }])
            ->orderBy('products_count', 'desc')
            ->limit(6)
            ->get();

        // UPDATE STOK TERBARU (simulasi dari history)
        $recentStockUpdates = collect([
            (object) [
                'type' => 'in',
                'product_name' => 'Produk A',
                'quantity' => 50,
                'new_stock' => 150,
                'created_at' => now()->subHours(2)
            ],
            (object) [
                'type' => 'out',
                'product_name' => 'Produk B',
                'quantity' => 20,
                'new_stock' => 30,
                'created_at' => now()->subHours(5)
            ],
            (object) [
                'type' => 'in',
                'product_name' => 'Produk C',
                'quantity' => 100,
                'new_stock' => 200,
                'created_at' => now()->subDays(1)
            ]
        ]);

        // PRODUK TERLARIS HARI INI
        $topSellingProduct = DB::table('transaction_items')
            ->join('products', 'products.id', '=', 'transaction_items.product_id')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereDate('transactions.created_at', $today)
            ->select(
                'products.name',
                DB::raw('SUM(transaction_items.qty) as total_sold')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->first();

        $topSellingProductName = $topSellingProduct ? $topSellingProduct->name : '-';

        return view('dashboard.gudang', compact(
            'totalProducts',
            'totalCategories',
            'activeProducts',
            'lowStockProducts',
            'inventoryValue',
            'todayItemsSold',
            'todayRevenue',
            'lowStockItems',
            'productCategories',
            'recentStockUpdates',
            'topSellingProductName'
        ));
    }

    // =====================
    // LOGISTIK DASHBOARD
    // =====================
    public function logistikDashboard()
    {
        // Jika belum ada tabel deliveries, return default view
        if (!\Schema::hasTable('deliveries')) {
            return view('dashboard.logistik', [
                'todayDeliveries' => 0,
                'completedDeliveries' => 0,
                'ongoingDeliveries' => 0,
                'delayedDeliveries' => 0,
                'totalItemsShipped' => 0,
                'totalWeight' => 0,
                'totalVolume' => 0,
                'onTimeRate' => 0,
                'activeDeliveries' => collect(),
                'fleetStatus' => collect(),
                'totalFleet' => 0,
                'activeRoutes' => 0,
                'totalDrivers' => 0
            ]);
        }

        // STATISTIK UMUM
        $today = now()->toDateString();

        $todayDeliveries = \App\Models\Delivery::whereDate('created_at', $today)->count();
        $completedDeliveries = \App\Models\Delivery::whereDate('created_at', $today)
            ->where('status', 'delivered')
            ->count();

        $ongoingDeliveries = \App\Models\Delivery::whereIn('status', ['processing', 'on_delivery'])
            ->whereDate('created_at', $today)
            ->count();

        $delayedDeliveries = \App\Models\Delivery::where('status', 'delayed')
            ->whereDate('created_at', $today)
            ->count();

        // TOTAL BARANG DIKIRIM
        $totalItemsShipped = \App\Models\Delivery::whereDate('created_at', $today)
            ->sum('total_items');

        $totalWeight = \App\Models\Delivery::whereDate('created_at', $today)
            ->sum('total_weight');

        $totalVolume = \App\Models\Delivery::whereDate('created_at', $today)
            ->sum('total_volume');

        // ON-TIME DELIVERY RATE
        $totalDeliveriesThisWeek = \App\Models\Delivery::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();

        $onTimeDeliveries = \App\Models\Delivery::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->where('status', 'delivered')
            ->whereRaw('delivered_at <= estimated_delivery_time')
            ->count();

        $onTimeRate = $totalDeliveriesThisWeek > 0
            ? round(($onTimeDeliveries / $totalDeliveriesThisWeek) * 100, 0)
            : 100;

        // PENGIRIMAN AKTIF
        $activeDeliveries = \App\Models\Delivery::with('driver', 'vehicle')
            ->whereIn('status', ['processing', 'on_delivery'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($delivery) {
                // Simulasi progress berdasarkan status
                $progress = [
                    'processing' => 30,
                    'on_delivery' => 70,
                    'delivered' => 100
                ];

                $delivery->progress = $progress[$delivery->status] ?? 0;
                $delivery->items_count = $delivery->total_items ?? 0;
                $delivery->driver_name = $delivery->driver->name ?? 'N/A';
                $delivery->vehicle_number = $delivery->vehicle->license_plate ?? 'N/A';
                $delivery->from_location = $delivery->origin ?? 'Gudang Utama';
                $delivery->to_location = $delivery->destination ?? 'Toko Cabang';
                $delivery->eta = $delivery->estimated_delivery_time
                    ? Carbon::parse($delivery->estimated_delivery_time)->format('H:i')
                    : '15:00';

                return $delivery;
            });

        // STATUS ARMADA
        if (\Schema::hasTable('vehicles')) {
            $fleetStatus = \App\Models\Vehicle::select('id', 'name', 'type', 'license_plate', 'status')
                ->orderBy('status')
                ->limit(5)
                ->get()
                ->map(function ($vehicle) {
                    // Status kendaraan
                    $statusMap = [
                        'available' => 'Available',
                        'on_delivery' => 'On Delivery',
                        'maintenance' => 'Maintenance'
                    ];

                    $vehicle->status = $statusMap[$vehicle->status] ?? 'Unknown';
                    return $vehicle;
                });
        } else {
            $fleetStatus = collect();
        }

        // DATA STATISTIK TAMBAHAN
        $totalFleet = \Schema::hasTable('vehicles') ? \App\Models\Vehicle::count() : 0;
        $activeRoutes = 0; // Default value
        $totalDrivers = \Schema::hasTable('drivers') ? \App\Models\Driver::count() : 0;

        return view('dashboard.logistik', compact(
            'todayDeliveries',
            'completedDeliveries',
            'ongoingDeliveries',
            'delayedDeliveries',
            'totalItemsShipped',
            'totalWeight',
            'totalVolume',
            'onTimeRate',
            'activeDeliveries',
            'fleetStatus',
            'totalFleet',
            'activeRoutes',
            'totalDrivers'
        ));
    }
}
