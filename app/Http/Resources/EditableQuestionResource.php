<?php

namespace App\Http\Resources;

use App\Models\Alternative;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representação para o formulário de edição: inclui o gabarito.
 *
 * @mixin Question
 */
class EditableQuestionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...$this->only([
                'id', 'subject_id', 'exam_board_id', 'organization', 'year',
                'difficulty', 'status', 'statement', 'explanation',
            ]),
            'alternatives' => $this->alternatives
                ->map(fn (Alternative $alternative) => $alternative->only(['id', 'text', 'is_correct'])),
        ];
    }
}
