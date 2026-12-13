<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()->with(['event.category', 'items.ticketType', 'payment'])->latest()->paginate(8);

        return view('bookings.index', compact('bookings'));
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        $booking->load(['event.category', 'items.ticketType', 'payment']);

        return view('bookings.show', compact('booking'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->status === 'published' && $event->starts_at > now(), 404);
        $data = $request->validate(['tickets' => ['required', 'array', 'min:1'], 'tickets.*' => ['nullable', 'integer', 'min:0', 'max:10']]);
        $selection = collect($data['tickets'])->map(fn ($quantity, $id) => ['id' => (int) $id, 'quantity' => (int) $quantity])->filter(fn ($row) => $row['quantity'] > 0)->values();

        if ($selection->isEmpty()) {
            throw ValidationException::withMessages(['tickets' => 'Choose at least one ticket to continue.']);
        }

        $booking = DB::transaction(function () use ($event, $request, $selection): Booking {
            $ticketTypes = TicketType::query()->where('event_id', $event->id)->whereKey($selection->pluck('id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($ticketTypes->count() !== $selection->count()) {
                throw ValidationException::withMessages(['tickets' => 'One of the selected ticket types is no longer available.']);
            }

            $total = 0;
            foreach ($selection as $row) {
                $ticket = $ticketTypes->get($row['id']);
                $salesAreOpen = (! $ticket->sales_start || $ticket->sales_start <= now()) && (! $ticket->sales_end || $ticket->sales_end >= now());
                if (! $salesAreOpen || $ticket->available < $row['quantity']) {
                    throw ValidationException::withMessages(['tickets' => "{$ticket->name} does not have enough tickets available."]);
                }
                $total += $ticket->price_cents * $row['quantity'];
            }

            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'event_id' => $event->id,
                'reference' => 'EH-'.Str::upper(Str::random(10)),
                'status' => 'confirmed',
                'total_cents' => $total,
            ]);

            foreach ($selection as $row) {
                $ticket = $ticketTypes->get($row['id']);
                for ($ticketNumber = 0; $ticketNumber < $row['quantity']; $ticketNumber++) {
                    $booking->items()->create([
                        'ticket_type_id' => $ticket->id,
                        'quantity' => 1,
                        'unit_price_cents' => $ticket->price_cents,
                        'ticket_code' => Str::uuid()->toString(),
                    ]);
                }
                $ticket->increment('sold', $row['quantity']);
            }

            $booking->payment()->create([
                'method' => 'demo',
                'status' => 'paid',
                'amount_cents' => $total,
                'transaction_reference' => 'DEMO-'.Str::upper(Str::random(12)),
                'paid_at' => now(),
            ]);

            return $booking;
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Your demo checkout is complete. Your tickets are ready.');
    }

    public function cancelByAdmin(Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->with('items')->firstOrFail();
            if ($booking->status === 'cancelled') {
                return;
            }
            foreach ($booking->items as $item) {
                TicketType::query()->whereKey($item->ticket_type_id)->decrement('sold', $item->quantity);
            }
            $booking->update(['status' => 'cancelled']);
            $booking->payment()->update(['status' => 'refunded']);
        });

        return back()->with('success', 'Booking cancelled and ticket inventory released.');
    }
}
