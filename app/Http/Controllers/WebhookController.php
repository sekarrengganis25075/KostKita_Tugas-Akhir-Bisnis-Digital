<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint webhook payment gateway (format mengikuti Midtrans):
 * signature_key = sha512(order_id + status_code + gross_amount + SECRET)
 * Gateway sungguhan cukup diarahkan ke POST /webhook/payment.
 */
class WebhookController extends Controller
{
    public function payment(Request $request, BookingService $bookings): JsonResponse
    {
        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $gross = (string) $request->input('gross_amount');
        $given = (string) $request->input('signature_key');

        $expected = hash('sha512', $orderId . $statusCode . $gross . config('kostkita.webhook_secret'));

        if (! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        $booking = Booking::where('code', $orderId)->first();

        if (! $booking) {
            return response()->json(['message' => 'Order tidak ditemukan'], 404);
        }

        if ((int) $gross !== (int) $booking->total_amount) {
            return response()->json(['message' => 'Nominal tidak sesuai'], 422);
        }

        if (in_array($request->input('transaction_status'), ['settlement', 'capture'], true)) {
            $bookings->markPaid($booking, (string) $request->input('transaction_id'));
        }

        return response()->json(['message' => 'OK']);
    }
}
