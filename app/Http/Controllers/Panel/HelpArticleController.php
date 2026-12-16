<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Preguntas frecuentes para clientes y para el equipo (solo administradores). */
class HelpArticleController extends Controller
{
    public function index(): View
    {
        return view('panel.help.index', ['articles' => HelpArticle::query()->orderBy('audience')->orderBy('position')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('panel.help.form', ['article' => new HelpArticle(['audience' => 'customer', 'published' => true])]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $article = HelpArticle::query()->create($this->validated($request));
        $logger->log('help.created', "Pregunta frecuente «{$article->title}» creada", $article);

        return to_route('panel.help.index')->with('status', __('Pregunta guardada.'));
    }

    public function edit(HelpArticle $article): View
    {
        return view('panel.help.form', ['article' => $article]);
    }

    public function update(Request $request, HelpArticle $article, ActivityLogger $logger): RedirectResponse
    {
        $article->update($this->validated($request));
        $logger->log('help.updated', "Pregunta frecuente «{$article->title}» actualizada", $article);

        return to_route('panel.help.index')->with('status', __('Pregunta guardada.'));
    }

    public function destroy(HelpArticle $article, ActivityLogger $logger): RedirectResponse
    {
        $article->delete();
        $logger->log('help.deleted', "Pregunta frecuente «{$article->title}» borrada");

        return to_route('panel.help.index')->with('status', __('Pregunta borrada.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(array_keys(HelpArticle::AUDIENCES))],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'position' => ['nullable', 'integer', 'between:0,999'],
            'published' => ['nullable', 'boolean'],
        ]);

        return ['position' => (int) ($data['position'] ?? 0), 'published' => $request->boolean('published')] + $data;
    }
}
