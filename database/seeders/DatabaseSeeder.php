<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Elektronik',
            'Pakaian',
            'Makanan',
            'Buku',
            'Olahraga',
        ];

        foreach ($categories as $categoryName) {
            Category::factory()->create([
                'name' => $categoryName,
            ]);
        }

        $categoryIds = Category::query()
            ->whereIn('name', $categories)
            ->pluck('id');

        Product::factory()
            ->count(30)
            ->sequence(fn () => [
                'category_id' => $categoryIds->random(),
            ])
            ->create();

        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'email_verified_at' => now(),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
            ]
        );

        $admin->forceFill(['role' => 'admin'])->save();
    }
}
