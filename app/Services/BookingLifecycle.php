<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BookingLifecycle
{
    /**
     * Return rental jerseys after ended matches and complete paid bookings.
     * Both changes are processed in the same transaction as their inventory log.
     */
    public function completePaid(?int $bookingId = null): int
    {
        // DATETIME values are stored in local Vietnam time without a timezone.
        $now = now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s');
        $query = DB::table('bookings')
            ->where('status', 'confirmed')
            ->where('end_at', '<=', $now);
        if ($bookingId !== null) {
            $query->where('id', $bookingId);
        }

        $completed = 0;
        $query->orderBy('id')->chunkById(100, function ($rows) use (&$completed): void {
            foreach ($rows as $row) {
                $completed += DB::transaction(function () use ($row): int {
                    $booking = DB::table('bookings')->where('id', $row->id)->lockForUpdate()->first();
                    if (!$booking || $booking->status !== 'confirmed'
                        || $booking->end_at > now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s')) {
                        return 0;
                    }

                    app(BookingInventoryRestorer::class)->returnJerseysAfterMatch($booking);

                    $paid = DB::table('invoices')->where('booking_id', $booking->id)
                        ->where('payment_status', 'paid')->exists();
                    if (!$paid) {
                        return 0;
                    }

                    DB::table('bookings')->where('id', $booking->id)->update([
                        'status' => 'completed',
                        'updated_at' => now('Asia/Ho_Chi_Minh'),
                    ]);

                    return 1;
                }, 3);
            }
        });

        return $completed;
    }
}
