{{-- Preguntas frecuentes del administrador. Variable: $articles --}}
@if ($articles->isNotEmpty())
    <h2 class="h5 mt-4" id="preguntas">{{ __('Preguntas frecuentes') }}</h2>
    <div class="accordion" id="faq">
        @foreach ($articles as $article)
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $article->id }}" aria-expanded="false">{{ $article->title }}</button></h3>
                <div id="faq-{{ $article->id }}" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body help-body">{!! $article->html() !!}</div></div>
            </div>
        @endforeach
    </div>
@endif
