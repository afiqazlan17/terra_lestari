<?php

namespace App\Services;

use App\Models\DailySale;
use App\Models\Order;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of sales figures. Days since the switch to daily totals come
 * from daily_sales; older days come from archived POS orders. A date with
 * both uses the daily total only, so nothing is counted twice.
 */
class SalesLedger
{
    /** @return Collection<int, DailySale> */
    public function dailySales(Project $project, Carbon $from, Carbon $to): Collection
    {
        return DailySale::where('project_id', $project->id)
            ->where('status', '!=', DailySale::STATUS_HOLIDAY)
            ->whereDate('business_date', '>=', $from->toDateString())
            ->whereDate('business_date', '<=', $to->toDateString())
            ->orderBy('business_date')
            ->get();
    }

    /** @return Collection<int, Order> */
    public function archivedOrders(Project $project, Carbon $from, Carbon $to): Collection
    {
        $replaced = $this->dailySales($project, $from, $to)
            ->mapWithKeys(fn (DailySale $s) => [$s->business_date->toDateString() => true]);

        return Order::where('project_id', $project->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->whereDate('created_at', '>=', $from->toDateString())
            ->whereDate('created_at', '<=', $to->toDateString())
            ->get()
            ->reject(fn (Order $o) => $replaced->has($o->created_at->toDateString()))
            ->values();
    }

    /** @return Collection<string, array{cash: float, qr: float, card: float, total: float}> keyed by Y-m-d */
    public function byDay(Project $project, Carbon $from, Carbon $to): Collection
    {
        $orders = $this->archivedOrders($project, $from, $to)
            ->groupBy(fn (Order $o) => $o->created_at->toDateString())
            ->map(fn (Collection $day) => [
                'cash' => (float) $day->where('payment_method', Order::PAYMENT_METHOD_CASH)->sum('total'),
                'qr' => (float) $day->where('payment_method', Order::PAYMENT_METHOD_QR)->sum('total'),
                'card' => (float) $day->where('payment_method', Order::PAYMENT_METHOD_CARD)->sum('total'),
                'total' => (float) $day->sum('total'),
            ]);

        $daily = $this->dailySales($project, $from, $to)
            ->mapWithKeys(fn (DailySale $s) => [$s->business_date->toDateString() => [
                'cash' => (float) $s->cash_sales,
                'qr' => (float) $s->qr_sales,
                'card' => 0.0,
                'total' => $s->total(),
            ]]);

        return $orders->toBase()->merge($daily)->sortKeys();
    }

    public function total(Project $project, Carbon $from, Carbon $to): float
    {
        return (float) $this->byDay($project, $from, $to)->sum('total');
    }
}
