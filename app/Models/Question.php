<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /** `user_id` e `status` ficam de fora: só o servidor os define. */
    protected $fillable = [
        'subject_id',
        'exam_board_id',
        'organization',
        'year',
        'difficulty',
        'statement',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'status' => QuestionStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<ExamBoard, $this> */
    public function examBoard(): BelongsTo
    {
        return $this->belongsTo(ExamBoard::class);
    }

    /** @return HasMany<Alternative, $this> */
    public function alternatives(): HasMany
    {
        return $this->hasMany(Alternative::class)->orderBy('position');
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * @param  Builder<Question>  $query
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn (Builder $q, string $term) => $q
                ->whereLike('statement', '%'.addcslashes($term, '%_\\').'%'))
            ->when($filters['subject'] ?? null, fn (Builder $q, $id) => $q->where('subject_id', $id))
            ->when($filters['board'] ?? null, fn (Builder $q, $id) => $q->where('exam_board_id', $id))
            ->when($filters['year'] ?? null, fn (Builder $q, $year) => $q->where('year', $year))
            ->when($filters['difficulty'] ?? null, fn (Builder $q, $level) => $q->where('difficulty', $level))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status));
    }

    /**
     * Filtra pelo desempenho do usuário, considerando a última tentativa.
     *
     * @param  Builder<Question>  $query
     */
    #[Scope]
    protected function withProgress(Builder $query, User $user, ?string $progress): void
    {
        match ($progress) {
            'unanswered' => $query->whereDoesntHave('answers', fn (Builder $q) => $q->where('user_id', $user->id)),
            'correct', 'wrong' => $query->whereIn('id', Answer::query()
                ->select('question_id')
                ->latestAttemptsOf($user)
                ->where('is_correct', $progress === 'correct')),
            default => null,
        };
    }

    /**
     * Adiciona `last_is_correct`: resultado da última tentativa, ou null.
     *
     * @param  Builder<Question>  $query
     */
    #[Scope]
    protected function withLastResultOf(Builder $query, User $user): void
    {
        $query->addSelect(['last_is_correct' => Answer::query()
            ->select('is_correct')
            ->whereColumn('question_id', 'questions.id')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(1),
        ])->withCasts(['last_is_correct' => 'boolean']);
    }
}
