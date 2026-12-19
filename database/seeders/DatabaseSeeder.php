<?php

namespace Database\Seeders;

use App\Models\ExamBoard;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/** Cadastros básicos. Pode ser executado mais de uma vez, inclusive em produção. */
class DatabaseSeeder extends Seeder
{
    private const SUBJECTS = [
        'Administração Pública', 'Direito Administrativo', 'Direito Constitucional', 'Direito Penal',
        'Informática', 'Língua Portuguesa', 'Matemática', 'Raciocínio Lógico',
    ];

    private const EXAM_BOARDS = ['Cebraspe', 'Cesgranrio', 'FCC', 'FGV', 'IBFC', 'Instituto AOCP', 'Vunesp'];

    public function run(): void
    {
        foreach (self::SUBJECTS as $name) {
            Subject::firstOrCreate(['name' => $name]);
        }

        foreach (self::EXAM_BOARDS as $name) {
            ExamBoard::firstOrCreate(['name' => $name]);
        }
    }
}
