<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Models\Transaction;
use Carbon\Carbon;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with('user');

        // Filter tanggal
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // Filter bulan
        if ($request->filled('month')) {
            $date = Carbon::parse($request->month);
            $query->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year);
        }

        // Sorting
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'oldest'  => $query->oldest(),
            'highest' => $query->orderBy('total', 'desc'),
            'lowest'  => $query->orderBy('total', 'asc'),
            default   => $query->latest(),
        };

        // Clone query untuk statistik (WAJIB)
        $statQuery = clone $query;

        // Pagination
        $transactions = $query
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Statistik GLOBAL (BENAR)
        $totalCount = $statQuery->count();
        $total = $statQuery->sum('total');
        $maxTransaction = $statQuery->max('total');
        $minTransaction = $statQuery->min('total');
        $averageTransaction = $totalCount > 0 ? $total / $totalCount : 0;

        // Periode
        $period = null;
        if ($request->filled('date')) {
            $period = Carbon::parse($request->date)->translatedFormat('d F Y');
        } elseif ($request->filled('month')) {
            $period = Carbon::parse($request->month)->translatedFormat('F Y');
        } else {
            $period = 'Semua Periode';
        }

        return view('reports.sales', compact(
            'transactions',
            'total',
            'totalCount',
            'maxTransaction',
            'minTransaction',
            'averageTransaction',
            'period'
        ));
    }

    public function exportPdf(Request $request)
    {
        $query = Transaction::with('user');

        // Filter tanggal
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // Filter bulan
        if ($request->filled('month')) {
            $date = Carbon::parse($request->month);
            $query->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year);
        }

        // Sorting
        $sort = $request->input('sort', 'latest');
        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'highest':
                $query->orderBy('total', 'desc');
                break;
            case 'lowest':
                $query->orderBy('total', 'asc');
                break;
            default:
                $query->latest();
                break;
        }

        $transactions = $query->get();
        $total = $transactions->sum('total');
        $totalCount = $transactions->count();
        $maxTransaction = $transactions->max('total');
        $minTransaction = $transactions->min('total');
        $averageTransaction = $totalCount > 0 ? $total / $totalCount : 0;

        // Periode untuk PDF
        $period = null;
        if ($request->filled('date')) {
            $period = Carbon::parse($request->date)->translatedFormat('d F Y');
        } elseif ($request->filled('month')) {
            $period = Carbon::parse($request->month)->translatedFormat('F Y');
        } else {
            $period = 'Semua Periode';
        }

        $pdf = Pdf::loadView('reports.sales-pdf', [
            'transactions' => $transactions,
            'total' => $total,
            'totalCount' => $totalCount,
            'maxTransaction' => $maxTransaction,
            'minTransaction' => $minTransaction,
            'averageTransaction' => $averageTransaction,
            'period' => $period,
            'filterDate' => $request->date,
            'filterMonth' => $request->month,
            'filterSort' => $sort,
            'generatedAt' => Carbon::now()->translatedFormat('d F Y H:i:s')
        ])->setPaper('A4', 'landscape'); // Ubah ke landscape untuk PDF yang lebih baik

        return $pdf->download('laporan-penjualan-' . Carbon::now()->format('Y-m-d-H-i-s') . '.pdf');
    }

    // Method untuk mendapatkan data chart (jika diperlukan)
    public function getChartData(Request $request)
    {
        $query = Transaction::query();

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('month')) {
            $date = Carbon::parse($request->month);
            $query->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year);
        }

        // Data untuk chart (contoh: transaksi per jam dalam sehari)
        if ($request->filled('date')) {
            $data = $query->selectRaw('HOUR(created_at) as hour, SUM(total) as total')
                ->groupBy('hour')
                ->orderBy('hour')
                ->get()
                ->map(function ($item) {
                    return [
                        'hour' => $item->hour . ':00',
                        'total' => $item->total
                    ];
                });
        } else {
            // Data untuk chart (contoh: transaksi per hari dalam sebulan)
            $startDate = $request->filled('month')
                ? Carbon::parse($request->month)->startOfMonth()
                : Carbon::now()->startOfMonth();
            $endDate = $request->filled('month')
                ? Carbon::parse($request->month)->endOfMonth()
                : Carbon::now()->endOfMonth();

            $data = $query->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('DATE(created_at) as date, SUM(total) as total')
                ->groupBy('date')
                ->orderBy('date')
                ->get()
                ->map(function ($item) {
                    return [
                        'date' => Carbon::parse($item->date)->format('d M'),
                        'total' => $item->total
                    ];
                });
        }

        return response()->json([
            'data' => $data,
            'labels' => $data->pluck($request->filled('date') ? 'hour' : 'date'),
            'values' => $data->pluck('total')
        ]);
    }
}
