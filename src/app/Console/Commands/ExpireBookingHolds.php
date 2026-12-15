<?php
namespace App\Console\Commands;
use App\Services\BookingEmailService;
use App\Services\BookingInventoryRestorer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ExpireBookingHolds extends Command {
 protected $signature='bookings:expire-holds';
 protected $description='Cancel expired web bookings without recorded payments';
 public function handle(): int {
  DB::table('bookings')->where('status','pending')->where('source','web')->where('hold_expires_at','<=',now())->orderBy('id')->chunkById(100,function($rows){
   foreach($rows as $row) {
    $done=DB::transaction(function() use($row) {
     $b=DB::table('bookings')->where('id',$row->id)->lockForUpdate()->first();
     if(!$b||$b->status!=='pending'||!$b->hold_expires_at||$b->hold_expires_at>now()->toDateTimeString()) return false;
     $invoice=DB::table('invoices')->where('booking_id',$b->id)->lockForUpdate()->first();
     if(!$invoice||DB::table('payments')->where('invoice_id',$invoice->id)->exists()) return false;
     app(BookingInventoryRestorer::class)->restoreCancelledBooking($b, 'hold_expire', 'Hoàn tồn kho khi giữ chỗ hết hạn.');
     DB::table('bookings')->where('id',$b->id)->update(['status'=>'cancelled','cancelled_at'=>now(),'updated_at'=>now(),'note'=>trim(($b->note? $b->note."\n":'').'Hết hạn giữ chỗ.')]);
     return true;
    },3);
    if($done) app(BookingEmailService::class)->queue((int)$row->id,'cancelled');
   }
  });
  return self::SUCCESS;
 }
}
