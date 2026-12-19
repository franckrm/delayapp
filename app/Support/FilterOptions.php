<?php

namespace App\Support;

use App\Models\ExamBoard;
use App\Models\Subject;
use Illuminate\Support\Facades\Cache;

/**
 * Listas de disciplinas e bancas usadas em todo filtro e formulário.
 * Mudam raramente, então ficam em cache até alguém alterá-las.
 */
class FilterOptions
{
    private const CACHE_KEY = 'filter-options';

    /** @return array{subjects: list<array{id: int, name: string}>, examBoards: list<array{id: int, name: string}>} */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => [
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'examBoards' => ExamBoard::query()->orderBy('name')->get(['id', 'name'])->toArray(),
        ]);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
