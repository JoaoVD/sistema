<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class LeadScorer
{
    public function score(array $audit): int
    {
        $score = 0;
        $hasSite = (bool) ($audit['has_site'] ?? false);
        $reachable = (bool) ($audit['reachable'] ?? false);

        if (! $hasSite) {
            $score += 40;
        } elseif (! $reachable && ! ($audit['unverified'] ?? false)) {
            $score += 35;
        }

        if ($reachable) {
            if (! ($audit['https'] ?? false)) {
                $score += 15;
            }
            if (! ($audit['mobile_viewport'] ?? false)) {
                $score += 20;
            }
        }

        $year = $audit['copyright_year'] ?? null;
        if ($year !== null && $year <= Carbon::now()->year - 3) {
            $score += 10;
        }

        if (! empty($audit['third_party'])) {
            $score += 25;
        }

        return min(100, $score);
    }
}
