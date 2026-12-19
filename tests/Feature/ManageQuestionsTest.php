<?php

namespace Tests\Feature;

use App\Enums\QuestionStatus;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageQuestionsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'subject_id' => Subject::factory()->create()->id,
            'difficulty' => 'easy',
            'statement' => 'Quanto é 2 + 2?',
            'alternatives' => [['text' => '3'], ['text' => '4']],
            'correct' => 1,
            ...$overrides,
        ];
    }

    /** @return array<string, mixed> */
    private function payloadFrom(Question $question, array $overrides = []): array
    {
        return $this->payload([
            'alternatives' => $question->alternatives->map->only(['id', 'text'])->all(),
            ...$overrides,
        ]);
    }

    public function test_user_question_is_private_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('my-questions.store'), $this->payload(['status' => 'published', 'user_id' => 999]))
            ->assertRedirect(route('my-questions.index'));

        $question = Question::sole();
        $this->assertSame(QuestionStatus::Private, $question->status);
        $this->assertSame($user->id, $question->user_id);
        $this->assertSame([false, true], $question->alternatives->pluck('is_correct')->all());
    }

    public function test_user_can_submit_a_question_for_review(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('my-questions.store'), $this->payload(['submit_for_review' => true]));

        $this->assertSame(QuestionStatus::Pending, Question::sole()->status);
    }

    public function test_admin_question_is_published(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.questions.store'), $this->payload())
            ->assertRedirect(route('admin.questions.index'));

        $this->assertSame(QuestionStatus::Published, Question::sole()->status);
    }

    public function test_rejects_invalid_alternatives(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('my-questions.store'), $this->payload(['alternatives' => [['text' => 'única']], 'correct' => 0]))
            ->assertSessionHasErrors('alternatives');
        $this->post(route('my-questions.store'), $this->payload(['correct' => 2]))
            ->assertSessionHasErrors('correct');

        $this->assertDatabaseEmpty('questions');
    }

    public function test_users_cannot_manage_questions_of_others(): void
    {
        $question = Question::factory()->status(QuestionStatus::Private)->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('my-questions.edit', $question))->assertForbidden();
        $this->put(route('my-questions.update', $question), $this->payloadFrom($question))->assertForbidden();
        $this->delete(route('my-questions.destroy', $question))->assertForbidden();

        $this->assertModelExists($question);
    }

    public function test_author_cannot_change_a_question_after_publication(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->for($user, 'author')->create();
        $this->actingAs($user);

        $this->put(route('my-questions.update', $question), $this->payloadFrom($question))->assertForbidden();
        $this->delete(route('my-questions.destroy', $question))->assertForbidden();
    }

    public function test_changing_the_key_regrades_previous_answers(): void
    {
        $question = Question::factory()->create();
        $student = User::factory()->create();
        $this->actingAs($student)
            ->postJson(route('questions.answer', $question), ['alternative_id' => $question->alternatives[0]->id])
            ->assertJson(['is_correct' => false]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.questions.update', $question), $this->payloadFrom($question, ['correct' => 0]))
            ->assertSessionHasNoErrors();

        $this->assertTrue($student->answers()->sole()->is_correct);
    }

    public function test_alternatives_can_be_removed_and_added(): void
    {
        $question = Question::factory()->create();
        [, $second, $third] = $question->alternatives;

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.questions.update', $question), $this->payload([
                'alternatives' => [
                    ['id' => $third->id, 'text' => 'Terceira'],
                    ['id' => $second->id, 'text' => 'Segunda'],
                    ['id' => null, 'text' => 'Nova'],
                ],
                'correct' => 2,
            ]))->assertSessionHasNoErrors();

        $alternatives = $question->alternatives()->get();
        $this->assertSame(['Terceira', 'Segunda', 'Nova'], $alternatives->pluck('text')->all());
        $this->assertSame([false, false, true], $alternatives->pluck('is_correct')->all());
        $this->assertSame($third->id, $alternatives[0]->id);
    }

    public function test_alternative_ids_of_another_question_are_rejected(): void
    {
        [$question, $other] = Question::factory(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.questions.update', $question), $this->payloadFrom($other))
            ->assertSessionHasErrors('alternatives.0.id');
    }

    public function test_admin_moderates_pending_questions_but_not_private_ones(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $pending = Question::factory()->status(QuestionStatus::Pending)->create();
        $private = Question::factory()->status(QuestionStatus::Private)->create();

        $this->patch(route('admin.questions.moderate', $pending), ['status' => 'published'])->assertSessionHasNoErrors();
        $this->assertSame(QuestionStatus::Published, $pending->refresh()->status);

        $this->patch(route('admin.questions.moderate', $private), ['status' => 'published'])->assertForbidden();
        $this->get(route('admin.questions.edit', $private))->assertForbidden();
    }

    public function test_deleting_an_account_keeps_only_published_questions(): void
    {
        $user = User::factory()->create();
        $published = Question::factory()->for($user, 'author')->create();
        $private = Question::factory()->for($user, 'author')->status(QuestionStatus::Private)->create();

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

        $this->assertNull($published->refresh()->user_id);
        $this->assertModelMissing($private);
    }
}
