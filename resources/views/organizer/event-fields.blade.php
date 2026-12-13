<div class="form-grid">
    <label class="field-label span-two">Event name<input class="field" name="title" value="{{ old('title', $event?->title) }}" placeholder="Give this gathering a name" required></label>
    <label class="field-label">Category<select class="field" name="category_id" required><option value="">Choose a mood</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $event?->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label class="field-label">Status<select class="field" name="status"><option value="published" @selected(old('status', $event?->status ?? 'published') === 'published')>Published</option><option value="draft" @selected(old('status', $event?->status) === 'draft')>Draft</option><option value="cancelled" @selected(old('status', $event?->status) === 'cancelled')>Cancelled</option></select></label>
    <label class="field-label">Venue<input class="field" name="venue" value="{{ old('venue', $event?->venue) }}" placeholder="Where it’s happening" required></label>
    <label class="field-label">City<input class="field" name="city" value="{{ old('city', $event?->city ?? 'Phnom Penh') }}" required></label>
    <label class="field-label">Starts<input class="field" type="datetime-local" name="starts_at" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" required></label>
    <label class="field-label">Ends<input class="field" type="datetime-local" name="ends_at" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}" required></label>
    <label class="field-label span-two">Tell people what to expect<textarea class="field" name="description" rows="3" required>{{ old('description', $event?->description) }}</textarea></label>
</div>
<div class="image-upload-card">
    <div><strong>Give your event a cover image</strong><small>JPG, PNG or WebP · up to 5 MB · landscape images look best</small><input class="field" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input data-preview="#event-image-preview-{{ $event?->id ?? 'new' }}"></div>
    @if($event?->image_path)<img class="upload-preview" id="event-image-preview-{{ $event->id }}" src="{{ asset('uploads/'.$event->image_path) }}" alt="Current event cover">@else<img class="upload-preview" id="event-image-preview-{{ $event?->id ?? 'new' }}" alt="Selected event cover" hidden>@endif
</div>
<div class="form-subheading"><strong>Tickets & capacity</strong><span>Amounts in USD · set a sales end to limit early-bird offers</span></div>
<div class="ticket-editor-wrap"><div class="ticket-editor" data-ticket-list data-next-index="{{ $event ? $event->ticketTypes->count() : 2 }}">
    @if($event)
        @foreach($event->ticketTypes as $ticket)
            <div class="ticket-editor-row">
                <input type="hidden" name="tickets[{{ $loop->index }}][id]" value="{{ $ticket->id }}">
                <label class="field-label">Ticket name<input class="field" name="tickets[{{ $loop->index }}][name]" value="{{ old("tickets.$loop->index.name", $ticket->name) }}" required></label>
                <label class="field-label">Price ($)<input class="field" type="number" min="0" step="0.01" name="tickets[{{ $loop->index }}][price]" value="{{ old("tickets.$loop->index.price", number_format($ticket->price_cents / 100, 2, '.', '')) }}" required></label>
                <label class="field-label">Capacity<input class="field" type="number" min="{{ max(1, $ticket->sold) }}" name="tickets[{{ $loop->index }}][quantity]" value="{{ old("tickets.$loop->index.quantity", $ticket->quantity) }}" required></label>
                <label class="field-label">Sales start<input class="field" type="datetime-local" name="tickets[{{ $loop->index }}][sales_start]" value="{{ old("tickets.$loop->index.sales_start", $ticket->sales_start?->format('Y-m-d\TH:i')) }}"></label>
                <label class="field-label">Sales end<input class="field" type="datetime-local" name="tickets[{{ $loop->index }}][sales_end]" value="{{ old("tickets.$loop->index.sales_end", $ticket->sales_end?->format('Y-m-d\TH:i')) }}"></label>
                <label class="field-label span-two">Short note<input class="field" name="tickets[{{ $loop->index }}][description]" value="{{ old("tickets.$loop->index.description", $ticket->description) }}" placeholder="What does this ticket include?"></label>
            </div>
        @endforeach
    @else
        <div class="ticket-editor-row">
            <label class="field-label">Ticket name<input class="field" name="tickets[0][name]" value="General admission" required></label><label class="field-label">Price ($)<input class="field" type="number" min="0" step="0.01" name="tickets[0][price]" value="15.00" required></label><label class="field-label">Capacity<input class="field" type="number" min="1" name="tickets[0][quantity]" value="100" required></label>
            <label class="field-label">Sales start<input class="field" type="datetime-local" name="tickets[0][sales_start]"></label><label class="field-label">Sales end<input class="field" type="datetime-local" name="tickets[0][sales_end]"></label><label class="field-label span-two">Short note<input class="field" name="tickets[0][description]" placeholder="What does this ticket include?"></label>
        </div>
        <div class="ticket-editor-row early-bird-row">
            <label class="field-label">Ticket name<input class="field" name="tickets[1][name]" value="Early bird" required></label><label class="field-label">Early-bird price ($)<input class="field" type="number" min="0" step="0.01" name="tickets[1][price]" value="12.00" required></label><label class="field-label">Early-bird capacity<input class="field" type="number" min="1" name="tickets[1][quantity]" value="25" required></label>
            <label class="field-label">Offer starts<input class="field" type="datetime-local" name="tickets[1][sales_start]"></label><label class="field-label">Offer ends<input class="field" type="datetime-local" name="tickets[1][sales_end]"></label><label class="field-label span-two">Offer details<input class="field" name="tickets[1][description]" value="Save when you book early."></label>
        </div>
    @endif
</div><button type="button" class="text-link add-ticket-button" data-add-ticket>＋ Add ticket type</button></div>
<template id="ticket-row-template"><div class="ticket-editor-row"><label class="field-label">Ticket name<input class="field" name="tickets[__INDEX__][name]" value="New ticket type" required></label><label class="field-label">Price ($)<input class="field" type="number" min="0" step="0.01" name="tickets[__INDEX__][price]" value="15.00" required></label><label class="field-label">Capacity<input class="field" type="number" min="1" name="tickets[__INDEX__][quantity]" value="50" required></label><label class="field-label">Sales start<input class="field" type="datetime-local" name="tickets[__INDEX__][sales_start]"></label><label class="field-label">Sales end<input class="field" type="datetime-local" name="tickets[__INDEX__][sales_end]"></label><label class="field-label span-two">Short note<input class="field" name="tickets[__INDEX__][description]" placeholder="What does this ticket include?"></label></div></template>
