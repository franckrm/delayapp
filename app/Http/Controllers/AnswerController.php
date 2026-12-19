<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AnswerController extends Controller
{
    /** Registra a tentativa e só então revela gabarito e comentário. */
    public function __invoke(Request $request, Question $question): JsonResponse
    {
        Gate::authorize('view', $question);

        $validated = $request->validate(['alternative_id' => ['required', 'integer']]);

        $chosen = $question->alternatives->find($validated['alternative_id'])
            ?? throw ValidationException::withMessages(['alternative_id' => 'Esta alternativa não pertence à questão.']);

        $question->answers()->create([
            'user_id' => $request->user()->id,
            'alternative_id' => $chosen->id,
            'is_correct' => $chosen->is_correct,
        ]);

        return response()->json([
            'is_correct' => $chosen->is_correct,
            'correct_alternative_id' => $question->alternatives->firstWhere('is_correct', true)?->id,
            'explanation' => $question->explanation,
        ]);
    }
}
