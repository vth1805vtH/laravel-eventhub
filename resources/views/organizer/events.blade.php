@extends('layouts.app')
@section('title', 'Manage events')
@section('content')
<section class="section">
    <div class="container">
        <div class="eyebrow">THE HOST’S CORNER</div>
        <h1 class="page-title">Your events, your way. <span>✳</span></h1>
        <p class="page-lede">Make a little magic happen. Create an event or keep an eye on the ones you’re hosting.</p>

        <details class="create-event-panel" open>
            <summary><span class="create-plus">＋</span><span><strong>Bring a new event to life</strong><small>Share the when, where and why.</small></span><span class="summary-arrow">⌄</span></summary>
            <form method="post" enctype="multipart/form-data" action="{{ route('organizer.events.store') }}" class="event-form">
                @csrf
                @include('organizer.event-fields', ['event' => null])
                <button class="btn btn-purple">Publish event <span>→</span></button>
            </form>
        </details>

        <div class="section-heading manage-heading"><div><div class="eyebrow">WHAT’S ON YOUR CALENDAR</div><h2>Hosted events</h2></div><span class="muted">{{ $events->total() }} total</span></div>
        <div class="manage-list">
            @forelse($events as $event)
                <article class="manage-card">
                    <div class="manage-card-head">
                        <span class="manage-date"><b>{{ $event->starts_at->format('d') }}</b>{{ $event->starts_at->format('M') }}</span>
                        <span class="manage-title"><strong>{{ $event->title }}</strong><small>{{ $event->category->name }} · {{ $event->venue }}</small></span>
                        <span class="status-pill status-{{ $event->status }}">{{ ucfirst($event->status) }}</span>
                        <span class="manage-ticket">{{ $event->ticketTypes->sum('sold') }} / {{ $event->ticketTypes->sum('quantity') }} sold</span>
                        <a class="btn btn-light btn-sm booking-action" href="{{ route('organizer.events.bookings', $event) }}">View customer bookings <span>↗</span></a>
                    </div>
                    <details class="manage-edit">
                        <summary>Edit event details <span>⌄</span></summary>
                        <form method="post" enctype="multipart/form-data" action="{{ route('organizer.events.update', $event) }}" class="event-form">
                            @csrf
                            @method('PUT')
                            @include('organizer.event-fields', ['event' => $event])
                            <button class="btn btn-purple">Save changes <span>→</span></button>
                            <a href="{{ route('events.show', $event) }}" class="text-link">View public page ↗</a>
                        </form>
                        <div class="delete-form">
                            @if($event->bookings_count > 0 && ! $event->ends_at->isPast())
                                <button class="danger-link" type="button" disabled>Delete unavailable</button>
                                <span>Events with customer bookings can be deleted after they have ended.</span>
                            @else
                                <form method="post" action="{{ route('organizer.events.destroy', $event) }}" onsubmit="return confirm('{{ $event->bookings_count > 0 ? 'This past event will be archived and customer booking history will be kept. Continue?' : 'Delete this event?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-link danger-link">Delete event</button>
                                </form>
                                @if($event->bookings_count > 0)
                                    <span>Past events can be removed; customer booking history will be kept.</span>
                                @endif
                            @endif
                        </div>
                    </details>
                </article>
            @empty
                <div class="empty-state"><div class="empty-icon">✺</div><h3>Your stage is still empty.</h3><p>Use the form above to create your first event.</p></div>
            @endforelse
        </div>
        {{ $events->links() }}
    </div>
</section>
@push('scripts')
<script>
document.querySelectorAll('[data-image-input]').forEach((input) => input.addEventListener('change', () => {
    const preview = document.querySelector(input.dataset.preview);
    if (input.files?.[0] && preview) {
        preview.src = URL.createObjectURL(input.files[0]);
        preview.hidden = false;
    }
}));
document.querySelectorAll('[data-add-ticket]').forEach((button) => button.addEventListener('click', () => {
    const list = button.closest('.ticket-editor-wrap').querySelector('[data-ticket-list]');
    const index = Number(list.dataset.nextIndex);
    const template = document.querySelector('#ticket-row-template').innerHTML.replaceAll('__INDEX__', index);
    list.insertAdjacentHTML('beforeend', template);
    list.dataset.nextIndex = String(index + 1);
}));
</script>
@endpush
@endsection
