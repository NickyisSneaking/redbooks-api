<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Librarian',
            'email' => 'librarian@books.com',
            'role' => 'librarian',
        ]);

          User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@books.com',
            'role' => 'user',
        ]);

        Book::factory(20)->create();
    }
}
