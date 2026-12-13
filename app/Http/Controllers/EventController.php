<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::query()
            ->with(['category', 'ticketTypes'])
            ->where('status', 'published')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('venue', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->when($request->filled('category'), fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $request->string('category'))))
            ->latest('created_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', ['events' => $events, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'published', 404);
        $event->load(['category', 'organizer', 'ticketTypes' => fn ($query) => $query->orderBy('price_cents')]);

        return view('events.show', compact('event'));
    }

    public function manage(Request $request): View
    {
        $events = Event::query()->with(['category', 'ticketTypes'])->withCount('bookings')->when(
            $request->user()->role !== 'admin',
            fn ($query) => $query->where('user_id', $request->user()->id),
        )->latest()->paginate(10);

        return view('organizer.events', ['events' => $events, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    public function bookings(Request $request, Event $event): View
    {
        $this->authorizeEvent($request, $event);
        $event->load('category');
        $bookings = $event->bookings()
            ->with(['customer', 'items.ticketType', 'payment'])
            ->latest()
            ->paginate(20);

        return view('organizer.bookings', [
            'event' => $event,
            'bookings' => $bookings,
            'bookingCount' => $event->bookings()->where('status', 'confirmed')->count(),
            'ticketCount' => $event->ticketTypes()->sum('sold'),
            'revenueCents' => $event->bookings()->where('status', 'confirmed')->sum('total_cents'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedEvent($request);

        DB::transaction(function () use ($request, $data): void {
            $imagePath = $data['image']?->storePublicly('events', 'event_images');
            $event = Event::create($data['event'] + [
                'user_id' => $request->user()->id,
                'slug' => Str::slug($data['event']['title']).'-'.Str::lower(Str::random(6)),
                'image_path' => $imagePath,
            ]);
            foreach ($data['tickets'] as $ticket) {
                $event->ticketTypes()->create($ticket);
            }
        });

        return back()->with('success', 'Your event is live on EventHub.');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $data = $this->validatedEvent($request, $event);
        $oldImagePath = $event->image_path;

        DB::transaction(function () use ($event, $data): void {
            if ($data['image']) {
                $data['event']['image_path'] = $data['image']->storePublicly('events', 'event_images');
            }
            $event->update($data['event']);
            foreach ($data['tickets'] as $ticket) {
                if (isset($ticket['id'])) {
                    $existing = $event->ticketTypes()->findOrFail($ticket['id']);
                    if ($ticket['quantity'] < $existing->sold) {
                        throw ValidationException::withMessages(['tickets' => 'Ticket capacity cannot be lower than tickets already sold.']);
                    }
                    $existing->update(collect($ticket)->except('id')->all());
                } else {
                    $event->ticketTypes()->create($ticket);
                }
            }
        });

        if ($data['image'] && $oldImagePath) {
            Storage::disk('event_images')->delete($oldImagePath);
        }

        return back()->with('success', 'Event details have been updated.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $hasBookings = $event->bookings()->exists();
        $hasEnded = $event->ends_at->isPast();

        if ($hasBookings && ! $hasEnded) {
            return back()->withErrors(['event' => 'Events with customer bookings can be deleted after they have ended.']);
        }
        if ($event->image_path) {
            Storage::disk('event_images')->delete($event->image_path);
        }
        if ($hasBookings) {
            $event->delete();
        } else {
            $event->forceDelete();
        }

        return back()->with('success', $hasBookings
            ? 'The event was archived. Customer booking history has been kept.'
            : 'The event was deleted.');
    }

    private function validatedEvent(Request $request, ?Event $event = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'exists:categories,id'],
            'venue' => ['required', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:6000'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', 'in:draft,published,cancelled'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'tickets' => ['required', 'array', 'min:1'],
            'tickets.*.id' => ['nullable', 'integer'],
            'tickets.*.name' => ['required', 'string', 'max:80'],
            'tickets.*.description' => ['nullable', 'string', 'max:500'],
            'tickets.*.price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'tickets.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'tickets.*.sales_start' => ['nullable', 'date'],
            'tickets.*.sales_end' => ['nullable', 'date'],
        ]);

        $tickets = collect($data['tickets'])->map(function (array $ticket) use ($event): array {
            if (isset($ticket['id'])) {
                abort_unless($event && $event->ticketTypes()->whereKey($ticket['id'])->exists(), 422);
            }

            return array_filter([
                'id' => $ticket['id'] ?? null,
                'name' => $ticket['name'],
                'description' => $ticket['description'] ?? null,
                'price_cents' => (int) round((float) $ticket['price'] * 100),
                'quantity' => (int) $ticket['quantity'],
                'sales_start' => $ticket['sales_start'] ?? null,
                'sales_end' => $ticket['sales_end'] ?? null,
            ], fn ($value, $key) => $key === 'id' || $value !== null, ARRAY_FILTER_USE_BOTH);
        })->all();

        unset($data['tickets']);
        $image = $data['image'] ?? null;
        unset($data['image']);
        if ($event) {
            if ($event->ticketTypes()->whereHas('bookingItems')->exists() && (int) $data['category_id'] !== (int) $event->category_id) {
                throw ValidationException::withMessages(['category_id' => 'The category cannot change after tickets are booked.']);
            }
            $data['slug'] = $event->slug;
        }

        return ['event' => $data, 'tickets' => $tickets, 'image' => $image];
    }

    private function authorizeEvent(Request $request, Event $event): void
    {
        abort_unless($request->user()->role === 'admin' || $event->user_id === $request->user()->id, 403);
    }
}
