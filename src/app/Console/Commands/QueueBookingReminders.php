<?php
namespace App\Console\Commands;
use App\Services\BookingEmailService;
use App\Services\BookingReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
class QueueBookingReminders extends Command {
 protected $signature='fieldly:queue-reminders';
 protected $description='Send reminder emails about 30 minutes before confirmed bookings start';
 public function handle(BookingReminderService $reminders, BookingEmailService $emails): int {
  // The scheduler runs every minute; the narrow window targets approximately T-30m.
  // A unique delivery key prevents duplicate reminders on subsequent runs.
  $reminders->queueWindow(Carbon::now()->addMinutes(29), Carbon::now()->addMinutes(31), $emails);
  return self::SUCCESS;
 }
}
