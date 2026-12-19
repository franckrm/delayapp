<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Question> */
class QuestionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject_id' => Subject::factory(),
            'difficulty' => Difficulty::Medium,
            'status' => QuestionStatus::Published,
            'statement' => fake()->sentence(12),
            'explanation' => 'Comentário do gabarito.',
        ];
    }

    public function status(QuestionStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    /** Três alternativas; a segunda (B) é a correta. */
    public function configure(): static
    {
        return $this->afterCreating(fn (Question $question) => $question->alternatives()->createMany([
            ['position' => 0, 'text' => 'Alternativa A', 'is_correct' => false],
            ['position' => 1, 'text' => 'Alternativa B', 'is_correct' => true],
            ['position' => 2, 'text' => 'Alternativa C', 'is_correct' => false],
        ]));
    }
}
