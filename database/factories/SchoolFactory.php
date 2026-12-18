<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'SMA ' . fake()->unique()->city(),
            'code' => strtolower(fake()->unique()->bothify('sch###??')),
            'level' => 'sma',
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'active']);
    }
}