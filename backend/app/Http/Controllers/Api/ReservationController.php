<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function createReservation(Request $request)
    {
        $user = $request->user();
        $data = $request->all();

        $reservation = Reservation::create([
            'customer_id' => $user->id,
            'restaurant_id' => $data['restaurant'] ?? $data['restaurant_id'],
            'event_id' => $data['event'] ?? ($data['event_id'] ?? null),
            'table_id' => $data['table'] ?? $data['table_id'],
            'guest_count' => $data['guestCount'] ?? ($data['guest_count'] ?? 1),
            'reservation_date' => $data['reservationDate'] ?? ($data['reservation_date'] ?? now()->toDateString()),
            'reservation_time' => $data['reservationTime'] ?? ($data['reservation_time'] ?? '19:00'),
            'booking_amount' => $data['bookingAmount'] ?? ($data['booking_amount'] ?? 0),
            'advance_amount' => $data['advanceAmount'] ?? ($data['advance_amount'] ?? 0),
            'payment_method' => $data['paymentMethod'] ?? 'UPI',
            'payment_screenshot' => $data['paymentScreenshot'] ?? null,
            'transaction_id' => $data['transactionId'] ?? null,
            'payment_status' => 'pending',
            'reservation_status' => 'pending',
        ]);

        return response()->json($reservation->load(['customer', 'restaurant', 'event', 'table']), 201);
    }

    public function getReservationsByRestaurant($restaurantId)
    {
        $restaurant = Restaurant::find($restaurantId) ?? Restaurant::where('user_id', $restaurantId)->first();
        $venueIds = [$restaurantId];
        if ($restaurant) {
            $venueIds[] = $restaurant->id;
            if ($restaurant->restaurant_name) {
                $sameNameIds = Restaurant::where('restaurant_name', $restaurant->restaurant_name)->pluck('id')->toArray();
                $venueIds = array_merge($venueIds, $sameNameIds);
            }
        }
        $venueIds = array_values(array_unique($venueIds));

        $reservations = Reservation::whereIn('restaurant_id', $venueIds)
            ->with(['customer:id,name,email', 'event:id,title,date,time', 'table:id,table_number,capacity,table_type'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reservations);
    }

    public function getCustomerReservations(Request $request)
    {
        return $this->getReservationsByCustomer($request);
    }

    public function getReservationsByCustomer(Request $request)
    {
        $reservations = Reservation::where('customer_id', $request->user()->id)
            ->with([
                'restaurant:id,restaurant_name,address,cover_image,upi_id,upi_qr_image,account_holder_name',
                'event:id,title,date,time,cover_image',
                'table:id,table_number,capacity,table_type'
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reservations);
    }

    public function updateReservationStatus(Request $request, $id)
    {
        $reservation = Reservation::find($id);
        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found'], 404);
        }

        if ($request->filled('status')) $reservation->reservation_status = $request->status;
        if ($request->filled('paymentStatus')) $reservation->payment_status = $request->paymentStatus;
        if ($request->filled('verificationNote')) $reservation->verification_note = $request->verificationNote;

        $reservation->approved_by = $request->user()->id;
        $reservation->approved_at = now();
        $reservation->save();

        return response()->json($reservation);
    }

    public function updateReservationScreenshot(Request $request, $id)
    {
        $reservation = Reservation::find($id);
        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found'], 404);
        }

        if ($request->filled('paymentScreenshot')) $reservation->payment_screenshot = $request->paymentScreenshot;
        if ($request->filled('transactionId')) $reservation->transaction_id = $request->transactionId;
        $reservation->payment_status = 'pending';
        $reservation->reservation_status = 'pending';
        $reservation->verification_note = null;
        $reservation->save();

        return response()->json($reservation);
    }

    public function getAttendeesByEvent($eventId)
    {
        $reservations = Reservation::where('event_id', $eventId)
            ->whereIn('reservation_status', ['pending', 'confirmed', 'completed'])
            ->with('customer:id,name,city,looking_for')
            ->get();

        $attendees = $reservations->pluck('customer')->filter()->unique('id')->values();
        return response()->json($attendees);
    }
}
