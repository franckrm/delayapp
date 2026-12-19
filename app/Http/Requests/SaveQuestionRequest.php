<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $question = $this->question();

        return $question === null || $this->user()->can('update', $question);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_board_id' => ['nullable', 'integer', 'exists:exam_boards,id'],
            'organization' => ['nullable', 'string', 'max:160'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'statement' => ['required', 'string', 'min:5', 'max:10000'],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'alternatives' => ['required', 'array', 'list', 'min:2', 'max:5'],
            'alternatives.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('alternatives', 'id')->where('question_id', $this->question()?->id),
            ],
            'alternatives.*.text' => ['required', 'string', 'max:2000'],
            'correct' => ['required', 'integer', 'min:0', 'max:'.max(0, count((array) $this->input('alternatives')) - 1)],
            'submit_for_review' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'subject_id' => 'disciplina',
            'exam_board_id' => 'banca',
            'organization' => 'órgão',
            'year' => 'ano',
            'difficulty' => 'dificuldade',
            'statement' => 'enunciado',
            'explanation' => 'comentário',
            'alternatives' => 'alternativas',
            'alternatives.*.text' => 'texto da alternativa',
            'correct' => 'alternativa correta',
        ];
    }

    private function question(): ?Question
    {
        return $this->route('question');
    }
}
