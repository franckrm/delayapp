<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionFilterRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'integer'],
            'board' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'progress' => ['nullable', Rule::in(['unanswered', 'correct', 'wrong'])],
            'source' => ['nullable', Rule::in(['mine'])],
        ];
    }
}
