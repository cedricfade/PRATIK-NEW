@extends('layouts.site')

@section('title', $terme ? 'News : « '.$terme.' »' : 'Rechercher dans les news')
@section('noindex', true)

@section('content')
    <section class="border-b border-line bg-white">
        <div class="container-page pt-8">
            <p class="eyebrow">News</p>
            <h1 class="mt-1 pb-6 text-3xl font-semibold sm:text-4xl">
                @if ($terme !== '')
                    Résultats pour « {{ $terme }} »
                @else
                    Rechercher dans les news
                @endif
            </h1>
            @include('site.news._onglets')
        </div>
    </section>

    <div class="container-page py-8">
        <div class="max-w-4xl">
        @if ($resultats === null)
            <x-empty icon="newspaper" title="Tapez au moins deux caractères">Un mot du titre d'un article, ou le nom d'un journal : « Ukraine », « Fraternité Matin »…</x-empty>
        @else
            @php($tout = $totaux['articles'] + $totaux['unes'])
            <nav class="flex flex-wrap gap-2" aria-label="Type de news">
                @foreach ([null => ['Tout', $tout], 'articles' => ['Articles', $totaux['articles']], 'unes' => ['Unes des journaux', $totaux['unes']]] as $cle => [$libelle, $nombre])
                    <a href="{{ route('news.recherche', array_filter(['q' => $terme, 'type' => $cle ?: null])) }}" @class(['tag whitespace-nowrap', '!border-ink !bg-ink !text-white' => ($type ?? '') === (string) $cle])
                       @if (($type ?? '') === (string) $cle) aria-current="page" @endif>
                        {{ $libelle }} <span class="tabular-nums opacity-70">{{ number_format($nombre, 0, ',', ' ') }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($resultats->isEmpty())
                <x-empty icon="search" title="Aucune news trouvée" class="mt-6">
                    Aucun titre ne contient « {{ $terme }} »@if ($type && $tout > 0) dans cette rubrique : <a href="{{ route('news.recherche', ['q' => $terme]) }}" class="link text-ink">voir tous les résultats</a>@else. Vérifiez l'orthographe ou essayez un mot plus court.@endif
                </x-empty>
            @else
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($resultats as $news)
                        @php($date = $news->DATE_PARUTION ? \Carbon\Carbon::parse($news->DATE_PARUTION)->locale('fr') : null)
                        <li>
                            <article class="group relative flex gap-4 py-5 sm:gap-5">
                                @if ($news->est_une)
                                    <div class="aspect-[3/4] w-20 shrink-0 overflow-hidden rounded-md border border-line bg-sand shadow-sm sm:w-24">
                                        <img src="{{ $news->image_url }}" alt="" loading="lazy" class="size-full object-cover object-top">
                                    </div>
                                @else
                                    <div class="aspect-[4/3] w-28 shrink-0 overflow-hidden rounded-xl bg-sand sm:aspect-[16/10] sm:w-52">
                                        <img src="{{ $news->image_url }}" alt="" loading="lazy" class="size-full object-cover">
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
                                        @if ($news->est_une)
                                            <span class="rounded-full bg-amber-wash px-2 py-0.5 font-semibold text-amber-deep">Une du journal</span>
                                        @else
                                            @if ($news->sourceWeb?->logo_url)<img src="{{ $news->sourceWeb->logo_url }}" alt="" class="size-4 rounded-sm object-contain">@endif
                                            <span class="font-semibold text-ink/70">{{ $news->sourceWeb?->DESIGNATION ?? 'Article' }}</span>
                                        @endif
                                        @if ($date)<span>· {{ $date->isoFormat('D MMMM YYYY') }}</span>@endif
                                    </p>
                                    <h2 class="mt-1.5 font-sans text-base leading-snug font-semibold sm:text-lg">
                                        <a href="{{ $news->url }}" class="after:absolute after:inset-0 group-hover:text-amber-deep">
                                            {{ \App\Support\Surlignage::html($news->est_une ? ($news->source?->DESIGNATION ?? \Illuminate\Support\Str::beforeLast($news->titre, ' ')) : $news->titre, $terme) }}
                                        </a>
                                    </h2>
                                    @if (! $news->est_une && $news->RESUME)
                                        <p class="mt-1.5 line-clamp-2 text-sm text-ink/70">{{ \App\Services\HtmlPropre::texte($news->RESUME, 220) }}</p>
                                    @elseif ($news->est_une && $date)
                                        <p class="mt-1 text-sm text-ink/70">Édition du {{ $date->isoFormat('dddd D MMMM YYYY') }}</p>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">{{ $resultats->links() }}</div>
            @endif
        @endif
        </div>
    </div>
@endsection
