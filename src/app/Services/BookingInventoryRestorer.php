<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Inventory adjustments that must be atomic with booking lifecycle changes. */
class BookingInventoryRestorer
{
    /** Restore every tracked service reserved by a booking exactly once. */
    public function restoreCancelledBooking(object $booking, string $action, string $note): bool
    {
        if ($booking->stock_restored_at !== null) {
            return false;
        }

        $this->restoreLines((int) $booking->id, null, $action, $note);
        DB::table('bookings')->where('id', $booking->id)->update([
            'stock_restored_at' => now(),
        ]);

        return true;
    }

    /** Return only jersey rental stock after play; drinks/equipment are consumed. */
    public function returnJerseysAfterMatch(object $booking): bool
    {
        if ($booking->jersey_returned_at !== null) {
            return false;
        }

        $this->restoreLines((int) $booking->id, 'jersey', 'match_return', 'Hoàn áo thuê sau khi trận đấu kết thúc.');
        DB::table('bookings')->where('id', $booking->id)->update([
            'jersey_returned_at' => now(),
        ]);

        return true;
    }

    private function restoreLines(int $bookingId, ?string $type, string $action, string $note): void
    {
        $lines = DB::table('booking_services')
            ->where('booking_id', $bookingId)
            ->orderBy('service_id')
            ->get(['service_id', 'quantity']);

        foreach ($lines as $line) {
            $service = DB::table('services')->where('id', $line->service_id)->lockForUpdate()->first();
            if (!$service || ($type !== null && $service->type !== $type) || $service->stock === null) {
                continue; // unlimited stock is not tracked
            }

            $before = (int) $service->stock;
            $quantity = (int) $line->quantity;
            $after = $before + $quantity;
            DB::table('services')->where('id', $line->service_id)->update([
                'stock' => $after,
                'updated_at' => now(),
            ]);
            DB::table('service_stock_movements')->insert([
                'service_id' => $line->service_id,
                'booking_id' => $bookingId,
                'user_id' => null,
                'action' => $action,
                'quantity_change' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
                'created_at' => now(),
            ]);
        }
    }
}
