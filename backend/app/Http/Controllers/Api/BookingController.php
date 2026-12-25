<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function createBooking(Request $request)
    {
        $request->validate([
            'eventId' => 'required',
            'seats' => 'required|integer|min:1'
        ]);

        $event = Event::find($request->eventId);
        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $seats = (int)$request->seats;
        if ($event->total_seats && ($event->booked_seats + $seats) > $event->total_seats) {
            return response()->json(['message' => 'Not enough seats available'], 400);
        }

        $totalAmount = ($event->ticket_price ?? 0) * $seats;

        $booking = Booking::create([
            'event_id' => $event->id,
            'customer_id' => $request->user()->id,
            'seats' => $seats,
            'total_amount' => $totalAmount,
            'booking_status' => 'confirmed',
            'payment_status' => 'completed',
        ]);

        $event->booked_seats += $seats;
        $event->save();

        return response()->json($booking->load('event'), 201);
    }

    public function getBookingById(Request $request, $id)
    {
        $booking = Booking::with('event')->find($id);
        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if ($booking->customer_id != $request->user()->id) {
            return response()->json(['message' => 'Not authorized to view this booking'], 403);
        }

        return response()->json($booking);
    }

    public function getUserBookings(Request $request)
    {
        $bookings = Booking::with('event')->where('customer_id', $request->user()->id)->get();
        return response()->json($bookings);
    }
}
