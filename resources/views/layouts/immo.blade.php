<!DOCTYPE html>
<html lang="fr">
<head>
    @php $siteName = 'Pratik Immobilier'; @endphp
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-[#faf9f6]">
    @include('partials.immo.header')

    <main id="contenu" class="flex-1">
        @include('partials.flash')
        @yield('content')
    </main>

    {{-- Bandeau « Nos partenaires » (sauf espace annonceur et connexion) --}}
    @php $bandeauPartenaires = \App\Http\Controllers\Immobilier\Support\Partenaires::pourLaPage(); @endphp
    @if ($bandeauPartenaires)
        @include('partials.immo.partenaires', ['partenaires' => $bandeauPartenaires])
    @endif

    @include('partials.immo.footer', ['apresPartenaires' => (bool) $bandeauPartenaires])
    @include('partials.pub-fenetre')
    @stack('scripts')
</body>
</html>
