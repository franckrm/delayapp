<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'question_id', 'alternative_id', 'is_correct'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Mantém apenas a tentativa mais recente do usuário em cada questão.
     *
     * @param  Builder<Answer>  $query
     */
    #[Scope]
    protected function latestAttemptsOf(Builder $query, User $user): void
    {
        $query->where('answers.user_id', $user->id)
            ->whereNotExists(fn ($newer) => $newer
                ->selectRaw('1')
                ->from('answers as newer')
                ->whereColumn('newer.user_id', 'answers.user_id')
                ->whereColumn('newer.question_id', 'answers.question_id')
                ->whereColumn('newer.id', '>', 'answers.id'));
    }
}
