@props(['title', 'eyebrow' => null, 'breadcrumbs' => [], 'tone' => 'site', 'icon' => null])
<section {{ $attributes->merge(['class' => 'border-b border-line '.($tone === 'immo' ? 'bg-white' : 'bg-paper')]) }}>
    <div class="container-page py-9 sm:py-12">
        @if ($breadcrumbs)
            <nav class="mb-5 flex flex-wrap items-center gap-1 text-[13px] text-muted" aria-label="Fil d'Ariane">
                @foreach ($breadcrumbs as $label => $url)
                    @if (! $loop->first)<x-icon name="chevron-right" class="size-3.5 text-ink/30" />@endif
                    @if ($url)<a href="{{ $url }}" class="font-medium hover:text-ink">{{ $label }}</a>@else<span class="font-medium text-ink/80">{{ $label }}</span>@endif
                @endforeach
            </nav>
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($breadcrumbs)->keys()->map(fn ($label, $i) => array_filter([
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => array_values($breadcrumbs)[$i] ?: null,
                ]))->all(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
        @if ($eyebrow)
            <p class="inline-flex items-center gap-2 text-xs font-bold tracking-[0.12em] uppercase {{ $tone === 'immo' ? 'text-roof-deep' : 'text-amber-deep' }}">
                @if ($icon)
                    <span class="grid size-7 place-items-center rounded-lg bg-amber text-ink"><x-icon :name="$icon" class="size-4" /></span>
                @else
                    <span class="size-2 rounded-full {{ $tone === 'immo' ? 'bg-roof' : 'bg-amber' }}"></span>
                @endif
                {{ $eyebrow }}
            </p>
        @endif
        <h1 class="mt-3 max-w-4xl text-3xl leading-[1.12] font-extrabold tracking-[-0.03em] sm:text-[2.6rem]">{{ $title }}</h1>
        @if ($slot->isNotEmpty())
            <div class="mt-4 max-w-3xl leading-7 text-ink/75">{{ $slot }}</div>
        @endif
        @isset($actions)<div class="mt-6">{{ $actions }}</div>@endisset
    </div>
</section>
