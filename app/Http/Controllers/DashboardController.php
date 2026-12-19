<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // Adiado: a página aparece na hora e os números chegam em seguida.
        return Inertia::render('dashboard', [
            'stats' => Inertia::defer(fn () => $this->stats($user)),
        ]);
    }

    /** @return array<string, mixed> */
    private function stats(User $user): array
    {
        $totals = $user->answers()->toBase()
            ->selectRaw('count(*) as attempts')
            ->selectRaw('count(*) filter (where is_correct) as correct')
            ->selectRaw('count(distinct question_id) as questions')
            ->selectRaw('count(*) filter (where created_at >= ?) as last_week', [now()->subWeek()])
            ->first();

        $subjects = $user->answers()->toBase()
            ->join('questions', 'questions.id', '=', 'answers.question_id')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->groupBy('subjects.id', 'subjects.name')
            ->orderByDesc('attempts')
            ->selectRaw('subjects.id, subjects.name, count(*) as attempts')
            ->selectRaw('count(*) filter (where answers.is_correct) as correct')
            ->get();

        return ['totals' => $totals, 'subjects' => $subjects];
    }
}
