<?php

namespace Database\Factories;

use App\Models\SocialProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SocialProfile> */
class SocialProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'anyam_id' => fake()->uuid(),
            'name' => fake()->name(),
        ];
    }
}
