<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamBoard;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Disciplinas e bancas: mesma estrutura (um nome), mesmo CRUD. */
class CatalogController extends Controller
{
    /** @var array<string, class-string<Subject|ExamBoard>> */
    private const MODELS = [
        'disciplinas' => Subject::class,
        'bancas' => ExamBoard::class,
    ];

    public function index(string $catalog): Response
    {
        return Inertia::render('admin/catalog', [
            'catalog' => $catalog,
            'items' => self::MODELS[$catalog]::query()
                ->select(['id', 'name'])
                ->withCount('questions')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        self::MODELS[$catalog]::create($this->validated($request, new (self::MODELS[$catalog])));

        return back()->with('success', 'Cadastro criado.');
    }

    public function update(Request $request, string $catalog, int $id): RedirectResponse
    {
        $item = self::MODELS[$catalog]::findOrFail($id);
        $item->update($this->validated($request, $item));

        return back()->with('success', 'Cadastro atualizado.');
    }

    public function destroy(string $catalog, int $id): RedirectResponse
    {
        $item = self::MODELS[$catalog]::findOrFail($id);

        if ($item->questions()->exists()) {
            return back()->with('error', 'Não é possível excluir: existem questões vinculadas.');
        }

        $item->delete();

        return back()->with('success', 'Cadastro excluído.');
    }

    /** @return array{name: string} */
    private function validated(Request $request, Model $item): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique($item->getTable())->ignore($item)],
        ], attributes: ['name' => 'nome']);
    }
}
