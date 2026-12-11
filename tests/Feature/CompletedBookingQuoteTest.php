<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Chỉ chạy với database kiểm thử riêng đã migrate. */
class CompletedBookingQuoteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_completed_booking_blocks_a_new_quote_for_the_same_time(): void
    {
        $now = now();
        $pitchId = DB::table('pitches')->insertGetId([
            'name' => 'Sân hoàn tất ' . Str::random(8), 'type' => '5', 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $start = $now->copy()->addDays(3)->setTime(18, 0, 0);
        $end = $start->copy()->addHour();
        $code = 'DONE' . strtoupper(Str::random(12));
        DB::table('bookings')->insert([
            'booking_code' => $code, 'pitch_id' => $pitchId,
            'customer_name' => 'Khách kiểm thử', 'customer_phone' => '0900000000',
            'start_at' => $start, 'end_at' => $end, 'status' => 'completed', 'source' => 'web',
            'pitch_price' => 180000, 'service_total' => 0, 'total_amount' => 180000,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->getJson('/api/pricing/quote?' . http_build_query([
            'pitch_id' => $pitchId,
            'start_at' => $start->toDateTimeString(),
            'end_at' => $end->toDateTimeString(),
        ]))->assertUnprocessable();
    }
}
