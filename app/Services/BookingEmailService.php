<?php
namespace App\Services;

use App\Jobs\SendBookingEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingEmailService {
    public function queue(int $bookingId, string $kind): bool
    {
        if (!in_array($kind, ['pending', 'confirmed', 'cancelled', 'reminder'], true)) {
            throw new \InvalidArgumentException('Unknown email kind');
        }

        $booking = DB::table('bookings')->where('id', $bookingId)->first();
        if (!$booking || !$booking->customer_email || !filter_var($booking->customer_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // The unique key makes repeated status handling idempotent.
        $key = 'booking:' . $bookingId . ':' . $kind;
        $inserted = DB::table('booking_email_deliveries')->insertOrIgnore([
            'booking_id' => $bookingId,
            'kind' => $kind,
            'recipient' => $booking->customer_email,
            'dedupe_key' => $key,
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return false;
        }

        $deliveryId = (int) DB::table('booking_email_deliveries')
            ->where('dedupe_key', $key)
            ->value('id');

        try {
            SendBookingEmail::dispatch($deliveryId)->afterCommit();
        } catch (\Throwable $exception) {
            DB::table('booking_email_deliveries')->where('id', $deliveryId)->update([
                'status' => 'failed',
                'updated_at' => now(),
            ]);
            Log::error('Booking email could not be dispatched.', [
                'delivery_id' => $deliveryId,
                'booking_id' => $bookingId,
                'kind' => $kind,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }

        return true;
    }
}
