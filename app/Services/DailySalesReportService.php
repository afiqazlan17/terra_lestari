<?php

namespace App\Services;

use App\Mail\DailySalesReportMail;
use App\Models\DailySale;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DailySalesReportService
{
    /** @return array<int, string> */
    public function recipientsFor(Project $project): array
    {
        // Owner/superuser accounts are not pinned to a project (they fall
        // back to the first active project via User::currentProject()), so
        // both project-scoped and unscoped full-access users must be checked.
        return User::where('is_active', true)
            ->where(fn ($q) => $q->where('project_id', $project->id)->orWhereNull('project_id'))
            ->get()
            ->filter(fn (User $user) => $user->hasFullAccess() && $user->email)
            ->pluck('email')
            ->all();
    }

    /**
     * Email the closed day's totals once. Old days filled in late are skipped,
     * and a mail failure never costs the staff member their saved figures.
     */
    public function sendFor(DailySale $sale): void
    {
        $project = $sale->project;

        if ($sale->report_sent_at || $sale->business_date->lt($project->businessDate()->subDay())) {
            return;
        }

        $recipients = $this->recipientsFor($project);

        if (! $recipients) {
            return;
        }

        $purchases = (float) Purchase::where('project_id', $project->id)
            ->whereNull('voided_at')
            ->whereDate('purchase_date', $sale->business_date->toDateString())
            ->sum('amount');

        $summary = [
            'sales' => $sale->total(),
            'cash' => (float) $sale->cash_sales,
            'qr' => (float) $sale->qr_sales,
            'purchases' => $purchases,
            'balance' => $sale->total() - $purchases,
        ];

        try {
            Mail::to($recipients)->send(new DailySalesReportMail($project, $summary, $sale->business_date));
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $sale->update(['report_sent_at' => now()]);
    }
}
