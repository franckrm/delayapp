<?php

namespace App\Policies;

use App\Enums\QuestionStatus;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    /** Ver também significa poder responder. */
    public function view(User $user, Question $question): bool
    {
        return $question->status === QuestionStatus::Published
            || $this->owns($user, $question)
            || $this->moderate($user, $question);
    }

    /** Depois de publicada, a questão é de todos: só administradores a alteram. */
    public function update(User $user, Question $question): bool
    {
        return $this->moderate($user, $question)
            || ($this->owns($user, $question) && $question->status !== QuestionStatus::Published);
    }

    public function delete(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }

    /** Questões privadas não são acessíveis nem para administradores. */
    public function moderate(User $user, Question $question): bool
    {
        return $user->isAdmin() && $question->status !== QuestionStatus::Private;
    }

    private function owns(User $user, Question $question): bool
    {
        return $question->user_id === $user->id;
    }
}
