<?php

namespace App\Http\Resources;

use App\Models\Alternative;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representação para quem vai responder: nunca inclui gabarito ou comentário.
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'statement' => $this->statement,
            'organization' => $this->organization,
            'year' => $this->year,
            'difficulty' => $this->difficulty,
            'status' => $this->status,
            'subject' => $this->subject->name,
            'exam_board' => $this->examBoard?->name,
            'author' => $this->whenLoaded('author', fn () => $this->author?->name),
            'last_is_correct' => $this->whenHas('last_is_correct'),
            'alternatives' => $this->whenLoaded('alternatives', fn () => $this->alternatives
                ->map(fn (Alternative $alternative) => $alternative->only(['id', 'text']))),
        ];
    }
}
