<?php

namespace App\Actions;

use App\Models\Question;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveQuestion
{
    /**
     * Salva a questão e sincroniza suas alternativas.
     *
     * Alternativas existentes são atualizadas no lugar para preservar o
     * histórico de respostas. Se o gabarito mudar, as respostas são recorrigidas.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Question $question, array $data): Question
    {
        return DB::transaction(function () use ($question, $data) {
            $question->fill(Arr::only($data, $question->getFillable()))->save();

            $keptIds = array_filter(array_column($data['alternatives'], 'id'));
            $question->alternatives()->whereNotIn('id', $keptIds)->delete();

            // O índice único parcial só admite um gabarito por vez.
            $question->alternatives()->update(['is_correct' => false]);

            foreach (array_values($data['alternatives']) as $position => $alternative) {
                $attributes = [
                    'position' => $position,
                    'text' => $alternative['text'],
                    'is_correct' => $position === (int) $data['correct'],
                ];

                empty($alternative['id'])
                    ? $question->alternatives()->create($attributes)
                    : $question->alternatives()->whereKey($alternative['id'])->update($attributes);
            }

            if (! $question->wasRecentlyCreated) {
                $correctId = $question->alternatives()->where('is_correct', true)->value('id');
                $question->answers()->update(['is_correct' => DB::raw('alternative_id = '.(int) $correctId)]);
            }

            return $question;
        });
    }
}
