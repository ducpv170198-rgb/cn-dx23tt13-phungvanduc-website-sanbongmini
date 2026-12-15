<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Chỉ chạy với database kiểm thử riêng đã migrate. */
class AdminBookingConfirmTest extends TestCase
{
    use DatabaseTransactions;

    public function test_confirming_an_already_confirmed_booking_returns_422_without_a_second_receipt(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        Sanctum::actingAs($admin);

        $now = now();
        $pitchId = DB::table('pitches')->insertGetId([
            'name' => 'Sân xác nhận ' . Str::random(8), 'type' => '5', 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $code = 'CONF' . strtoupper(Str::random(12));
        $bookingId = DB::table('bookings')->insertGetId([
            'booking_code' => $code, 'pitch_id' => $pitchId,
            'customer_name' => 'Khách kiểm thử', 'customer_phone' => '0900000000',
            'start_at' => $now->copy()->addDays(3)->setTime(18, 0),
            'end_at' => $now->copy()->addDays(3)->setTime(19, 0),
            'status' => 'pending', 'source' => 'web', 'pitch_price' => 600000,
            'service_total' => 0, 'total_amount' => 600000,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $invoiceId = DB::table('invoices')->insertGetId([
            'invoice_code' => $code, 'booking_id' => $bookingId,
            'subtotal' => 600000, 'discount' => 0, 'total' => 600000,
            'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->patchJson("/api/admin/bookings/{$bookingId}/confirm")
            ->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->patchJson("/api/admin/bookings/{$bookingId}/confirm")
            ->assertUnprocessable();

        $this->assertSame(1, DB::table('payments')->where('invoice_id', $invoiceId)
            ->where('kind', 'receipt')->count());
    }
}
