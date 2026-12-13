<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organizer = User::where('email', 'organizer@eventhub.test')->firstOrFail();
        $samples = [
            ['Phnom Penh Soundscape', 'music', 'Koh Pich Riverside', 'Local artists, live bands, and the best of Cambodia’s independent music scene.', 12, 1800, 320],
            ['Mekong Future Forum', 'technology', 'Factory Phnom Penh', 'A full day bringing builders, founders, and curious minds together to explore what comes next.', 20, 2500, 180],
            ['Sunday Table: Khmer Edition', 'food-drink', 'Bassac Lane', 'A long-table celebration of Cambodian ingredients, family recipes, and the people behind the plate.', 27, 1200, 90],
            ['Creative City Sessions', 'arts-culture', 'Bophana Center', 'An evening of film, photography, and honest conversation with Phnom Penh’s creative community.', 35, 1500, 140],
            ['Founders & Friends', 'business', 'Rosewood Phnom Penh', 'Good ideas grow through good conversations. Meet the people shaping tomorrow’s businesses.', 42, 3000, 110],
            ['Sunrise Flow by the River', 'wellness', 'Riverside promenade', 'A gentle morning movement session with a fresh breakfast and a little room to reset.', 50, 1000, 75],
        ];

        foreach ($samples as [$title, $categorySlug, $venue, $description, $days, $price, $capacity]) {
            $slug = Str::slug($title).'-demo';
            $event = Event::firstOrCreate(['slug' => $slug], [
                'user_id' => $organizer->id, 'category_id' => Category::where('slug', $categorySlug)->value('id'),
                'title' => $title, 'venue' => $venue, 'city' => 'Phnom Penh', 'description' => $description,
                'starts_at' => now()->addDays($days)->setTime(18, 30), 'ends_at' => now()->addDays($days)->setTime(22, 0), 'status' => 'published',
            ]);
            $event->ticketTypes()->firstOrCreate(['name' => 'General admission'], ['price_cents' => $price, 'quantity' => $capacity, 'description' => 'One entry ticket. All the good stuff included.']);
            $event->ticketTypes()->firstOrCreate(['name' => 'Early bird'], ['price_cents' => (int) ($price * 0.75), 'quantity' => max(10, (int) ($capacity * 0.2)), 'description' => 'A little thank-you for planning ahead.']);
        }
    }
}
