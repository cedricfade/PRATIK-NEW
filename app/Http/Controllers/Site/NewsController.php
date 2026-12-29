<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Entreprise;
use App\Models\News;
use App\Models\SourceNewsWeb;
use App\Models\VideoInfo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    private const TYPES = [1 => 'Quotidiens', 2 => 'Hebdomadaires', 3 => 'Mensuels'];

    /** Colonnes des résultats de recherche (le titre et le lien viennent de la fiche « entreprises » de la news). */
    private const COLONNES_RECHERCHE = ['news.ID', 'news.ENTREPRISE_ID', 'news.CATEGORIE_ID', 'news.SOURCE_ID', 'news.SOURCE_WEB_ID', 'news.IMAGE', 'news.RESUME', 'news.DATE_PARUTION', 'news.LIEN_WEB', 'entreprises.TITRE', 'entreprises.LIEN'];

    /** Titrologie : les unes des journaux du jour (ou de la dernière parution disponible). */
    public function index(Request $request): View|RedirectResponse
    {
        $demandee = $request->query('date', $request->query('date_archive'));
        $date = null;

        if ($demandee) {
            try {
                $date = Carbon::createFromFormat('Y-m-d', (string) $demandee)->toDateString();
            } catch (\Throwable) {
                return redirect()->route('news.index');
            }
        }

        $derniere = Cache::remember('news:derniere-date:'.now()->toDateString(), 600, fn () => News::titrologie()
            ->where('DATE_PARUTION', '<=', now()->toDateString())
            ->max('DATE_PARUTION'));

        $date ??= $derniere ?? now()->toDateString();

        $unes = Cache::remember('news:unes:'.$date, $date === now()->toDateString() ? 300 : 86400, fn () => News::titrologie()
            ->where('DATE_PARUTION', $date)
            ->with(['entreprise:ID,TITRE,LIEN', 'source:ID,DESIGNATION'])
            ->orderBy('TYPE_NEWS_ID')
            ->orderBy('RANG')
            ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_ID', 'TYPE_NEWS_ID', 'IMAGE', 'DATE_PARUTION', 'RANG']));

        $groupes = collect(self::TYPES)
            ->map(fn ($libelle, $type) => ['libelle' => $libelle, 'unes' => $unes->where('TYPE_NEWS_ID', $type)->values()])
            ->filter(fn ($g) => $g['unes']->isNotEmpty());

        $autres = $unes->filter(fn ($u) => ! array_key_exists((int) $u->TYPE_NEWS_ID, self::TYPES));
        if ($autres->isNotEmpty()) {
            $groupes->put(0, ['libelle' => 'Autres titres', 'unes' => $autres->values()]);
        }

        $newsWeb = Cache::remember('news:web:dernieres', 600, fn () => News::web()
            ->with(['entreprise:ID,TITRE,LIEN', 'sourceWeb:ID,DESIGNATION,LOGO'])
            ->orderByDesc('ID')
            ->limit(6)
            ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_WEB_ID', 'IMAGE', 'DATE_PARUTION', 'LIEN_WEB']));

        $dateCarbon = Carbon::parse($date)->locale('fr');
        $estAujourdhui = $dateCarbon->isToday();

        return view('site.news.index', compact('groupes', 'date', 'dateCarbon', 'estAujourdhui', 'newsWeb', 'derniere'));
    }

    public function une(string $lien): View
    {
        $une = News::titrologie()
            ->whereIn('ENTREPRISE_ID', fn ($q) => $q->select('ID')->from('entreprises')->where('LIEN', $lien))
            ->with(['entreprise:ID,TITRE,LIEN', 'source:ID,DESIGNATION', 'typeNews:ID,DESIGNATION'])
            ->firstOrFail();

        $memeJour = News::titrologie()
            ->where('DATE_PARUTION', $une->DATE_PARUTION)
            ->with(['entreprise:ID,TITRE,LIEN', 'source:ID,DESIGNATION'])
            ->orderBy('TYPE_NEWS_ID')
            ->orderBy('RANG')
            ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_ID', 'TYPE_NEWS_ID', 'IMAGE', 'RANG']);

        $index = $memeJour->search(fn ($n) => $n->ID === $une->ID);
        $precedente = $index > 0 ? $memeJour[$index - 1] : null;
        $suivante = $index !== false && $index < $memeJour->count() - 1 ? $memeJour[$index + 1] : null;

        return view('site.news.une', compact('une', 'memeJour', 'precedente', 'suivante'));
    }

    public function web(Request $request): View
    {
        $sources = Cache::remember('news:sources-web', 3600, fn () => SourceNewsWeb::orderBy('DESIGNATION')->get(['ID', 'DESIGNATION', 'LOGO']));
        $source = $request->filled('source') ? $sources->firstWhere('ID', (int) $request->query('source')) : null;

        $articles = News::web()
            ->when($source, fn ($q) => $q->where('SOURCE_WEB_ID', $source->ID))
            ->with(['entreprise:ID,TITRE,LIEN', 'sourceWeb:ID,DESIGNATION,LOGO'])
            ->orderByDesc('ID')
            ->paginate(18, ['ID', 'ENTREPRISE_ID', 'SOURCE_WEB_ID', 'IMAGE', 'RESUME', 'DATE_PARUTION', 'LIEN_WEB'])
            ->withQueryString();

        return view('site.news.web', compact('articles', 'sources', 'source'));
    }

    public function article(string $lien): View
    {
        // Certains liens historiques se terminent par "/", que l'URL ne conserve pas.
        $variantes = array_unique([$lien, trim($lien, '/'), trim($lien, '/').'/']);

        $article = News::web()
            ->whereIn('ENTREPRISE_ID', fn ($q) => $q->select('ID')->from('entreprises')->whereIn('LIEN', $variantes))
            ->with(['entreprise:ID,TITRE,LIEN', 'sourceWeb:ID,DESIGNATION,LOGO'])
            ->firstOrFail();

        $autres = News::web()
            ->where('ID', '!=', $article->ID)
            ->with(['entreprise:ID,TITRE,LIEN', 'sourceWeb:ID,DESIGNATION,LOGO'])
            ->orderByDesc('ID')
            ->limit(5)
            ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_WEB_ID', 'IMAGE', 'DATE_PARUTION', 'LIEN_WEB']);

        return view('site.news.article', compact('article', 'autres'));
    }

    /** Recherche dans les news par titre : articles du web et unes des journaux, les plus récents d'abord. */
    public function recherche(Request $request): View
    {
        $terme = self::terme($request);
        $type = in_array($request->query('type'), ['articles', 'unes'], true) ? $request->query('type') : null;
        $resultats = null;
        $totaux = ['articles' => 0, 'unes' => 0];

        if (mb_strlen($terme) >= 2) {
            $parCategorie = $this->rechercher($terme)
                ->toBase()
                ->groupBy('news.CATEGORIE_ID')
                ->pluck(DB::raw('COUNT(*)'), 'news.CATEGORIE_ID');

            $totaux = [
                'articles' => (int) ($parCategorie[config('pratik.news_categories.web')] ?? 0),
                'unes' => (int) ($parCategorie[config('pratik.news_categories.titrologie')] ?? 0),
            ];

            $resultats = $this->rechercher($terme, $type)
                ->with(['source:ID,DESIGNATION', 'sourceWeb:ID,DESIGNATION,LOGO'])
                ->orderByDesc('news.DATE_PARUTION')
                ->orderByDesc('news.ID')
                ->paginate(20, self::COLONNES_RECHERCHE)
                ->withQueryString();
        }

        return view('site.news.recherche', compact('terme', 'type', 'resultats', 'totaux'));
    }

    /** Propositions pendant la saisie dans la barre de recherche des news. */
    public function suggestions(Request $request): JsonResponse
    {
        $terme = self::terme($request);

        if (mb_strlen($terme) < 2) {
            return response()->json(['articles' => [], 'unes' => [], 'tout' => null]);
        }

        $donnees = Cache::remember('news:suggestions:'.md5(mb_strtolower($terme)), 600, function () use ($terme) {
            $liste = fn (string $type, int $nombre) => $this->rechercher($terme, $type)
                ->with(['source:ID,DESIGNATION', 'sourceWeb:ID,DESIGNATION'])
                ->orderByDesc('news.DATE_PARUTION')
                ->orderByDesc('news.ID')
                ->limit($nombre)
                ->get(self::COLONNES_RECHERCHE)
                ->map(fn (News $n) => [
                    'titre' => $type === 'unes' ? ($n->source?->DESIGNATION ?? Str::beforeLast($n->titre, ' ')) : $n->titre,
                    'url' => $n->url,
                    'image' => $n->image_url,
                    'source' => $type === 'unes' ? 'Une du journal' : $n->sourceWeb?->DESIGNATION,
                    'date' => $n->DATE_PARUTION ? Carbon::parse($n->DATE_PARUTION)->locale('fr')->isoFormat('D MMM YYYY') : null,
                ])->all();

            return ['articles' => $liste('articles', 5), 'unes' => $liste('unes', 3)];
        });

        return response()->json($donnees + ['tout' => route('news.recherche', ['q' => $terme])]);
    }

    /** News (articles du web et unes) dont le titre contient les mots cherchés. */
    private function rechercher(string $terme, ?string $type = null): Builder
    {
        $categories = match ($type) {
            'articles' => [config('pratik.news_categories.web')],
            'unes' => [config('pratik.news_categories.titrologie')],
            default => [config('pratik.news_categories.web'), config('pratik.news_categories.titrologie')],
        };

        return News::query()
            ->join('entreprises', 'entreprises.ID', '=', 'news.ENTREPRISE_ID')
            ->whereIn('news.CATEGORIE_ID', $categories)
            ->whereIn('news.ENTREPRISE_ID', Entreprise::query()->recherche($terme)->select('entreprises.ID'));
    }

    private static function terme(Request $request): string
    {
        return trim(mb_substr((string) $request->query('q', ''), 0, 100));
    }

    public function videos(): View
    {
        $videos = VideoInfo::orderByDesc('id')->paginate(12);

        return view('site.news.videos', compact('videos'));
    }
}
