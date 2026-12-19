<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveQuestion;
use App\Enums\QuestionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveQuestionRequest;
use App\Http\Resources\EditableQuestionResource;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Support\FilterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(QuestionStatus::class)->except(QuestionStatus::Private)],
        ]);

        return Inertia::render('admin/questions', [
            'questions' => fn () => QuestionResource::collection(Question::query()
                ->whereNot('status', QuestionStatus::Private)
                ->filter($filters)
                ->with(['subject:id,name', 'examBoard:id,name', 'author:id,name'])
                ->latest('id')
                ->paginate(20)
                ->withQueryString()),
            'pendingCount' => fn () => Question::where('status', QuestionStatus::Pending)->count(),
            'filters' => (object) array_filter($filters),
            'options' => fn () => FilterOptions::all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('questions/form', [
            'mode' => 'admin',
            'question' => null,
            'options' => FilterOptions::all(),
        ]);
    }

    public function store(SaveQuestionRequest $request, SaveQuestion $saveQuestion): RedirectResponse
    {
        $question = new Question;
        $question->user_id = $request->user()->id;
        $question->status = QuestionStatus::Published;

        $saveQuestion->handle($question, $request->validated());

        return to_route('admin.questions.index')->with('success', 'Questão publicada.');
    }

    public function edit(Question $question): Response
    {
        Gate::authorize('moderate', $question);

        return Inertia::render('questions/form', [
            'mode' => 'admin',
            'question' => new EditableQuestionResource($question),
            'options' => FilterOptions::all(),
        ]);
    }

    public function update(SaveQuestionRequest $request, Question $question, SaveQuestion $saveQuestion): RedirectResponse
    {
        $saveQuestion->handle($question, $request->validated());

        return to_route('admin.questions.index')->with('success', 'Questão atualizada.');
    }

    /** Aprova ou recusa uma questão enviada por usuário. */
    public function moderate(Request $request, Question $question): RedirectResponse
    {
        Gate::authorize('moderate', $question);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(QuestionStatus::class)->only([QuestionStatus::Published, QuestionStatus::Rejected])],
        ]);

        $question->status = QuestionStatus::from($validated['status']);
        $question->save();

        return back()->with('success', $question->status === QuestionStatus::Published ? 'Questão publicada.' : 'Questão recusada.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        Gate::authorize('delete', $question);

        $question->delete();

        return back()->with('success', 'Questão excluída.');
    }
}
