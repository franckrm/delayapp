<?php

namespace App\Http\Controllers;

use App\Enums\QuestionStatus;
use App\Http\Requests\QuestionFilterRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Support\FilterOptions;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class QuestionBankController extends Controller
{
    public function __invoke(QuestionFilterRequest $request): Response
    {
        $user = $request->user();
        $filters = $request->validated();

        return Inertia::render('questions/index', [
            'questions' => fn () => QuestionResource::collection(Question::query()
                ->select('questions.*')
                ->withLastResultOf($user)
                ->with(['subject:id,name', 'examBoard:id,name', 'alternatives'])
                ->when(
                    ($filters['source'] ?? null) === 'mine',
                    fn (Builder $query) => $query->where('user_id', $user->id),
                    fn (Builder $query) => $query->where('status', QuestionStatus::Published),
                )
                ->filter($filters)
                ->withProgress($user, $filters['progress'] ?? null)
                ->latest('id')
                ->paginate(10)
                ->withQueryString()),
            'filters' => (object) array_filter($filters),
            'options' => fn () => FilterOptions::all(),
        ]);
    }
}
