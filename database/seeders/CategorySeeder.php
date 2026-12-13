<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([['music', 'Music', '♫'], ['technology', 'Technology', '⌘'], ['business', 'Business', '↗'], ['arts-culture', 'Arts & Culture', '✺'], ['food-drink', 'Food & Drink', '♨'], ['wellness', 'Wellness', '☼']] as [$slug, $name, $icon]) {
            Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'icon' => $icon]);
        }
    }
}
