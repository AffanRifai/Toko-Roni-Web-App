<?php
// app/Http/Controllers/TransactionController.php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\Category;
use App\Models\Member;
use App\Models\Receivable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'member'])->latest();

        // Filter tanggal
        if ($request->has('filter')) {
            switch ($request->filter) {
                case 'today':
                    $query->whereDate('created_at', today());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [
                        now()->startOfWeek(),
                        now()->endOfWeek()
                    ]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year);
                    break;
                case 'year':
                    $query->whereYear('created_at', now()->year);
                    break;
            }
        }

        // Filter status pembayaran
        if ($request->has('payment_status') && $request->payment_status !== 'all') {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter metode pembayaran
        if ($request->has('payment_method') && $request->payment_method !== 'all') {
            $query->where('payment_method', $request->payment_method);
        }

        // Filter member
        if ($request->has('member_id') && $request->member_id !== 'all') {
            $query->where('member_id', $request->member_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('member', function ($q) use ($search) {
                        $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode_member', 'like', "%{$search}%");
                    });
            });
        }

        // Filter tanggal custom
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ]);
        }

        $transactions = $query->paginate(20);

        // Data untuk filter dropdown
        $members = Member::where('is_active', true)->get();

        // Stats untuk dashboard - HITUNG SEMUA VARIABEL YANG DIPERLUKAN
        $totalTransactions = Transaction::count();
        $totalRevenue = Transaction::sum('total_amount');
        $todayTransactions = Transaction::whereDate('created_at', today())->count();
        $todayRevenue = Transaction::whereDate('created_at', today())->sum('total_amount');
        $averageTransaction = Transaction::avg('total_amount') ?? 0;
        $totalCredit = Transaction::where('payment_method', 'credit_card')
            ->where('payment_status', 'BELUM LUNAS')
            ->sum('total_amount');
        $totalItems = TransactionItem::count();

        // Stats array untuk kemudahan
        $stats = [
            'total_transactions' => $totalTransactions,
            'total_revenue' => $totalRevenue,
            'today_transactions' => $todayTransactions,
            'today_revenue' => $todayRevenue,
            'avg_transaction' => $averageTransaction,
            'total_credit' => $totalCredit,
            'total_items' => $totalItems,
        ];

        // KIRIM SEMUA VARIABEL KE VIEW
        return view('transactions.index', compact(
            'transactions',
            'stats',
            'members',
            'totalRevenue',
            'averageTransaction',
            'todayTransactions',
            'totalItems',
            'totalCredit',
            'todayRevenue',
            'totalTransactions'
        ));
    }

    // FUNGSI UNTUK MENAMPILKAN HALAMAN SEARCH
    public function search(Request $request)
    {
        $query = $request->get('q');

        $transactions = Transaction::with('items')
            ->where(function ($q) use ($query) {
                $q->where('invoice_number', 'like', "%{$query}%")
                    ->orWhere('customer_name', 'like', "%{$query}%")
                    ->orWhere('customer_phone', 'like', "%{$query}%");
            })
            ->whereDoesntHave('delivery') // Hanya transaksi yang belum punya pengiriman
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'invoice_number' => $transaction->invoice_number,
                    'customer_name' => $transaction->customer_name,
                    'customer_phone' => $transaction->customer_phone,
                    'customer_address' => $transaction->customer_address, // jika ada
                    'date' => $transaction->created_at->format('d/m/Y H:i'),
                    'total' => $transaction->total_amount,
                    'total_formatted' => number_format($transaction->total_amount, 0, ',', '.'),
                    'total_items' => $transaction->items->sum('qty'),
                ];
            });

        return response()->json($transactions);
    }

    public function create()
    {
        $products = Product::where('is_active', 1)
            ->where('stock', '>', 0)
            ->with('category')
            ->get();

        $categories = Category::with(['products' => function ($q) {
            $q->where('is_active', 1)->where('stock', '>', 0);
        }])->get();

        $members = Member::where('is_active', true)->get();
        $invoiceNumber = 'INV' . date('YmdHis') . rand(100, 999);

        return view('transactions.create', compact('products', 'categories', 'invoiceNumber', 'members'));
    }

    private function generateInvoiceNumber()
    {
        $prefix = 'INV';
        $date = date('Ymd');
        $last = Transaction::where('invoice_number', 'like', $prefix . $date . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->invoice_number, -4);
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $date . $nextNum;
    }

    /**
     * GENERATE NOMOR PIUTANG
     */
    private function generateReceivableNumber()
    {
        $prefix = 'PTG';
        $date = date('Ymd');

        // Cari nomor terakhir untuk hari ini
        $lastReceivable = Receivable::where('no_piutang', 'LIKE', $prefix . $date . '%')
            ->orderBy('no_piutang', 'desc')
            ->first();

        if ($lastReceivable) {
            // Ambil 4 digit terakhir
            $lastNumber = (int) substr($lastReceivable->no_piutang, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        $result = $prefix . $date . $newNumber;

        // Pastikan tidak kosong
        if (empty($result)) {
            $result = $prefix . $date . '0001';
        }

        Log::info('Generated receivable number: ' . $result);

        return $result;
    }

    private function validateMemberForCredit($memberId, $totalAmount)
    {
        if (!$memberId) {
            throw new \Exception('Member harus dipilih untuk transaksi kredit');
        }

        $member = Member::find($memberId);
        if (!$member) {
            throw new \Exception('Member tidak ditemukan');
        }

        if (!$member->is_active) {
            throw new \Exception('Member tidak aktif');
        }

        $sisaLimit = $member->limit_kredit - $member->total_piutang;
        if ($totalAmount > $sisaLimit) {
            throw new \Exception(
                'Melebihi limit kredit. Sisa limit: Rp ' .
                    number_format($sisaLimit, 0, ',', '.')
            );
        }

        return $member;
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            // Validasi dasar
            $validator = Validator::make($request->all(), [
                'customer_name' => 'required|string',
                'payment_method' => 'required|in:cash,debit_card,credit_card,e_wallet,transfer',
                'items' => 'required|json',
                'total_amount' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            // Decode items
            $items = json_decode($request->items, true);
            if (empty($items)) {
                throw new \Exception('Tidak ada item dalam transaksi');
            }

            // Generate invoice number
            $invoiceNumber = $this->generateInvoiceNumber();

            // Hitung kembalian untuk cash
            $change = 0;
            if ($request->payment_method === 'cash') {
                $change = $request->cash_received - $request->total_amount;
                if ($change < 0) {
                    throw new \Exception('Uang diterima kurang dari total pembayaran');
                }
            }

            // Simpan transaksi
            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone ?? null,
                'discount' => $request->discount ?? 0,
                'payment_method' => $request->payment_method,
                'cash_received' => $request->cash_received ?? 0,
                'total_amount' => $request->total_amount,
                'change' => $change,
                'user_id' => auth()->id(),
                'member_id' => $request->member_id ?? null,
                'payment_status' => ($request->payment_method === 'credit_card') ? 'BELUM LUNAS' : 'LUNAS',
                'due_date' => $request->due_date ?? null,
                'notes' => $request->notes ?? null,
            ]);

            // Validasi transaksi berhasil dibuat
            if (!$transaction || !$transaction->id) {
                throw new \Exception('Gagal menyimpan transaksi');
            }

            // Simpan item dan update stok
            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                if (!$product) {
                    throw new \Exception('Produk dengan ID ' . $item['product_id'] . ' tidak ditemukan');
                }

                if ($product->stock < $item['qty']) {
                    throw new \Exception('Stok ' . $product->name . ' tidak mencukupi. Tersedia: ' . $product->stock);
                }

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['qty'],
                ]);

                $product->decrement('stock', $item['qty']);
            }

            // Handle credit transaction - MEMBER
            if ($request->payment_method === 'credit_card') {
                if (!$request->member_id) {
                    throw new \Exception('Member harus dipilih untuk transaksi kredit');
                }

                $member = Member::find($request->member_id);
                if (!$member) {
                    throw new \Exception('Member tidak ditemukan');
                }

                // Validasi limit
                $sisaLimit = $member->limit_kredit - $member->total_piutang;
                if ($request->total_amount > $sisaLimit) {
                    throw new \Exception('Melebihi limit kredit. Sisa limit: Rp ' . number_format($sisaLimit, 0, ',', '.'));
                }

                // Validasi due date
                if (!$request->due_date) {
                    throw new \Exception('Tanggal jatuh tempo harus diisi');
                }

                // Generate nomor piutang
                $noPiutang = 'PTG' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                // Buat receivable
                Receivable::create([
                    'no_piutang' => $noPiutang,
                    'member_id' => $member->id,
                    'transaction_id' => $transaction->id,
                    'invoice_number' => $invoiceNumber,
                    'tanggal_transaksi' => date('Y-m-d'),
                    'total_piutang' => $request->total_amount,
                    'sisa_piutang' => $request->total_amount,
                    'jatuh_tempo' => $request->due_date,
                    'status' => 'BELUM LUNAS',
                    'keterangan' => 'Transaksi kredit - ' . $request->customer_name,
                ]);

                // Update total piutang member
                $member->increment('total_piutang', $request->total_amount);
            }

            DB::commit();

            // Log success
            Log::info('Transaction saved successfully:', [
                'id' => $transaction->id,
                'invoice' => $transaction->invoice_number,
                'redirect_to' => route('transactions.show', $transaction)
            ]);

            // Redirect ke halaman detail
            return redirect()->route('transactions.show', $transaction)
                ->with('success', 'Transaksi berhasil disimpan')
                ->with('invoice', $transaction->invoice_number);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Transaction Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * DETAIL TRANSAKSI
     */
    public function show($id)
    {
        try {
            $transaction = Transaction::with([
                'items.product',
                'user',
                'member',
                'receivable' => function ($query) {
                    $query->with('payments.kasir');
                }
            ])->findOrFail($id);

            Log::info('Showing transaction:', [
                'id' => $id,
                'invoice' => $transaction->invoice_number,
                'payment_method' => $transaction->payment_method,
                'payment_status' => $transaction->payment_status,
                'has_receivable' => $transaction->receivable ? 'yes' : 'no'
            ]);

            return view('transactions.show', compact('transaction'));
        } catch (\Exception $e) {
            Log::error('Transaction not found:', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('transactions.index')
                ->with('error', 'Transaksi tidak ditemukan');
        }
    }
    public function printReceipt($id)
    {
        $transaction = Transaction::with(['items.product', 'user', 'member'])->findOrFail($id);
        return view('transactions.print', compact('transaction'));
    }

    public function getProduct($id)
    {
        try {
            $product = Product::findOrFail($id);
            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'code' => $product->code,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false], 404);
        }
    }

    public function getMember($id)
    {
        try {
            $member = Member::findOrFail($id);
            $sisaLimit = $member->limit_kredit - $member->total_piutang;

            return response()->json([
                'success' => true,
                'member' => [
                    'id' => $member->id,
                    'kode' => $member->kode_member,
                    'nama' => $member->nama,
                    'limit' => $member->limit_kredit,
                    'piutang' => $member->total_piutang,
                    'sisa_limit' => $sisaLimit,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false], 404);
        }
    }
}
