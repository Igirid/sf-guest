<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\PaymentService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RefundCautionDepositJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $paymentService = app(PaymentService::class);

        Booking::where('check_out_time', '<=', now()->subHours(48))
            ->whereDoesntHave('unresolvedDamages')
            ->chunk(100, function ($bookings) use ($paymentService) {
                foreach ($bookings as $booking) {
                    DB::beginTransaction();
                    try {
                        $cautionDeposit = $booking->caution_deposit;
                        $paymentLog = $booking->payments()
                            ->where('status', 'success')
                            ->firstOrFail();
                        $paymentService->refund($paymentLog, $cautionDeposit);
                        $booking->caution_deposit_refunded_at = now();
                        $booking->save();
                        DB::commit();
                    } catch (Exception $e) {
                        DB::rollBack();
                        Log::error('Failed to refund caution deposit for booking: ' . $booking->id, [
                            'error' => $e->getMessage(),
                            'booking_id' => $booking->id,
                        ]);
                    }
                }
            });
    }
}
