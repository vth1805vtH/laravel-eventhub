@extends('layouts.app')
@section('title', 'Admin overview')
@section('content')
<section class="section">
    <div class="container">
        <div class="eyebrow">THE BACKSTAGE VIEW</div>
        <h1 class="page-title">EventHub overview <span>✳</span></h1>
        <p class="page-lede">A pulse check on the people, plans and tickets moving through the platform.</p>
        <div class="stats-grid">
            <div class="stat-card"><span>COMMUNITY</span><strong>{{ $usersCount }}</strong><small>Member accounts</small></div>
            <div class="stat-card"><span>EVENTS</span><strong>{{ $eventsCount }}</strong><small>Across all categories</small></div>
            <div class="stat-card"><span>BOOKINGS</span><strong>{{ $bookingsCount }}</strong><small>Including cancelled</small></div>
            <div class="stat-card"><span>DEMO REVENUE</span><strong>${{ number_format($revenueCents / 100, 2) }}</strong><small>Recorded test checkouts</small></div>
        </div>

        <section class="admin-category-panel">
            <div class="section-heading"><div><div class="eyebrow">KEEP THINGS ORGANIZED</div><h2>Event categories</h2></div><span class="muted">{{ $categories->count() }} categories</span></div>
            <p class="category-help">Create categories that organizers can select for new events.</p>
            <form class="admin-category-form" method="post" action="{{ route('admin.categories.store') }}">
                @csrf
                <label class="field-label">Category name<input class="field" name="name" maxlength="60" value="{{ old('name') }}" placeholder="e.g. Sports & Outdoors" required></label>
                <label class="field-label">Icon or emoji<input class="field category-icon-input" name="icon" maxlength="12" value="{{ old('icon') }}" placeholder="✦"></label>
                <button class="btn btn-purple">Add category <span>＋</span></button>
            </form>
            <div class="admin-category-list">
                @foreach($categories as $category)
                    <span class="admin-category-chip"><b>{{ $category->icon }}</b><span>{{ $category->name }}<small>{{ $category->events_count }} events</small></span></span>
                @endforeach
            </div>
        </section>

        <div class="section-heading"><div><div class="eyebrow">PEOPLE FIRST</div><h2>Member accounts</h2></div><a class="btn btn-light" href="{{ route('organizer.events') }}">Manage events ↗</a></div>
        <p class="category-help">Removing a member disables their login and anonymizes their details. Existing event and booking records stay available.</p>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>MEMBER</th><th>JOINED</th><th>ACCESS ROLE</th><th>MANAGE ACCOUNT</th></tr></thead><tbody>
            @foreach($users as $member)
                <tr><td><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></td><td>{{ $member->created_at->format('M j, Y') }}</td><td><span class="status-pill">{{ ucfirst($member->role) }}</span></td><td>@if(auth()->id() !== $member->id)<div class="admin-member-actions"><form class="role-form" method="post" action="{{ route('admin.users.role', $member) }}">@csrf @method('PATCH')<select name="role" class="field field-small"><option value="customer" @selected($member->role === 'customer')>Customer</option><option value="organizer" @selected($member->role === 'organizer')>Organizer</option><option value="admin" @selected($member->role === 'admin')>Admin</option></select><button class="btn btn-light btn-sm">Update</button></form><form method="post" action="{{ route('admin.users.destroy', $member) }}" onsubmit="return confirm('Remove this member’s account? Their login will be disabled and their details anonymized.')">@csrf @method('DELETE')<button class="text-link danger-link">Remove account</button></form></div>@else<span class="muted">You</span>@endif</td></tr>
            @endforeach
        </tbody></table></div>

        <div class="section-heading manage-heading"><div><div class="eyebrow">THE LATEST</div><h2>Recent bookings</h2></div></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>REFERENCE</th><th>CUSTOMER</th><th>EVENT</th><th>TOTAL</th><th>STATUS</th><th>CONTROL</th></tr></thead><tbody>
            @foreach($bookings as $booking)
                <tr><td><strong>{{ $booking->reference }}</strong></td><td>{{ $booking->customer->name }}<small>{{ $booking->customer->email }}</small></td><td>{{ $booking->event->title }}</td><td>${{ number_format($booking->total_cents / 100, 2) }}</td><td><span class="status-pill status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td><td>@if($booking->status !== 'cancelled')<form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking and release its tickets?')">@csrf @method('PATCH')<button class="text-link danger-link">Cancel booking</button></form>@else<span class="muted">—</span>@endif</td></tr>
            @endforeach
        </tbody></table></div>
    </div>
</section>
@endsection
