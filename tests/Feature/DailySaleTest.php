<?php

namespace Tests\Feature;

use App\Mail\DailySalesReportMail;
use App\Models\DailySale;
use App\Models\DailySession;
use App\Models\Order;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\User;
use App\Services\SalesLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class DailySaleTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $owner;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Carbon::setTestNow('2026-12-27 22:42:00');
        $this->seed();
        $this->project = Project::firstOrFail();
        $this->owner = User::factory()->create(['role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->cashier = User::factory()->create(['role' => User::ROLE_CASHIER, 'project_id' => $this->project->id, 'is_active' => true]);
    }

    private function fill(User $user, string $date, array $data = [])
    {
        return $this->actingAs($user)->put(route('daily-sales.update', $date), $data + [
            'opening_float' => '30', 'drawer_cash' => '280', 'qr_sales' => '236',
        ]);
    }

    private function posOrder(string $at, float $total): Order
    {
        $session = DailySession::create(['project_id' => $this->project->id, 'opened_by' => $this->owner->id, 'opened_at' => $at, 'opening_cash' => 0, 'status' => 'closed']);
        $order = Order::create([
            'project_id' => $this->project->id, 'daily_session_id' => $session->id, 'cashier_id' => $this->owner->id,
            'order_number' => 'SB'.uniqid(), 'subtotal' => $total, 'discount' => 0, 'total' => $total,
            'payment_method' => 'cash', 'cash_received' => $total, 'status' => 'completed',
        ]);
        $order->timestamps = false;
        $order->forceFill(['created_at' => $at])->save();

        return $order;
    }

    public function test_cashier_sees_running_total_after_entering_two_numbers(): void
    {
        $this->fill($this->cashier, '2026-12-27')->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

        $sale = DailySale::sole();
        $this->assertSame('250.00', $sale->cash_sales);
        $this->assertSame(486.0, $sale->total());
        $this->assertSame(DailySale::STATUS_OPEN, $sale->status);
        $this->actingAs($this->cashier)->get('/dashboard')->assertOk()->assertSeeText('RM 486.00');
    }

    public function test_a_later_update_replaces_the_total_and_keeps_history(): void
    {
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '130', 'qr_sales' => '48']);
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '1,280.50', 'qr_sales' => '236']);

        $sale = DailySale::sole();
        $this->assertSame(1486.5, $sale->total());
        $this->assertSame([1486.5, 148.0], $sale->updates->map->total()->all());
    }

    public function test_cash_taken_from_the_drawer_still_counts_as_sales(): void
    {
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '200', 'cash_taken' => '80']);

        $this->assertSame('250.00', DailySale::sole()->cash_sales);
    }

    public function test_drawer_below_opening_float_is_rejected(): void
    {
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '20'])->assertSessionHasErrors('drawer_cash');

        $this->assertSame(0, DailySale::count());
    }

    public function test_hours_after_midnight_belong_to_the_same_night(): void
    {
        $this->fill($this->cashier, '2026-12-27');
        Carbon::setTestNow('2026-12-28 02:30:00');

        $this->get('/dashboard')->assertSeeText('RM 486.00');
        $this->fill($this->cashier, '2026-12-28')->assertSessionHas('error');
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '330', 'close' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(536.0, DailySale::sole()->total());
        Carbon::setTestNow('2026-12-28 12:00:00');
        $this->get('/dashboard')->assertSee('Belum diisi');
    }

    public function test_closing_emails_owners_once_and_locks_the_day_for_cashiers(): void
    {
        $this->fill($this->cashier, '2026-12-27', ['close' => '1']);
        $this->fill($this->cashier, '2026-12-27', ['drawer_cash' => '999'])->assertSessionHas('error');
        $this->assertSame(486.0, DailySale::sole()->total());

        $this->fill($this->owner, '2026-12-27', ['drawer_cash' => '290'])->assertSessionHasNoErrors();
        $this->assertSame(496.0, DailySale::sole()->total());
        $this->assertTrue(DailySale::sole()->isClosed());
        Mail::assertSent(DailySalesReportMail::class, 1);
    }

    public function test_figures_are_kept_when_the_email_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

        $this->fill($this->cashier, '2026-12-27', ['close' => '1'])->assertRedirect(route('daily-sales.slip', '2026-12-27'));

        $this->assertSame(486.0, DailySale::sole()->total());
        $this->assertNull(DailySale::sole()->report_sent_at);
    }

    public function test_slip_is_an_x_report_until_the_day_is_closed(): void
    {
        $this->get(route('daily-sales.slip', '2026-12-27'))->assertRedirect(route('login'));
        $this->actingAs($this->cashier)->get(route('daily-sales.slip', '2026-12-27'))->assertRedirect(route('dashboard'));

        $this->fill($this->cashier, '2026-12-27');
        $this->get(route('daily-sales.slip', '2026-12-27'))->assertOk()->assertSee('Laporan X')->assertSee('RM 486.00');

        $this->fill($this->cashier, '2026-12-27', ['close' => '1']);
        $this->get(route('daily-sales.slip', '2026-12-27'))->assertOk()->assertSee('Laporan Z')->assertSee('wa.me', false);

        $this->fill($this->owner, '2026-12-26');
        $this->actingAs($this->cashier)->get(route('daily-sales.slip', '2026-12-26'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('daily-sales.slip', '2026-12-26'))->assertOk()->assertSee('Laporan Z');
    }

    public function test_missed_days_are_listed_until_filled_or_marked_holiday(): void
    {
        $this->fill($this->owner, '2026-12-23');
        $this->get('/dashboard')->assertSee('3 hari belum diisi');

        $this->fill($this->cashier, '2026-12-24')->assertSessionHasNoErrors();
        $this->post(route('daily-sales.holiday', '2026-12-25'))->assertSessionHas('success');
        $this->get('/dashboard')->assertSee('1 hari belum diisi');

        $this->actingAs($this->owner)->get('/laporan')->assertOk()->assertSee('Cuti')->assertSeeText('RM 972.00');
        $this->post(route('daily-sales.holiday', '2026-12-24'))->assertSessionHas('error');
    }

    public function test_cashiers_cannot_reach_old_days_or_reports(): void
    {
        $this->fill($this->cashier, '2026-12-01')->assertSessionHas('error');
        $this->assertSame(0, DailySale::count());

        foreach (['/laporan', '/finance', '/purchases', '/daily-session-reports'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_a_day_with_both_sources_is_counted_once_everywhere(): void
    {
        $this->posOrder('2026-12-26 13:00:00', 100);
        $this->posOrder('2026-12-27 13:00:00', 70);
        $this->fill($this->owner, '2026-12-27');
        Purchase::create(['project_id' => $this->project->id, 'recorded_by' => $this->owner->id, 'category' => Purchase::CATEGORY_BAHAN_MENTAH, 'purchase_date' => '2026-12-27', 'description' => 'Ayam', 'amount' => 86]);

        $this->assertSame(586.0, app(SalesLedger::class)->total($this->project, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')));
        $range = '?from=2026-12-01&to=2026-12-31';
        $this->get('/finance'.$range)->assertOk()->assertSee('RM 586.00')->assertSee('RM 500.00');
        $this->get('/finance/cashbook'.$range)->assertOk()->assertSee('RM 586.00');
        $this->get('/finance/laporan'.$range)->assertOk()->assertSee('RM 586.00');
        $this->get('/laporan?view=month')->assertOk()->assertSeeText('RM 586.00')->assertSee('RM 500.00');
    }

    public function test_every_remaining_page_opens_and_pos_is_gone(): void
    {
        $this->posOrder('2026-09-10 13:00:00', 100);
        $session = DailySession::firstOrFail();
        $session->update(['closed_by' => $this->owner->id, 'closed_at' => '2026-09-10 15:00:00', 'closing_cash' => 100, 'closing_qr' => 0]);
        $admin = User::factory()->create(['role' => User::ROLE_SUPERUSER, 'is_active' => true]);
        $this->actingAs($admin);

        $this->fill($admin, '2026-12-27');

        foreach (['/dashboard', '/duit-masuk/2026-12-27', '/duit-masuk/2026-12-27/laporan', '/laporan', '/laporan?view=month&date=2026-09-01', '/finance', '/finance/cashbook', '/finance/sales?from=2026-09-01&to=2026-09-30', '/finance/laporan', '/daily-session-reports', "/daily-session/{$session->id}/report", "/daily-session/{$session->id}/edit", '/purchases', '/expenses', '/expenses/gaji', '/receipts/bulk', '/nbk', '/settings', '/staff', '/profile'] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['/pos', '/products', '/jualan/pelarasan'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_owner_can_change_the_opening_float(): void
    {
        $this->actingAs($this->cashier)->post(route('settings.shop'), ['opening_float' => 50, 'day_starts_at' => 6])->assertForbidden();
        $this->actingAs($this->owner)->post(route('settings.shop'), ['opening_float' => 50, 'day_starts_at' => 6])->assertSessionHasNoErrors();

        $this->assertSame('50.00', $this->project->refresh()->opening_float);
        $this->assertSame(6, $this->project->day_starts_at);
    }
}
