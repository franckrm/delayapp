<?php

namespace Database\Factories;

use App\Models\ExamBoard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamBoard> */
class ExamBoardFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Banca '.fake()->unique()->numberBetween(1, 1_000_000)];
    }
}
