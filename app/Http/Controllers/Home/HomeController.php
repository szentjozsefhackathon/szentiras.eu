<?php

namespace SzentirasHu\Http\Controllers\Home;

use Illuminate\Support\Carbon;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Models\DailyReading;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Service\FamousPassage\PericopePageService;

/**
 *
 * Controller for the home page.
 * Note that many parts on the home view are coming from view composers.
 */
class HomeController extends Controller
{

    function __construct(protected TranslationRepository $translationRepository, protected PericopePageService $pericopePageService)
    {
    }

    public function index()
    {
        $todayReadings = DailyReading::availableOn(Carbon::today());

        return \View::make("home", [
            'pageTitle' => 'Biblia online – a Szentírás katolikus és protestáns fordításokban',
            'teaser' => 'Olvasd és keresd a Bibliát online, ingyen: a teljes Szentírás magyarul, katolikus és protestáns fordításokban, a görög Újszövetséggel és MI kereséssel.',
            'cathBibles' => $this->translationRepository->getByDenom('katolikus'),
            'otherBibles' => $this->translationRepository->getByDenom('protestáns'),
            'fullQuickSearch' => true,
            'hideLeftColumn' => true,
            'defaultTranslationPath' => '/'.config('settings.defaultTranslationAbbrev'),
            'todayDailyReadings' => $todayReadings,
            'todayPicturePages' => $todayReadings->toBase()
                ->flatMap(fn (DailyReading $reading): array => $reading->processed_refs ?? [])
                ->map(fn (string $reference): ?FamousPassage => $this->pericopePageService->findByReference($reference))
                ->filter()
                ->unique('id')
                ->map(fn (FamousPassage $passage): array => ['passage' => $passage, 'picture' => $this->pericopePageService->sharePicture($passage)])
                ->values(),
            'famousPassages' => FamousPassage::query()->active()->famous()->get(['id', 'slug', 'name', 'alternative_names', 'reference']),
        ]);
    }

}