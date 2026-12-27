<?php

namespace App\Http\Controllers;

use App\Models\DailySession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Services\NbkBakiService;
use App\Services\SalesSummaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DailySessionController extends Controller
{
    public function edit(Request $request, DailySession $dailySession): View
    {
        $this->authorizeTutupHariEdit($request, $dailySession);

        return view('daily-sessions.edit', ['session' => $dailySession]);
    }

    /**
     * Correct the figures on an already-closed day (e.g. a typo in the
     * counted QR). Every change is appended to the session's notes so the
     * original figure and who changed it stay on record.
     */
    public function update(Request $request, DailySession $dailySession): RedirectResponse
    {
        $this->authorizeTutupHariEdit($request, $dailySession);

        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'closing_qr' => ['required', 'numeric', 'min:0'],
        ]);

        $labels = [
            'opening_cash' => 'Tunai Pembukaan',
            'closing_cash' => 'Tunai Sebenar',
            'closing_qr' => 'QR Sebenar',
        ];

        $changes = collect($labels)
            ->filter(fn ($label, $field) => round((float) $dailySession->$field, 2) !== round((float) $validated[$field], 2))
            ->map(fn ($label, $field) => sprintf('%s RM %s → RM %s', $label, number_format((float) $dailySession->$field, 2), number_format((float) $validated[$field], 2)));

        if ($changes->isEmpty()) {
            return redirect()->route('daily-session.reports.index')->with('success', 'Tiada perubahan.');
        }

        $log = '[Diedit oleh '.$request->user()->name.' pada '.now()->translatedFormat('d F Y, H:i').': '.$changes->implode(', ').']';

        $dailySession->update($validated + [
            'notes' => trim(($dailySession->notes ? $dailySession->notes.' ' : '').$log),
        ]);

        return redirect()->route('daily-session.reports.index')
            ->with('success', 'Tutup Hari '.$dailySession->opened_at->translatedFormat('d F Y').' dikemaskini: '.$changes->implode(', '));
    }

    private function authorizeTutupHariEdit(Request $request, DailySession $dailySession): void
    {
        abort_unless($dailySession->project_id === $request->user()->currentProject()?->id, 403);
        abort_unless($request->user()->isSuperuser(), 403, 'Hanya Afiq/Amirul boleh edit Tutup Hari.');
        abort_unless($dailySession->status === 'closed', 422, 'Hanya hari yang dah ditutup boleh diedit.');
    }

    public function report(Request $request, DailySession $dailySession, SalesSummaryService $summaryService, NbkBakiService $bakiService): View
    {
        abort_unless($dailySession->project_id === $request->user()->currentProject()?->id, 403);

        $date = $dailySession->opened_at->copy()->startOfDay();
        $summary = $summaryService->summaryFor($dailySession->project, $date, $date);
        $cashTally = $summaryService->cashTallyFor($dailySession->project, $date, $summary['cashSales']);
        $qrTally = $summaryService->qrTallyFor($dailySession->project, $date, $summary['qrSales']);

        return view('daily-sessions.report', [
            'session' => $dailySession,
            'date' => $date,
            'summary' => $summary,
            'cashTally' => $cashTally,
            'qrTally' => $qrTally,
            'bakiNbk' => $bakiService->compute($dailySession->project, $date),
            'weekTrend' => $this->weekTrendEnding($dailySession->project, $date),
            'categoryBreakdown' => $this->categoryBreakdownFor($dailySession->project, $date),
        ]);
    }

    /**
     * Sales for the 7 days ending on $date (not "today") - a report is a
     * fixed historical record, so reopening one from last week must still
     * show the 7 days leading up to that day, not shift with whenever it
     * happens to be viewed.
     */
    private function weekTrendEnding(Project $project, Carbon $date)
    {
        $salesByDay = Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->whereDate('created_at', '>=', $date->copy()->subDays(6)->toDateString())
            ->whereDate('created_at', '<=', $date->toDateString())
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(6, 0))->map(function ($daysAgo) use ($date, $salesByDay) {
            $day = $date->copy()->subDays($daysAgo);

            return [
                'day' => $day->translatedFormat('l'),
                'total' => (float) ($salesByDay[$day->toDateString()] ?? 0),
            ];
        });
    }

    /** Sales that single day, grouped by product category. */
    private function categoryBreakdownFor(Project $project, Carbon $date)
    {
        $orderIds = Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->whereDate('created_at', $date->toDateString())
            ->pluck('id');

        return OrderItem::whereIn('order_id', $orderIds)
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->selectRaw("COALESCE(categories.name, 'Lain-lain') as category, SUM(order_items.subtotal) as total")
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
    }

    public function reportsIndex(Request $request): View
    {
        $project = $request->user()->currentProject();

        abort_if(! $project, 404, 'Tiada projek/outlet dijumpai.');

        $sessions = DailySession::where('project_id', $project->id)
            ->where('status', 'closed')
            ->with(['openedBy', 'closedBy'])
            ->latest('opened_at')
            ->paginate(30);

        return view('daily-sessions.reports-index', [
            'sessions' => $sessions,
        ]);
    }
}
