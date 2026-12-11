<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingReminderService
{
    /** Queue reminders for confirmed bookings in a half-open time window. */
    public function queueWindow(Carbon $from, Carbon $until, BookingEmailService $emails): int
    {
        $queued = 0;

        DB::table('bookings')
            ->where('status', 'confirmed')
            ->whereNotNull('customer_email')
            ->where('start_at', '>=', $from)
            ->where('start_at', '<', $until)
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$queued, $emails): void {
                foreach ($bookings as $booking) {
                    if ($emails->queue((int) $booking->id, 'reminder')) {
                        $queued++;
                    }
                }
            });

        return $queued;
    }
}
