<?php

namespace App\Services\Subscriptions;

use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class BillingCalculatorService
{
    public function calculateUpgradeProration(Subscription $subscription, Plan $newPlan, ?CarbonInterface $at = null): int
    {
        $currentPlan = $subscription->plan;

        if (! $currentPlan instanceof Plan) {
            return $newPlan->price_cents;
        }

        $ratio = $this->remainingRatio($subscription, $at);

        if ($ratio <= 0.0) {
            return $newPlan->price_cents;
        }

        $unusedCredit = $subscription->onTrial() || $currentPlan->price_cents === 0
            ? 0
            : (int) round($currentPlan->price_cents * $ratio);

        $newPlanCost = (int) round($newPlan->price_cents * $ratio);

        return $newPlanCost - $unusedCredit;
    }

    public function remainingRatio(Subscription $subscription, ?CarbonInterface $at = null): float
    {
        $dates = $this->resolveCycleDates($subscription);
        $periodStart = $dates['start'];
        $periodEnd = $dates['end'];

        $effectiveAt = $at !== null ? Carbon::instance($at) : now();

        if ($effectiveAt->gte($periodEnd)) {
            return 0.0;
        }

        if ($effectiveAt->lte($periodStart)) {
            return 1.0;
        }

        $totalSeconds = max(1, $periodEnd->getTimestamp() - $periodStart->getTimestamp());
        $remainingSeconds = max(0, $periodEnd->getTimestamp() - $effectiveAt->getTimestamp());

        return (float) ($remainingSeconds / $totalSeconds);
    }

    public function cycleDaysRemaining(Subscription $subscription, ?CarbonInterface $at = null): int
    {
        $dates = $this->resolveCycleDates($subscription);
        $effectiveAt = $at !== null ? Carbon::instance($at) : now();

        if ($effectiveAt->gte($dates['end'])) {
            return 0;
        }

        return (int) max(0, $effectiveAt->diffInDays($dates['end'], false) + 1);
    }

    public function totalCycleDays(Subscription $subscription): int
    {
        $dates = $this->resolveCycleDates($subscription);

        return (int) max(1, $dates['start']->diffInDays($dates['end']));
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function resolveCycleDates(Subscription $subscription): array
    {
        $start = $subscription->current_period_starts_at
            ?? $subscription->starts_at
            ?? now();

        $end = $subscription->current_period_ends_at
            ?? $start->copy()->addMonth();

        return [
            'start' => Carbon::instance($start),
            'end' => Carbon::instance($end),
        ];
    }
}
