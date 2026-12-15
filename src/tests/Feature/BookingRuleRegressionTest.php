<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingRuleRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function pitch(string $status = 'active'): int
    {
        return (int) DB::table('pitches')->insertGetId([
            'name' => 'Sân rule test ' . Str::random(8),
            'type' => '5',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function bookingPayload(int $pitchId, $start): array
    {
        return [
            'pitch_id' => $pitchId,
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000000',
            'start_at' => $start->toDateTimeString(),
            'end_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
        ];
    }

    public function test_booking_rejects_bad_phone_off_grid_time_and_more_than_three_months_ahead(): void
    {
        $pitchId = $this->pitch();
        $base = now()->addDay()->setTime(18, 0, 0);

        $this->postJson('/api/bookings', array_merge(
            $this->bookingPayload($pitchId, $base),
            ['customer_phone' => 'abc']
        ))->assertUnprocessable()->assertJsonValidationErrors('customer_phone');

        $offGrid = $base->copy()->addMinute();
        $this->postJson('/api/bookings', $this->bookingPayload($pitchId, $offGrid))
            ->assertUnprocessable()->assertJsonValidationErrors('start_at');

        $tooFar = now()->addMonthsNoOverflow(3)->addDay()->setTime(18, 0, 0);
        $this->postJson('/api/bookings', $this->bookingPayload($pitchId, $tooFar))
            ->assertUnprocessable()->assertJsonValidationErrors('start_at');

        $this->assertSame(0, DB::table('bookings')->where('pitch_id', $pitchId)->count());
    }

    public function test_pitch_cannot_enter_maintenance_while_a_future_booking_exists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $pitchId = $this->pitch();
        $start = now()->addDay()->setTime(18, 0, 0);
        DB::table('bookings')->insert([
            'booking_code' => 'RULE' . strtoupper(Str::random(12)),
            'pitch_id' => $pitchId,
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000000',
            'start_at' => $start,
            'end_at' => $start->copy()->addHour(),
            'status' => 'confirmed',
            'source' => 'admin',
            'pitch_price' => 180000,
            'service_total' => 0,
            'total_amount' => 180000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->putJson("/api/admin/pitches/{$pitchId}", ['status' => 'maintenance'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('pitches', ['id' => $pitchId, 'status' => 'active']);
    }
}
