<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'organizer' => redirect()->route('organizer.events'),
            default => view('dashboard', [
                'upcomingEvents' => Event::query()->where('status', 'published')->where('starts_at', '>=', now())->count(),
                'myBookings' => $request->user()->bookings()->count(),
                'nextBooking' => $request->user()->bookings()->with('event')->whereHas('event', fn ($query) => $query->where('starts_at', '>=', now()))->latest()->first(),
            ]),
        };
    }

    public function admin(): View
    {
        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'eventsCount' => Event::count(),
            'bookingsCount' => Booking::count(),
            'revenueCents' => Booking::where('status', 'confirmed')->sum('total_cents'),
            'recentBookings' => Booking::with(['customer', 'event'])->latest()->limit(8)->get(),
            'recentEvents' => Event::with(['organizer', 'category'])->latest()->limit(6)->get(),
            'users' => User::query()->latest()->limit(30)->get(),
            'bookings' => Booking::with(['customer', 'event'])->latest()->limit(20)->get(),
            'categories' => Category::withCount('events')->orderBy('name')->get(),
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'You cannot change your own account role.');
        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'organizer', 'customer'])]]);
        $user->update($data);

        return back()->with('success', 'Account access updated.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['member' => 'You cannot remove the account you are currently using.']);
        }

        if ($user->role === 'admin' && User::query()->where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['member' => 'The last admin account cannot be removed. Add another admin first.']);
        }

        $user->forceFill([
            'name' => 'Former EventHub member',
            'email' => 'removed-user-'.$user->id.'@deleted.invalid',
            'password' => Str::random(48),
            'email_verified_at' => null,
            'remember_token' => null,
        ])->save();
        $user->delete();

        return back()->with('success', 'Account removed. Historical events and bookings have been retained with the member’s details anonymized.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'],
            'icon' => ['nullable', 'string', 'max:12'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'category-'.Str::lower(Str::random(6));
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'icon' => filled($data['icon'] ?? null) ? $data['icon'] : '✦',
        ]);

        return back()->with('success', 'Category created. It is now available when organizers create events.');
    }
}
