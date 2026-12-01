{{-- Appel aux professionnels, en bas des pages de l'annuaire. Variable facultative : $question --}}
<div class="relative mt-12 overflow-hidden rounded-3xl bg-ink p-7 text-white sm:p-9">
    <x-icon name="search" class="pointer-events-none absolute -right-6 -bottom-8 size-44 text-white/[0.05]" />
    <div class="relative grid gap-6 lg:grid-cols-[1fr_auto] lg:items-center">
        <div>
            <h2 class="text-xl font-extrabold !text-white sm:text-2xl">{{ $question ?? 'Votre entreprise n\'apparaît pas, ou ses informations ont changé ?' }}</h2>
            <p class="mt-2 max-w-xl text-white/75">L'inscription de base est gratuite. Une fiche à jour, avec logo, photos et plan d'accès, vous fait gagner des clients.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('souscription') }}" class="btn-amber px-5 py-3">Inscrire mon entreprise</a>
            <a href="{{ route('contact') }}" class="btn px-5 py-3 text-white ring-1 ring-white/30 hover:bg-white/10">Nous contacter</a>
        </div>
    </div>
</div>
