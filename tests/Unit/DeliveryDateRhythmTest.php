<?php

namespace Tests\Unit;

use App\Helpers\Helper;
use PHPUnit\Framework\TestCase;

class DeliveryDateRhythmTest extends TestCase
{
    public function test_interval_of_five_days_from_monday_lands_on_saturday_and_moves_to_monday(): void
    {
        $this->assertSame('2026-10-19', Helper::nextDeliveryDateByInterval('2026-10-12', 5));
    }

    public function test_interval_of_one_day_from_friday_skips_the_weekend(): void
    {
        $this->assertSame('2026-10-12', Helper::nextDeliveryDateByInterval('2026-10-09', 1));
    }

    public function test_weekday_keeps_searching_after_the_first_date(): void
    {
        $this->assertSame('2026-10-19', Helper::nextDeliveryDateByWeekday('2026-10-14', 1));
        $this->assertSame('2026-10-26', Helper::nextDeliveryDateByWeekday('2026-10-19', 1));
    }

    public function test_planned_date_uses_weekday_when_rhythm_asks_for_it(): void
    {
        $this->assertSame(
            '2026-10-19',
            Helper::nextPlannedDeliveryDate('2026-10-14', 'weekday', 5, 1)
        );
        $this->assertSame(
            '2026-10-19',
            Helper::nextPlannedDeliveryDate('2026-10-12', 'interval', 5, 1)
        );
    }
}
