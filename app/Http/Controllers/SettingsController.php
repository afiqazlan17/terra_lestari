<?php

namespace App\Http\Controllers;

use App\Models\CapitalInjection;
use App\Models\DailySale;
use App\Models\DailySession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $counts = [];

        if ($request->user()->isSuperuser()) {
            $project = $request->user()->currentProject();

            $counts = [
                'daily_sales' => DailySale::where('project_id', $project->id)->count(),
                'orders' => Order::where('project_id', $project->id)->count(),
                'belian' => Purchase::where('project_id', $project->id)->where('category', Purchase::CATEGORY_BAHAN_MENTAH)->count(),
                'perbelanjaan' => Purchase::where('project_id', $project->id)->where('category', '!=', Purchase::CATEGORY_BAHAN_MENTAH)->count(),
                'capital_injections' => CapitalInjection::where('project_id', $project->id)->count(),
                'daily_sessions' => DailySession::where('project_id', $project->id)->count(),
            ];
        }

        return view('settings.index', [
            'user' => $request->user(),
            'counts' => $counts,
            'project' => $request->user()->currentProject(),
            'passkeys' => $request->user()->passkeys()->latest()->get(),
        ]);
    }

    public function updateLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['ms', 'en'])],
        ]);

        $request->user()->update(['locale' => $validated['locale']]);

        return back()->with('success', 'Bahasa dikemaskini.');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasFullAccess(), 403);

        $validated = $request->validate([
            'pin' => ['required', 'digits:6', 'confirmed'],
        ]);

        $request->user()->update(['pin' => $validated['pin']]);

        return back()->with('success', 'PIN dikemaskini. Boleh guna untuk log masuk pantas lain kali.');
    }

    public function updateShop(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasFullAccess(), 403);

        $validated = $request->validate([
            'opening_float' => ['required', 'numeric', 'min:0', 'max:99999'],
            'day_starts_at' => ['required', 'integer', 'between:0,23'],
        ]);

        $request->user()->currentProject()->update($validated);

        return back()->with('success', 'Tetapan kedai dikemas kini.');
    }

    public function resetData(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperuser(), 403);

        $validated = $request->validate([
            'confirm' => ['required', 'in:RESET'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['in:daily_sales,orders,belian,perbelanjaan,capital_injections,daily_sessions'],
        ]);

        $project = $request->user()->currentProject();
        $selected = $validated['categories'];
        $labels = [];

        DB::transaction(function () use ($project, $selected, &$labels) {
            if (in_array('daily_sales', $selected, true)) {
                DailySale::where('project_id', $project->id)->delete();
                $labels[] = 'Duit masuk harian';
            }

            if (in_array('orders', $selected, true)) {
                OrderItem::whereIn('order_id', Order::where('project_id', $project->id)->pluck('id'))->delete();
                Order::where('project_id', $project->id)->delete();
                $labels[] = 'Arkib order POS';
            }

            if (in_array('belian', $selected, true)) {
                Purchase::where('project_id', $project->id)->where('category', Purchase::CATEGORY_BAHAN_MENTAH)->delete();
                $labels[] = 'Belian';
            }

            if (in_array('perbelanjaan', $selected, true)) {
                Purchase::where('project_id', $project->id)->where('category', '!=', Purchase::CATEGORY_BAHAN_MENTAH)->delete();
                $labels[] = 'Perbelanjaan';
            }

            if (in_array('capital_injections', $selected, true)) {
                CapitalInjection::where('project_id', $project->id)->delete();
                $labels[] = 'Modal Awal';
            }

            if (in_array('daily_sessions', $selected, true)) {
                DailySession::where('project_id', $project->id)->delete();
                $labels[] = 'Arkib Tutup Hari';
            }
        });

        return back()->with('success', 'Data berikut telah direset: '.implode(', ', $labels).'. Data lain dan akaun staff dikekalkan.');
    }
}
