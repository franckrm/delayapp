<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : E-mail de uma conta já cadastrada}';

    protected $description = 'Torna administrador um usuário existente';

    public function handle(): int
    {
        $user = User::firstWhere('email', Str::lower($this->argument('email')));

        if ($user === null) {
            $this->error('Nenhuma conta com esse e-mail. Cadastre-se no site primeiro.');

            return self::FAILURE;
        }

        // `role` não é atribuível em massa: só este comando concede o acesso.
        $user->role = UserRole::Admin;
        $user->save();

        $this->info("{$user->email} agora é administrador.");

        return self::SUCCESS;
    }
}
