<?php

namespace SzentirasHu\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SzentirasHu\Data\Enum\PicturePageGroup;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\Editor\EditorService;
use SzentirasHu\Service\FamousPassage\FamousPassageService;
use SzentirasHu\Service\FamousPassage\PericopePageService;
use SzentirasHu\Service\FamousPassage\PicturePageListService;
use SzentirasHu\Service\Text\TextService;
use SzentirasHu\Service\Text\TranslationService;

/**
 * Pages of well-known passages ("23. zsoltár", "Hegyi beszéd"): one page per passage that
 * collects its text, its key verse in every translation and its explanation, so a search for
 * the passage's name has a single strong page to land on.
 */
class FamousPassageController extends Controller
{
    public function __construct(
        protected FamousPassageService $famousPassageService,
        protected TranslationService $translationService,
        protected TextService $textService,
        protected PericopePageService $pericopePageService,
    ) {}

    /**
     * The list of picture pages; the hero with the next feast is only on the first, unfiltered page.
     */
    public function pictures(Request $request, PicturePageListService $picturePageListService): View
    {
        $search = is_string($request->query('q')) ? Str::limit(trim($request->query('q')), 100, '') : '';
        $group = is_string($request->query('csoport')) ? PicturePageGroup::tryFrom($request->query('csoport')) : null;
        $passages = $this->pericopePageService->publicPages();
        $pages = $picturePageListService->paginate($passages, $search, $group, $request->integer('page', 1));
        $isFiltered = $search !== '' || $group !== null;

        return view('famousPassages.pictures', [
            'pages' => $pages,
            'search' => $search,
            'group' => $group,
            'groups' => $picturePageListService->groupsOf($passages),
            'isEmpty' => $passages->isEmpty(),
            'featured' => $isFiltered || $pages->currentPage() > 1 ? null : $picturePageListService->featured($passages),
            'withoutPictures' => FamousPassage::query()->active()->where('is_illustrated', false)->get(),
            'canonicalUrl' => route('famousPassages.pictures', ! $isFiltered && $pages->currentPage() > 1 ? ['page' => $pages->currentPage()] : []),
            'pageUrl' => route('famousPassages.pictures', array_filter(['q' => $search, 'csoport' => $group?->value])).($isFiltered ? '&' : '?').'page=',
        ]);
    }

    /**
     * Drafts are visible to editors only, so they can be reviewed in place.
     */
    public function show(FamousPassage $famousPassage, EditorService $editorService): View
    {
        $isEditor = $editorService->currentIsEditor();
        abort_unless($famousPassage->is_active || $isEditor, 404);

        if ($famousPassage->hasPublicPicturePage() || ($isEditor && $famousPassage->scenes()->exists())) {
            return $this->showPicturePage($famousPassage);
        }

        $translation = $this->translationService->getDefaultTranslation();
        $verseContainers = $this->famousPassageService->verses($famousPassage, $translation);

        return view('famousPassages.show', [
            'passage' => $famousPassage,
            'translation' => $translation,
            'verseContainers' => $verseContainers,
            'translationRows' => $this->famousPassageService->translationRows($famousPassage),
            'magisterUrl' => $this->magisterUrl(),
            'pageTitle' => $famousPassage->seo_title ?: "{$famousPassage->displayName()} – szöveg, magyarázat, fordítások",
            'teaser' => $famousPassage->seo_description
                ?: Str::limit($famousPassage->introduction ?: $this->textService->getTeaser($verseContainers), 300, '…', true),
        ]);
    }

    private function showPicturePage(FamousPassage $famousPassage): View
    {
        $page = $this->pericopePageService->build($famousPassage);
        $teaser = $famousPassage->seo_description ?: Str::limit(
            (string) ($famousPassage->introduction ?: $this->famousPassageService->quotedText($famousPassage->reference)),
            200,
            '…',
            true,
        );

        return view('famousPassages.pericope', [
            'passage' => $famousPassage,
            'page' => $page,
            'isPublic' => $famousPassage->hasPublicPicturePage(),
            'related' => $this->pericopePageService->pagesToGoOnWith($famousPassage, $page['related'])->map(fn (FamousPassage $related): array => ['passage' => $related, 'picture' => $this->pericopePageService->sharePicture($related)]),
            'translationRows' => $this->famousPassageService->translationRows($famousPassage),
            'magisterUrl' => $this->magisterUrl(),
            'normalUrl' => $this->famousPassageService->defaultUrl($famousPassage->reference),
            'translation' => $this->translationService->getDefaultTranslation(),
            'pageTitle' => $famousPassage->seo_title ?: ($famousPassage->is_famous
                ? "{$famousPassage->displayName()} – szöveg, képek, magyarázat, fordítások"
                : "{$famousPassage->name} ({$famousPassage->reference}) – képekkel és háttérrel"),
            'teaser' => $teaser,
            'structuredDataJson' => $this->structuredDataJson($famousPassage, $teaser, $page['sharePicture']),
        ]);
    }

    /**
     * The page as an article with its share picture, and its place under the list of picture pages.
     */
    private function structuredDataJson(FamousPassage $famousPassage, string $teaser, ?Picture $picture): string
    {
        $url = route('famousPassages.show', $famousPassage);
        $publisher = ['@type' => 'Organization', 'name' => 'Szentírás.eu', 'url' => url('/')];
        $breadcrumbs = [
            'Szentírás.eu' => url('/'),
            'Szakaszok képekkel és háttérrel' => route('famousPassages.pictures'),
            $famousPassage->name => $url,
        ];

        return (string) json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Article',
                    'headline' => "{$famousPassage->name} ({$famousPassage->reference})",
                    'description' => $teaser,
                    'inLanguage' => 'hu',
                    'url' => $url,
                    'mainEntityOfPage' => $url,
                    'image' => $picture?->url('share'),
                    'datePublished' => $famousPassage->created_at?->toIso8601String(),
                    'dateModified' => $famousPassage->updated_at?->toIso8601String(),
                    'author' => $publisher,
                    'publisher' => $publisher,
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_map(
                        fn (string $name, string $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $name, 'item' => $item],
                        array_keys($breadcrumbs),
                        array_values($breadcrumbs),
                        array_keys(array_values($breadcrumbs)),
                    ),
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    private function magisterUrl(): ?string
    {
        return config('services.magister.brand_public') ? rtrim((string) config('services.magister.public_url'), '/') : null;
    }
}
