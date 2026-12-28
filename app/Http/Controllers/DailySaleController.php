<?php

namespace App\Http\Controllers;

use App\Models\DailySale;
use App\Models\Order;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\User;
use App\Services\DailySalesReportService;
use App\Services\SalesLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DailySaleController extends Controller
{
    private const STAFF_EDIT_DAYS = 7;

    public function home(Request $request): View
    {
        $project = $this->project($request);
        $today = $project->businessDate();

        return view('daily-sales.home', [
            'date' => $today,
            'sale' => $this->saleOn($project, $today)?->load(['updates.user', 'updatedBy']),
            'yesterday' => $this->saleOn($project, $today->copy()->subDay()),
            'missing' => $this->missingDates($project, $today->copy()->subDays(self::STAFF_EDIT_DAYS), $today->copy()->subDay()),
        ]);
    }

    public function edit(Request $request, string $date): View|RedirectResponse
    {
        $project = $this->project($request);
        $day = $this->parseDate($date);
        $sale = $this->saleOn($project, $day);

        if ($reason = $this->lockedReason($request->user(), $project, $day, $sale)) {
            return redirect()->route('dashboard')->with('error', $reason);
        }

        return view('daily-sales.edit', [
            'date' => $day,
            'isToday' => $day->isSameDay($project->businessDate()),
            'sale' => $sale?->isHoliday() ? null : $sale,
            'openingFloat' => (float) ($sale && ! $sale->isHoliday() ? $sale->opening_float : $project->opening_float),
        ]);
    }

    public function update(Request $request, string $date, DailySalesReportService $reports): RedirectResponse
    {
        $project = $this->project($request);
        $day = $this->parseDate($date);

        // Phone keypads and copy-paste put thousands separators in.
        $request->merge(collect($request->only(['opening_float', 'drawer_cash', 'cash_taken', 'qr_sales']))
            ->map(fn ($v) => is_string($v) ? str_replace([',', ' '], '', $v) : $v)->all());

        $validated = $request->validate([
            'opening_float' => ['required', 'numeric', 'min:0', 'max:99999'],
            'drawer_cash' => ['required', 'numeric', 'min:0', 'max:999999'],
            'cash_taken' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'qr_sales' => ['required', 'numeric', 'min:0', 'max:999999'],
        ], [
            'drawer_cash.required' => 'Isi duit dalam laci. Kalau tiada, isi 0.',
            'qr_sales.required' => 'Isi jumlah QR. Kalau tiada, isi 0.',
            'numeric' => 'Isi nombor sahaja, contoh 280.50.',
            'min' => 'Jumlah tak boleh kurang dari 0.',
            'max' => 'Jumlah terlalu besar. Semak semula.',
        ]);

        $taken = (float) ($validated['cash_taken'] ?? 0);
        $cashSales = round((float) $validated['drawer_cash'] + $taken - (float) $validated['opening_float'], 2);

        if ($cashSales < 0) {
            throw ValidationException::withMessages([
                'drawer_cash' => 'Duit dalam laci kurang dari duit mula. Semak kiraan, atau isi duit yang diambil dari laci.',
            ]);
        }

        $isToday = $day->isSameDay($project->businessDate());
        $close = ! $isToday || $request->boolean('close');

        $sale = DB::transaction(function () use ($request, $project, $day, $validated, $taken, $cashSales, $close) {
            $sale = $this->saleOn($project, $day, lock: true);

            if ($reason = $this->lockedReason($request->user(), $project, $day, $sale)) {
                return $reason;
            }

            $sale ??= new DailySale(['project_id' => $project->id, 'business_date' => $day->toDateString()]);
            $sale->fill([
                'status' => $close || $sale->isClosed() ? DailySale::STATUS_CLOSED : DailySale::STATUS_OPEN,
                'opening_float' => $validated['opening_float'],
                'drawer_cash' => $validated['drawer_cash'],
                'cash_taken' => $taken,
                'cash_sales' => $cashSales,
                'qr_sales' => $validated['qr_sales'],
                'updated_by' => $request->user()->id,
            ])->save();

            $this->log($sale, $request->user());

            return $sale;
        });

        if (is_string($sale)) {
            return redirect()->route('dashboard')->with('error', $sale);
        }

        if ($sale->isClosed()) {
            $reports->sendFor($sale);
        }

        if ($isToday && $request->boolean('close')) {
            return redirect()->route('daily-sales.slip', $day->toDateString())->with('success', 'Hari ini ditutup. Ini Laporan Z.');
        }

        $message = 'Disimpan. Jualan '.$day->translatedFormat('l, d M').': RM '.number_format($sale->total(), 2).'.';

        return redirect()->route('dashboard')->with('success', $message);
    }

    /**
     * The day's figures as a slip to show or send: an X report while the day
     * is still running, a Z report once it has been closed.
     */
    public function slip(Request $request, string $date): View|RedirectResponse
    {
        $project = $this->project($request);
        $day = $this->parseDate($date);
        $sale = $this->saleOn($project, $day)?->load('updatedBy');

        abort_unless($request->user()->canManageOperations() || $day->isSameDay($project->businessDate()), 403);

        if (! $sale || $sale->isHoliday()) {
            return redirect()->route('dashboard')->with('error', 'Belum ada duit masuk diisi untuk '.$day->translatedFormat('l, d M').'.');
        }

        $type = $sale->isClosed() ? 'Z' : 'X';
        $rm = fn ($amount) => 'RM '.number_format((float) $amount, 2);

        return view('daily-sales.slip', [
            'sale' => $sale,
            'type' => $type,
            'updateCount' => $sale->updates()->count(),
            'shareText' => implode("\n", [
                "*Laporan {$type}* ".config('shop.name'),
                $day->translatedFormat('l, d M Y').($sale->isClosed() ? ' (ditutup ' : ' (setakat ').$sale->updated_at->format('g:i A').')',
                '',
                'Tunai: '.$rm($sale->cash_sales),
                'QR: '.$rm($sale->qr_sales),
                '*Jumlah jualan: '.$rm($sale->total()).'*',
                '',
                'Duit dalam laci: '.$rm($sale->drawer_cash).' (duit mula '.$rm($sale->opening_float).')',
            ]),
        ]);
    }

    public function holiday(Request $request, string $date): RedirectResponse
    {
        $project = $this->project($request);
        $day = $this->parseDate($date);

        $result = DB::transaction(function () use ($request, $project, $day) {
            $sale = $this->saleOn($project, $day, lock: true);

            if ($reason = $this->lockedReason($request->user(), $project, $day, $sale)) {
                return $reason;
            }

            if ($sale && $sale->total() > 0) {
                return 'Hari ini dah ada jualan, jadi tak boleh ditanda cuti.';
            }

            $sale ??= new DailySale(['project_id' => $project->id, 'business_date' => $day->toDateString()]);
            $sale->fill([
                'status' => DailySale::STATUS_HOLIDAY,
                'opening_float' => 0, 'drawer_cash' => 0, 'cash_taken' => 0, 'cash_sales' => 0, 'qr_sales' => 0,
                'updated_by' => $request->user()->id,
            ])->save();

            $this->log($sale, $request->user());

            return null;
        });

        return redirect()->route('dashboard')->with(
            $result ? 'error' : 'success',
            $result ?? $day->translatedFormat('l, d M').' ditanda cuti.'
        );
    }

    public function report(Request $request, SalesLedger $ledger): View
    {
        $project = $this->project($request);
        $view = $request->query('view') === 'month' ? 'month' : 'week';
        $today = $project->businessDate();

        $anchor = $request->filled('date') ? $this->parseDate((string) $request->query('date')) : $today->copy();
        $from = $view === 'month' ? $anchor->copy()->startOfMonth() : $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $to = $view === 'month' ? $from->copy()->endOfMonth()->startOfDay() : $from->copy()->addDays(6);

        $totals = $ledger->byDay($project, $from, $to);
        $holidays = DailySale::where('project_id', $project->id)
            ->where('status', DailySale::STATUS_HOLIDAY)
            ->whereDate('business_date', '>=', $from->toDateString())
            ->whereDate('business_date', '<=', $to->toDateString())
            ->get()->map(fn (DailySale $s) => $s->business_date->toDateString())->flip();
        $missing = $this->missingDates($project, $from, $to->copy()->min($today->copy()->subDay()))
            ->map->toDateString()->flip();

        $slips = $ledger->dailySales($project, $from, $to)->map(fn (DailySale $s) => $s->business_date->toDateString())->flip();

        $days = collect();
        $last = $to->copy()->min($today);
        for ($d = $from->copy(); $d->lte($last); $d->addDay()) {
            $key = $d->toDateString();
            $days->push([
                'date' => $d->copy(),
                'total' => $totals[$key]['total'] ?? null,
                'hasSlip' => $slips->has($key),
                'state' => match (true) {
                    $totals->has($key) => $d->isSameDay($today) ? 'running' : 'filled',
                    $holidays->has($key) => 'holiday',
                    $d->gt($today) => 'future',
                    $d->isSameDay($today) => 'today',
                    $missing->has($key) => 'missing',
                    default => 'none',
                },
            ]);
        }

        $spent = Purchase::where('project_id', $project->id)
            ->whereNull('voided_at')
            ->whereDate('purchase_date', '>=', $from->toDateString())
            ->whereDate('purchase_date', '<=', $to->toDateString())
            ->get(['category', 'amount']);
        $goods = (float) $spent->where('category', Purchase::CATEGORY_BAHAN_MENTAH)->sum('amount');
        $sales = (float) $totals->sum('total');

        return view('daily-sales.report', [
            'view' => $view,
            'from' => $from,
            'to' => $to,
            'previous' => $view === 'month' ? $from->copy()->subMonthNoOverflow() : $from->copy()->subWeek(),
            'next' => $view === 'month' ? $from->copy()->addMonthNoOverflow() : $from->copy()->addWeek(),
            'hasNext' => $to->lt($today),
            'days' => $days,
            'sales' => $sales,
            'cash' => (float) $totals->sum('cash'),
            'qr' => (float) $totals->sum('qr'),
            'goods' => $goods,
            'expenses' => (float) $spent->sum('amount') - $goods,
            'hasArchive' => Order::where('project_id', $project->id)->exists(),
        ]);
    }

    /**
     * Past nights with no figure and not marked as a day off. Only counted
     * from the first night ever filled in, so history before the switch to
     * daily totals isn't reported as missing.
     *
     * @return Collection<int, Carbon>
     */
    private function missingDates(Project $project, Carbon $from, Carbon $to): Collection
    {
        $first = DailySale::where('project_id', $project->id)->min('business_date');

        if (! $first) {
            return collect();
        }

        $start = Carbon::parse($first)->startOfDay()->max($from);
        $known = DailySale::where('project_id', $project->id)
            ->whereDate('business_date', '>=', $start->toDateString())
            ->whereDate('business_date', '<=', $to->toDateString())
            ->get()->map(fn (DailySale $s) => $s->business_date->toDateString())->flip();

        $missing = collect();
        for ($d = $start->copy(); $d->lte($to); $d->addDay()) {
            if (! $known->has($d->toDateString())) {
                $missing->push($d->copy());
            }
        }

        return $missing;
    }

    private function lockedReason(User $user, Project $project, Carbon $day, ?DailySale $sale): ?string
    {
        $today = $project->businessDate();

        if ($day->gt($today)) {
            return 'Tarikh tu belum sampai.';
        }

        if ($user->canManageOperations()) {
            return null;
        }

        if ($sale?->isClosed()) {
            return 'Hari tu dah ditutup. Minta owner atau manager betulkan.';
        }

        return $day->lt($today->copy()->subDays(self::STAFF_EDIT_DAYS))
            ? 'Tarikh tu dah lama. Minta owner atau manager isikan.'
            : null;
    }

    private function log(DailySale $sale, User $user): void
    {
        $sale->updates()->create([
            'user_id' => $user->id,
            'status' => $sale->status,
            'cash_sales' => $sale->cash_sales,
            'qr_sales' => $sale->qr_sales,
        ]);
    }

    private function saleOn(Project $project, Carbon $day, bool $lock = false): ?DailySale
    {
        return DailySale::where('project_id', $project->id)
            ->whereDate('business_date', $day->toDateString())
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();
    }

    private function parseDate(string $date): Carbon
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date), 404);

        return Carbon::parse($date)->startOfDay();
    }

    private function project(Request $request): Project
    {
        return $request->user()->currentProject() ?? abort(404, 'Tiada projek/outlet dijumpai.');
    }
}
