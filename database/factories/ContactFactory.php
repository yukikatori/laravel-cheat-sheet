<?php

namespace Database\Factories;

use App\Enums\GenderStatus;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'gender' => fake()->randomElement(GenderStatus::cases()),
            'email' => fake()->unique()->safeEmail(),
            'tel' => fake()->numerify('0##########'),
            'address' => fake()->address(),
            'building' => fake()->optional()->randomElement([
                'さくらマンション101号室',
                '青葉ビル3階',
                'ひまわりハイツ202号室',
            ]),
            'detail' => fake()->text(120),
        ];
    }
}
