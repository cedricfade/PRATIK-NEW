{{-- Mise en page commune aux pages légales. Variable : $page (App\Support\PagesLegales::page()) --}}
@php($legal = \App\Support\PagesLegales::class)
<x-page-header :title="$page['titre']" eyebrow="Informations légales" :breadcrumbs="['Accueil' => route('home'), $page['titre'] => null]">
    En vigueur depuis le {{ $legal::dateLongue($page['en_vigueur']) }} · dernière mise à jour le {{ $legal::dateLongue($page['mis_a_jour']) }}
</x-page-header>
<div class="container-page grid gap-10 py-10 lg:grid-cols-[220px_1fr]">
    <nav class="hidden lg:block" aria-label="Sommaire">
        <ol class="sticky top-28 space-y-2 text-sm text-muted">
            @foreach ($page['sections'] as $section)
                <li><a href="#s{{ $loop->iteration }}" class="hover:text-ink">{{ $section['titre'] }}</a></li>
            @endforeach
        </ol>
    </nav>
    <article class="prose-pratik max-w-3xl">
        <p class="text-lg text-ink">{{ $page['introduction'] }}</p>
        @foreach ($page['sections'] as $section)
            <h2 id="s{{ $loop->iteration }}" class="mt-10 mb-3 scroll-mt-28 text-xl font-semibold">{{ $loop->iteration }}. {{ $section['titre'] }}</h2>
            @foreach ($section['blocs'] as $bloc)
                @if (is_array($bloc))
                    <ul>@foreach ($bloc as $puce)<li>{!! $legal::html($puce) !!}</li>@endforeach</ul>
                @else
                    <p>{!! $legal::html($bloc) !!}</p>
                @endif
            @endforeach
        @endforeach
        <div class="mt-12 rounded-lg bg-sand/70 p-5 text-sm not-prose">
            <p class="font-semibold">SIEC — Pratik</p>
            <p class="mt-1">Cocody Mermoz, en face du CNRA, Abidjan · {{ config('pratik.contact.phone') }} · <a href="mailto:{{ config('pratik.contact.email') }}">{{ config('pratik.contact.email') }}</a></p>
        </div>
    </article>
</div>
