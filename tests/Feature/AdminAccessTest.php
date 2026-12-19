<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_cannot_access_the_admin_area(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.questions.index'))->assertForbidden();
        $this->post(route('admin.questions.store'))->assertForbidden();
        $this->post(route('admin.catalog.store', 'disciplinas'), ['name' => 'X'])->assertForbidden();
    }

    public function test_registration_cannot_grant_the_admin_role(): void
    {
        $this->post(route('register'), [
            'name' => 'Pessoa', 'email' => 'pessoa@example.com', 'role' => 'admin',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);

        $this->assertFalse(User::sole()->isAdmin());
    }

    public function test_make_admin_command_promotes_an_existing_account(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->artisan('app:make-admin', ['email' => 'ninguem@example.com'])->assertFailed();

        $this->assertTrue($user->refresh()->isAdmin());
    }

    public function test_admin_manages_subjects_and_the_filter_cache_is_refreshed(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('questions.index'))->assertInertia(fn (Assert $page) => $page->has('options.subjects', 0));

        $this->post(route('admin.catalog.store', 'disciplinas'), ['name' => 'Ética'])->assertSessionHasNoErrors();
        $this->get(route('questions.index'))->assertInertia(fn (Assert $page) => $page->where('options.subjects.0.name', 'Ética'));

        $this->post(route('admin.catalog.store', 'disciplinas'), ['name' => 'Ética'])->assertSessionHasErrors('name');

        $subject = Subject::sole();
        $this->put(route('admin.catalog.update', ['disciplinas', $subject->id]), ['name' => 'Ética Pública'])->assertSessionHasNoErrors();
        $this->delete(route('admin.catalog.destroy', ['disciplinas', $subject->id]))->assertSessionHas('success');
        $this->assertModelMissing($subject);
    }

    public function test_subject_in_use_cannot_be_deleted(): void
    {
        $question = Question::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.catalog.destroy', ['disciplinas', $question->subject_id]))
            ->assertSessionHas('error');

        $this->assertModelExists($question->subject);
    }

    public function test_login_ignores_email_case(): void
    {
        $user = User::factory()->create(['email' => 'pessoa@example.com']);

        $this->post(route('login'), ['email' => 'Pessoa@Example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }
}
