<?php

namespace Tests\Feature;

use App\Services\BookingLifecycle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingInventoryLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    private function service(string $type, int $stock): int
    {
        return (int) DB::table('services')->insertGetId([
            'name' => ucfirst($type) . ' kiểm thử ' . uniqid(),
            'type' => $type,
            'unit' => $type === 'jersey' ? 'áo' : 'chai',
            'price' => 10000,
            'stock' => $stock,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function booking(string $status, string $endAt, ?string $holdExpiresAt = null, string $paymentStatus = 'unpaid'): int
    {
        $pitchId = DB::table('pitches')->insertGetId([
            'name' => 'Sân kiểm thử ' . uniqid(), 'type' => '5', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $bookingId = (int) DB::table('bookings')->insertGetId([
            'booking_code' => 'T' . strtoupper(bin2hex(random_bytes(6))),
            'pitch_id' => $pitchId,
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000000',
            'start_at' => now()->subHours(2),
            'end_at' => $endAt,
            'status' => $status,
            'source' => $status === 'pending' ? 'web' : 'admin',
            'hold_expires_at' => $holdExpiresAt,
            'pitch_price' => 100000,
            'service_total' => 30000,
            'total_amount' => 130000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('invoices')->insert([
            'invoice_code' => 'I' . strtoupper(bin2hex(random_bytes(6))),
            'booking_id' => $bookingId,
            'subtotal' => 130000, 'discount' => 0, 'total' => 130000,
            'payment_status' => $paymentStatus,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return $bookingId;
    }

    private function reserve(int $bookingId, int $serviceId, int $quantity): void
    {
        DB::table('booking_services')->insert([
            'booking_id' => $bookingId,
            'service_id' => $serviceId,
            'quantity' => $quantity,
            'unit_price' => 10000,
            'line_total' => 10000 * $quantity,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_expired_hold_restores_tracked_stock_once_and_logs_movements(): void
    {
        $this->travelTo(now());
        $bookingId = $this->booking('pending', now()->addHour()->toDateTimeString(), now()->subMinute()->toDateTimeString());
        $drinkId = $this->service('drink', 8);
        $jerseyId = $this->service('jersey', 18);
        $this->reserve($bookingId, $drinkId, 2);
        $this->reserve($bookingId, $jerseyId, 3);

        Artisan::call('bookings:expire-holds');
        Artisan::call('bookings:expire-holds');

        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'cancelled']);
        $this->assertNotNull(DB::table('bookings')->where('id', $bookingId)->value('stock_restored_at'));
        $this->assertDatabaseHas('services', ['id' => $drinkId, 'stock' => 10]);
        $this->assertDatabaseHas('services', ['id' => $jerseyId, 'stock' => 21]);
        $this->assertSame(2, DB::table('service_stock_movements')->where('booking_id', $bookingId)->where('action', 'hold_expire')->count());
    }

    public function test_ended_match_returns_jerseys_but_not_consumed_drinks_and_is_idempotent(): void
    {
        $this->travelTo(now());
        $bookingId = $this->booking('confirmed', now()->subMinute()->toDateTimeString(), null, 'paid');
        $drinkId = $this->service('drink', 8);
        $jerseyId = $this->service('jersey', 18);
        $this->reserve($bookingId, $drinkId, 2);
        $this->reserve($bookingId, $jerseyId, 3);

        app(BookingLifecycle::class)->completePaid($bookingId);
        app(BookingLifecycle::class)->completePaid($bookingId);

        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'completed']);
        $this->assertNotNull(DB::table('bookings')->where('id', $bookingId)->value('jersey_returned_at'));
        $this->assertDatabaseHas('services', ['id' => $jerseyId, 'stock' => 21]);
        $this->assertDatabaseHas('services', ['id' => $drinkId, 'stock' => 8]);
        $this->assertSame(1, DB::table('service_stock_movements')->where('booking_id', $bookingId)->where('action', 'match_return')->count());
    }

    public function test_jersey_is_returned_after_unpaid_match_without_completing_booking(): void
    {
        $this->travelTo(now());
        $bookingId = $this->booking('confirmed', now()->subMinute()->toDateTimeString());
        $jerseyId = $this->service('jersey', 18);
        $this->reserve($bookingId, $jerseyId, 2);

        app(BookingLifecycle::class)->completePaid($bookingId);

        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'confirmed']);
        $this->assertNotNull(DB::table('bookings')->where('id', $bookingId)->value('jersey_returned_at'));
        $this->assertDatabaseHas('services', ['id' => $jerseyId, 'stock' => 20]);
    }
}
