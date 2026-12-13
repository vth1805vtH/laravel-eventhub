<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CategorySeeder::class);
        User::updateOrCreate(['email' => 'admin@eventhub.test'], ['name' => 'EventHub Admin', 'role' => 'admin', 'password' => Hash::make('EventHub2026!')]);
        User::updateOrCreate(['email' => 'organizer@eventhub.test'], ['name' => 'Sokha Chan', 'role' => 'organizer', 'password' => Hash::make('EventHub2026!')]);
        User::updateOrCreate(['email' => 'guest@eventhub.test'], ['name' => 'Dara Kim', 'role' => 'customer', 'password' => Hash::make('EventHub2026!')]);
        $this->call(EventSeeder::class);
    }
}
