<?php

namespace App\Http\Controllers;

use App\Actions\SaveQuestion;
use App\Enums\QuestionStatus;
use App\Http\Requests\SaveQuestionRequest;
use App\Http\Resources\EditableQuestionResource;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Support\FilterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MyQuestionController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('questions/mine', [
            'questions' => QuestionResource::collection($request->user()->questions()
                ->with(['subject:id,name', 'examBoard:id,name'])
                ->latest('id')
                ->paginate(20)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('questions/form', [
            'mode' => 'user',
            'question' => null,
            'options' => FilterOptions::all(),
        ]);
    }

    public function store(SaveQuestionRequest $request, SaveQuestion $saveQuestion): RedirectResponse
    {
        $question = new Question;
        $question->user_id = $request->user()->id;
        $question->status = $this->requestedStatus($request);

        $saveQuestion->handle($question, $request->validated());

        return to_route('my-questions.index')->with('success', 'Questão criada.');
    }

    public function edit(Question $question): Response
    {
        $this->authorizeOwner($question);

        return Inertia::render('questions/form', [
            'mode' => 'user',
            'question' => new EditableQuestionResource($question),
            'options' => FilterOptions::all(),
        ]);
    }

    public function update(SaveQuestionRequest $request, Question $question, SaveQuestion $saveQuestion): RedirectResponse
    {
        $this->authorizeOwner($question);

        $question->status = $this->requestedStatus($request);
        $saveQuestion->handle($question, $request->validated());

        return to_route('my-questions.index')->with('success', 'Questão atualizada.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $this->authorizeOwner($question);

        $question->delete();

        return back()->with('success', 'Questão excluída.');
    }

    /** Aqui só se mexe no que é do próprio usuário e ainda não foi publicado. */
    private function authorizeOwner(Question $question): void
    {
        abort_unless($question->user_id === auth()->id(), 403);
        abort_if($question->status === QuestionStatus::Published, 403);
        Gate::authorize('update', $question);
    }

    private function requestedStatus(SaveQuestionRequest $request): QuestionStatus
    {
        return $request->boolean('submit_for_review') ? QuestionStatus::Pending : QuestionStatus::Private;
    }
}
