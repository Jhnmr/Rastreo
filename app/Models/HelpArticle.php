<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Pregunta frecuente escrita por el administrador, para clientes o para el equipo. */
#[Fillable(['audience', 'title', 'body', 'position', 'published'])]
class HelpArticle extends Model
{
    public const AUDIENCES = ['customer' => 'Clientes', 'staff' => 'Equipo'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'position' => 'integer'];
    }

    /** Markdown sin HTML: lo que se escriba se muestra como texto, nunca como código. */
    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
