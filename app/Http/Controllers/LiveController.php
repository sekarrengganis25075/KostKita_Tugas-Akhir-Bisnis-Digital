<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint ringan untuk pembaruan "real-time" (polling) — notifikasi & status booking. */
class LiveController extends Controller
{
    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();

        $fresh = $user->unreadNotifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($n) => [
                'id'    => $n->id,
                'title' => $n->data['title'] ?? 'Notifikasi',
                'body'  => $n->data['body'] ?? '',
                'url'   => route('notifications.read', $n->id),
            ])->values();

        $payload = [
            'unread' => $user->unreadNotifications()->count(),
            'fresh'  => $fresh,
        ];

        if ($code = $request->query('booking')) {
            $booking = Booking::with('listing:id,user_id')->where('code', $code)->first();
            $allowed = $booking && ($user->isAdmin() || $booking->user_id === $user->id || $booking->listing?->user_id === $user->id);
            if ($allowed) {
                $payload['booking'] = ['status' => $booking->status];
            }
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }
}
