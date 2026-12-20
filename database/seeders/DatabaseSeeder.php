<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Safe to run more than once - existing rows are never duplicated or overwritten.
     *   php artisan db:seed
     */
    public function run(): void
    {
        $this->call([
            PortalBaseSeeder::class,    // users, categories, sub-categories, divisions, tags
            NewsSeeder::class,          // 30 dummy news (+ generated placeholder images)
            PortalExtrasSeeder::class,  // comments, messages, activity, ads, polls, videos
        ]);
    }
}
