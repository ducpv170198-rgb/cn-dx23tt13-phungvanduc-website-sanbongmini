<?php

namespace Tests\Feature;

use App\Services\BookingPricingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BookingPricingServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_price_across_17h_on_weekday_and_weekend(): void
    {
        // Independent of pre-existing pitches and price rules in the test database.
        $pitchId = DB::table('pitches')->insertGetId([
            'name' => 'Sân 5A - ' . Str::random(8),
            'type' => '5',
            'status' => 'active',
        ]);

        // Same tariffs as SanBongMiniSeeder, expressed as VND per hour.
        foreach ([[0, 180000, 240000], [1, 220000, 280000]] as [$dayType, $before, $after]) {
            $base = ['pitch_id' => $pitchId, 'day_type' => $dayType];
            DB::table('pitch_price_rules')->insert([
                $base + ['start_time' => '06:00:00', 'end_time' => '17:00:00', 'price_per_hour' => $before],
                $base + ['start_time' => '17:00:00', 'end_time' => '22:00:00', 'price_per_hour' => $after],
            ]);
        }

        $pricing = app(BookingPricingService::class);
        $monday = Carbon::now()->next(Carbon::MONDAY)->setTime(16, 30, 0);
        $sunday = $monday->copy()->addDays(6);

        // 30 minutes before 17:00 and 60 minutes after it.
        $this->assertSame(330000, $pricing->pitchPrice(
            $pitchId, $monday, $monday->copy()->addMinutes(90)
        ), 'TC03: 90.000 + 240.000 đồng ngày thường');

        $this->assertSame(390000, $pricing->pitchPrice(
            $pitchId, $sunday, $sunday->copy()->addMinutes(90)
        ), 'TC04: 110.000 + 280.000 đồng cuối tuần');
    }
}
