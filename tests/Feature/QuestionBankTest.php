<?php

namespace Tests\Feature;

use App\Enums\QuestionStatus;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    /** @param  list<int>  $ids */
    private function assertListed(User $user, array $filters, array $ids): void
    {
        $this->actingAs($user)->get(route('questions.index', $filters))->assertInertia(fn (Assert $page) => $page
            ->component('questions/index')
            ->where('questions.data', fn ($questions) => $questions->pluck('id')->sort()->values()->all() === $ids));
    }

    private function answer(User $user, Question $question, int $position): void
    {
        $this->actingAs($user)
            ->postJson(route('questions.answer', $question), ['alternative_id' => $question->alternatives[$position]->id])
            ->assertOk();
    }

    public function test_guests_must_log_in(): void
    {
        $this->get(route('questions.index'))->assertRedirect(route('login'));
    }

    public function test_bank_lists_only_published_questions(): void
    {
        $user = User::factory()->create();
        $published = Question::factory()->create();

        foreach ([QuestionStatus::Private, QuestionStatus::Pending, QuestionStatus::Rejected] as $status) {
            Question::factory()->status($status)->create();
        }

        $this->assertListed($user, [], [$published->id]);
    }

    public function test_mine_filter_lists_only_own_questions(): void
    {
        $user = User::factory()->create();
        $mine = Question::factory()->for($user, 'author')->status(QuestionStatus::Private)->create();
        Question::factory()->create();

        $this->assertListed($user, ['source' => 'mine'], [$mine->id]);
    }

    public function test_listing_never_exposes_the_answer_key(): void
    {
        Question::factory()->create(['explanation' => 'SEGREDO']);

        $this->actingAs(User::factory()->create())->get(route('questions.index'))
            ->assertOk()
            ->assertDontSee('SEGREDO')
            ->assertInertia(fn (Assert $page) => $page
                ->has('questions.data.0.alternatives', 3)
                ->missing('questions.data.0.explanation')
                ->missing('questions.data.0.alternatives.0.is_correct'));
    }

    public function test_filters_by_subject_and_text(): void
    {
        $user = User::factory()->create();
        $first = Question::factory()->create(['statement' => 'Sobre a Constituição de 1988']);
        $second = Question::factory()->create(['statement' => 'Desconto de 100% no preço']);

        $this->assertListed($user, ['subject' => $first->subject_id], [$first->id]);
        $this->assertListed($user, ['search' => 'CONSTITUIÇÃO'], [$first->id]);
        // Curingas do LIKE são tratados como texto.
        $this->assertListed($user, ['search' => '0%'], [$second->id]);
    }

    public function test_progress_filter_uses_the_latest_attempt(): void
    {
        $user = User::factory()->create();
        [$improved, $wrong, $unanswered] = Question::factory(3)->create();

        $this->answer($user, $improved, 0);
        $this->answer($user, $improved, 1);
        $this->answer($user, $wrong, 0);
        $this->answer(User::factory()->create(), $unanswered, 0);

        $this->assertListed($user, ['progress' => 'correct'], [$improved->id]);
        $this->assertListed($user, ['progress' => 'wrong'], [$wrong->id]);
        $this->assertListed($user, ['progress' => 'unanswered'], [$unanswered->id]);
    }

    public function test_answering_reveals_the_key_and_records_the_attempt(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->create();
        [$wrong, $correct] = $question->alternatives;

        $this->actingAs($user)
            ->postJson(route('questions.answer', $question), ['alternative_id' => $wrong->id])
            ->assertExactJson([
                'is_correct' => false,
                'correct_alternative_id' => $correct->id,
                'explanation' => 'Comentário do gabarito.',
            ]);

        $this->assertDatabaseHas('answers', ['user_id' => $user->id, 'question_id' => $question->id, 'is_correct' => false]);
    }

    public function test_alternative_must_belong_to_the_question(): void
    {
        [$question, $other] = Question::factory(2)->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('questions.answer', $question), ['alternative_id' => $other->alternatives[0]->id])
            ->assertUnprocessable();

        $this->assertDatabaseEmpty('answers');
    }

    public function test_private_questions_of_others_cannot_be_answered(): void
    {
        $question = Question::factory()->status(QuestionStatus::Private)->create();

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->postJson(route('questions.answer', $question), ['alternative_id' => $question->alternatives[0]->id])
                ->assertForbidden();
        }
    }

    public function test_dashboard_summarises_only_own_answers(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->create();
        $this->answer($user, $question, 0);
        $this->answer($user, $question, 1);
        $this->answer(User::factory()->create(), $question, 1);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->missing('stats')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('stats.totals', ['attempts' => 2, 'correct' => 1, 'questions' => 1, 'last_week' => 2])
                ->where('stats.subjects.0.attempts', 2)));
    }
}
