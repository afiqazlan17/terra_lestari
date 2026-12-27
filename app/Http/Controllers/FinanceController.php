<?php

namespace App\Http\Controllers;

use App\Models\CapitalInjection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use App\Services\SalesLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    private function resolveRange(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }

    public function index(Request $request, SalesLedger $ledger): View
    {
        $project = $request->user()->currentProject();
        [$from, $to] = $this->resolveRange($request);

        $revenue = $ledger->total($project, $from, $to);

        $purchasesByCategory = Purchase::where('project_id', $project->id)
            ->whereNull('voided_at')
            ->whereBetween('purchase_date', [$from, $to])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $foodCost = (float) ($purchasesByCategory[Purchase::CATEGORY_BAHAN_MENTAH] ?? 0);
        $otherExpenses = (float) $purchasesByCategory->except(Purchase::CATEGORY_BAHAN_MENTAH)->sum();
        $totalExpenses = $foodCost + $otherExpenses;

        $grossProfit = $revenue - $foodCost;
        $netProfit = $revenue - $totalExpenses;
        $foodCostPercent = $revenue > 0 ? ($foodCost / $revenue) * 100 : 0;

        $totalCapitalInjected = CapitalInjection::where('project_id', $project->id)
            ->whereBetween('injected_at', [$from, $to])
            ->sum('amount');

        $allTimeCapitalInjected = CapitalInjection::where('project_id', $project->id)->sum('amount');

        $recentCapitalInjections = CapitalInjection::where('project_id', $project->id)
            ->with(['recordedBy', 'edits.editedBy'])
            ->latest('injected_at')
            ->limit(5)
            ->get();

        return view('finance.index', [
            'project' => $project,
            'from' => $from,
            'to' => $to,
            'revenue' => $revenue,
            'foodCost' => $foodCost,
            'foodCostPercent' => $foodCostPercent,
            'otherExpenses' => $otherExpenses,
            'totalExpenses' => $totalExpenses,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'purchasesByCategory' => $purchasesByCategory,
            'totalCapitalInjected' => $totalCapitalInjected,
            'allTimeCapitalInjected' => $allTimeCapitalInjected,
            'recentCapitalInjections' => $recentCapitalInjections,
        ]);
    }

    public function sales(Request $request): View
    {
        $project = $request->user()->currentProject();
        [$from, $to] = $this->resolveRange($request);

        $orders = Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$from, $to]);

        $totalSales = (clone $orders)->sum('total');
        $orderCount = (clone $orders)->count();
        $averageOrderValue = $orderCount > 0 ? $totalSales / $orderCount : 0;

        $salesByPaymentMethod = (clone $orders)
            ->selectRaw('payment_method, COUNT(*) as order_count, SUM(total) as total')
            ->groupBy('payment_method')
            ->get();

        $topProducts = OrderItem::whereHas('order', function ($query) use ($project, $from, $to) {
            $query->where('project_id', $project->id)
                ->where('status', Order::STATUS_COMPLETED)
                ->whereBetween('created_at', [$from, $to]);
        })
            ->selectRaw('product_name, SUM(qty) as qty_sold, SUM(subtotal) as revenue')
            ->groupBy('product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $dailyBreakdown = (clone $orders)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as order_count, SUM(total) as total')
            ->groupBy('day')
            ->orderByDesc('day')
            ->get();

        $recentOrders = (clone $orders)
            ->with('items')
            ->latest('created_at')
            ->limit(100)
            ->get();

        $voidedOrders = Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_VOIDED)
            ->whereBetween('created_at', [$from, $to])
            ->with(['items', 'voidedBy'])
            ->latest('voided_at')
            ->get();

        return view('finance.sales', [
            'project' => $project,
            'from' => $from,
            'to' => $to,
            'totalSales' => $totalSales,
            'orderCount' => $orderCount,
            'averageOrderValue' => $averageOrderValue,
            'salesByPaymentMethod' => $salesByPaymentMethod,
            'topProducts' => $topProducts,
            'dailyBreakdown' => $dailyBreakdown,
            'recentOrders' => $recentOrders,
            'voidedOrders' => $voidedOrders,
        ]);
    }

    private function buildCashbookEntries($project, Carbon $from, Carbon $to): array
    {
        $ledger = app(SalesLedger::class);

        $dailySales = $ledger->dailySales($project, $from, $to)
            ->filter(fn ($sale) => $sale->total() > 0)
            ->map(fn ($sale) => [
                'date' => $sale->business_date,
                'type' => 'masuk',
                'description' => sprintf('Jualan harian (tunai RM %s, QR RM %s)', number_format((float) $sale->cash_sales, 2), number_format((float) $sale->qr_sales, 2)),
                'amount' => $sale->total(),
            ]);

        $sales = $ledger->archivedOrders($project, $from, $to)
            ->map(fn ($order) => [
                'date' => $order->created_at,
                'type' => 'masuk',
                'description' => 'Jualan '.$order->order_number,
                'amount' => (float) $order->total,
            ]);

        $capital = CapitalInjection::where('project_id', $project->id)
            ->whereBetween('injected_at', [$from, $to])
            ->get()
            ->map(fn ($injection) => [
                'date' => $injection->injected_at,
                'type' => 'masuk',
                'description' => 'Modal awal ('.$injection->source_account.')',
                'amount' => (float) $injection->amount,
            ]);

        $expenses = Purchase::where('project_id', $project->id)
            ->whereNull('voided_at')
            ->whereBetween('purchase_date', [$from, $to])
            ->get()
            ->map(fn ($purchase) => [
                'date' => $purchase->purchase_date,
                'type' => 'keluar',
                'description' => $purchase->description.' ('.$purchase->categoryLabel().')',
                'amount' => (float) $purchase->amount,
            ]);

        $entries = $sales->toBase()->concat($dailySales)->concat($capital)->concat($expenses)
            ->sortByDesc('date')
            ->values();

        return [
            'entries' => $entries,
            'totalMasuk' => $sales->sum('amount') + $dailySales->sum('amount') + $capital->sum('amount'),
            'totalKeluar' => $expenses->sum('amount'),
        ];
    }

    public function cashbook(Request $request): View
    {
        $project = $request->user()->currentProject();
        [$from, $to] = $this->resolveRange($request);

        ['entries' => $entries, 'totalMasuk' => $totalMasuk, 'totalKeluar' => $totalKeluar] = $this->buildCashbookEntries($project, $from, $to);

        return view('finance.cashbook', [
            'project' => $project,
            'from' => $from,
            'to' => $to,
            'entries' => $entries,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'netCash' => $totalMasuk - $totalKeluar,
        ]);
    }

    public function exportCashbook(Request $request): StreamedResponse
    {
        $project = $request->user()->currentProject();
        [$from, $to] = $this->resolveRange($request);

        ['entries' => $entries] = $this->buildCashbookEntries($project, $from, $to);

        $filename = 'cashbook-'.$from->toDateString().'-hingga-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tarikh', 'Jenis', 'Keterangan', 'Jumlah (RM)']);

            foreach ($entries as $entry) {
                fputcsv($out, [
                    Carbon::parse($entry['date'])->format('d/m/Y'),
                    $entry['type'] === 'masuk' ? 'Masuk' : 'Keluar',
                    $entry['description'],
                    number_format($entry['amount'], 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportSales(Request $request): StreamedResponse
    {
        $project = $request->user()->currentProject();
        [$from, $to] = $this->resolveRange($request);

        $orders = Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$from, $to])
            ->with('items')
            ->orderBy('created_at')
            ->get();

        $filename = 'jualan-'.$from->toDateString().'-hingga-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Resit', 'Tarikh/Masa', 'Item', 'Kaedah Bayaran', 'Subtotal (RM)', 'Diskaun (RM)', 'Jumlah (RM)']);

            foreach ($orders as $order) {
                $itemsSummary = $order->items->map(fn ($item) => $item->product_name.' x'.$item->qty)->implode('; ');

                fputcsv($out, [
                    $order->order_number,
                    $order->created_at->format('d/m/Y H:i'),
                    $itemsSummary,
                    $order->paymentMethodLabel(),
                    number_format($order->subtotal, 2, '.', ''),
                    number_format($order->discount, 2, '.', ''),
                    number_format($order->total, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
