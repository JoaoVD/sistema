<?php

namespace Tests\Unit;

use App\Services\LeadScorer;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class LeadScorerTest extends TestCase
{
    private array $defaults = [
        'has_site' => true, 'reachable' => true, 'https' => true, 'mobile_viewport' => true,
        'copyright_year' => null, 'third_party' => [], 'error' => null,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-30');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_no_site_scores_40(): void
    {
        $this->assertSame(40, (new LeadScorer)->score(['has_site' => false, 'reachable' => false] + $this->defaults));
    }

    public function test_unreachable_site_scores_35(): void
    {
        $this->assertSame(35, (new LeadScorer)->score(['reachable' => false] + $this->defaults));
    }

    public function test_old_insecure_site_with_third_party(): void
    {
        $audit = ['https' => false, 'mobile_viewport' => false, 'copyright_year' => 2020, 'third_party' => ['iFood']] + $this->defaults;

        $this->assertSame(70, (new LeadScorer)->score($audit));
    }

    public function test_recent_copyright_adds_nothing(): void
    {
        $this->assertSame(0, (new LeadScorer)->score(['copyright_year' => 2024] + $this->defaults));
    }

    public function test_score_is_capped_at_100(): void
    {
        $audit = ['has_site' => false, 'reachable' => false, 'third_party' => ['Goomer']] + $this->defaults;
        $audit2 = ['https' => false, 'mobile_viewport' => false, 'copyright_year' => 2010, 'third_party' => ['x']] + $this->defaults;

        $this->assertLessThanOrEqual(100, (new LeadScorer)->score($audit));
        $this->assertSame(65, (new LeadScorer)->score($audit));
        $this->assertSame(70, (new LeadScorer)->score($audit2));
    }

    public function test_unverified_site_scores_nothing_for_reachability(): void
    {
        $this->assertSame(0, (new LeadScorer)->score(['reachable' => false, 'unverified' => true] + $this->defaults));
    }
}
