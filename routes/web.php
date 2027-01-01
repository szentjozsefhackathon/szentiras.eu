<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use SzentirasHu\Http\Controllers\Ai\AiController;
use SzentirasHu\Http\Controllers\Auth\AnonymousIdController;
use SzentirasHu\Http\Controllers\Display\BibleSocietyNewsController;
use SzentirasHu\Http\Controllers\Display\GreekDictionaryController;
use SzentirasHu\Http\Controllers\Display\GreekReadingController;
use SzentirasHu\Http\Controllers\Display\GreekTextController;
use SzentirasHu\Http\Controllers\Display\GreekVerseAnalysisController;
use SzentirasHu\Http\Controllers\Display\HebrewDictionaryController;
use SzentirasHu\Http\Controllers\Display\HebrewReadingController;
use SzentirasHu\Http\Controllers\Display\HebrewTextController;
use SzentirasHu\Http\Controllers\Display\Kaldi1626Controller;
use SzentirasHu\Http\Controllers\Display\Kaldi1626PageController;
use SzentirasHu\Http\Controllers\Display\TextDisplayController;
use SzentirasHu\Http\Controllers\Editor\AnonymousIdEditorController;
use SzentirasHu\Http\Controllers\Editor\ApiKeyController;
use SzentirasHu\Http\Controllers\Editor\ThemeController;
use SzentirasHu\Http\Controllers\Editor\CommentaryEditorController;
use SzentirasHu\Http\Controllers\Editor\StrongWordEditorController;
use SzentirasHu\Http\Controllers\Editor\VerseFixEditorController;
use SzentirasHu\Http\Controllers\Editor\ContactMessageEditorController;
use SzentirasHu\Http\Controllers\Editor\FamousPassageController as EditorFamousPassageController;
use SzentirasHu\Http\Controllers\Editor\GuideController as EditorGuideController;
use SzentirasHu\Http\Controllers\Contact\ContactController;
use SzentirasHu\Http\Controllers\Contact\InboxController;
use SzentirasHu\Http\Controllers\Home\HomeController;
use SzentirasHu\Http\Controllers\FamousPassageController;
use SzentirasHu\Http\Controllers\GuideController;
use SzentirasHu\Http\Controllers\GuideSitemapController;
use SzentirasHu\Http\Controllers\MediaController;
use SzentirasHu\Http\Controllers\PictureController;
use SzentirasHu\Http\Controllers\Profile\ApiKeyController as ProfileApiKeyController;
use SzentirasHu\Http\Controllers\Tools\ToolsController;
use SzentirasHu\Http\Controllers\Tools\MemoryGameController;
use SzentirasHu\Http\Controllers\Tools\OnlineMemoryGameController;
use SzentirasHu\Http\Controllers\Tools\GuessTheBookController;
use SzentirasHu\Http\Controllers\Tools\GuessTheMissingWordController;
use SzentirasHu\Http\Controllers\Tools\VerseScrambleController;
use SzentirasHu\Http\Controllers\Tools\WordFromNextVerseController;
use SzentirasHu\Http\Controllers\Tools\QuizGameController;
use SzentirasHu\Http\Middleware\RedirectLowerCaseTranslationAbbrev;
use SzentirasHu\Models\Media;
use SzentirasHu\Service\FamousPassage\PictureStorage;

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It's a breeze. Simply tell Laravel the URIs it should respond to
| and give it the controller to call when that URI is requested.
|
*/

// Subdomain redirect: ujszov.szentiras.eu → szentiras.eu/GNT (temporary, easy to swap later)
Route::domain('ujszov.szentiras.eu')->group(function () {
    Route::redirect('{path?}', 'https://szentiras.eu/GNT', 302)->where('path', '.*');
});

Route::get('/', [ HomeController::class, 'index' ]);

Route::get('/sitemap.xml', [\SzentirasHu\Http\Controllers\SitemapController::class, 'index']);
Route::get('/sitemap-guides.xml', GuideSitemapController::class)
    ->name('sitemaps.guides')
    ->middleware('cache.headers:public;max_age=60;s_maxage=300;stale_while_revalidate=600;etag');

Route::get("/kereses", '\SzentirasHu\Http\Controllers\Search\SearchController@getIndex');
Route::post("/kereses/search", '\SzentirasHu\Http\Controllers\Search\SearchController@anySearch');
Route::post("/kereses/quicksearch", '\SzentirasHu\Http\Controllers\Search\SearchController@anySearch');
Route::get("/kereses/suggest", '\SzentirasHu\Http\Controllers\Search\SearchController@anySuggest');
Route::post("/kereses/suggest", '\SzentirasHu\Http\Controllers\Search\SearchController@anySuggest');
Route::post("/kereses/legacy", '\SzentirasHu\Http\Controllers\Search\SearchController@postLegacy');
Route::get("/kereses/suggestStrong", [ \SzentirasHu\Http\Controllers\Search\SearchController::class, 'suggestStrong']);
Route::get("/kereses/suggestGreek", [ \SzentirasHu\Http\Controllers\Search\SearchController::class, 'suggestGreek']);
Route::post("/kereses/greekSearch", '\SzentirasHu\Http\Controllers\Search\SearchController@greekSearch');


Route::get("/ai-search", '\SzentirasHu\Http\Controllers\Search\SemanticSearchController@getIndex');
Route::post("/ai-search/search", '\SzentirasHu\Http\Controllers\Search\SemanticSearchController@anySearch')
    ->middleware('throttle:100,1');
Route::post("/ai-search/stream", '\SzentirasHu\Http\Controllers\Search\SemanticSearchController@streamSearch')
    ->middleware('throttle:100,1');

Route::get("/ai-tool/{translationAbbrev}/{refString}", [AiController::class, 'getAiToolPopover']);
Route::get("/ai-greek/find-all/{strongNumber}/{offset?}", [AiController::class, 'getAllInstancesOfGreekWord']);
Route::get("/ai-greek-verse/{usx_code}/{chapter}/{verse}", [AiController::class, 'getGreekVerseWordTranslations']);
Route::get("/ai-greek/{usx_code}/{chapter}/{verse}/{i}", [AiController::class, 'getGreekWordPanel']);

Route::post('/searchbible.php', '\SzentirasHu\Http\Controllers\Search\SearchController@postLegacy');

/** API */
Route::get("/api", '\SzentirasHu\Http\Controllers\Api\ApiController@getIndex')
    ->middleware('throttle:600,1');

Route::get('/info', '\SzentirasHu\Http\Controllers\Home\InfoController@getIndex');
Route::get('/impresszum', '\SzentirasHu\Http\Controllers\Home\InfoController@mission');
Route::get('/informaciok', '\SzentirasHu\Http\Controllers\Home\InfoController@informaciok');
Route::get('/rolunk', '\SzentirasHu\Http\Controllers\Home\InfoController@about');
Route::get('/utmutatok', [GuideController::class, 'index'])->name('guides.index');
Route::get('/utmutatok/{guide}', [GuideController::class, 'show'])->name('guides.show');
Route::get('/szakasz', [FamousPassageController::class, 'index'])->name('famousPassages.index');
Route::get('/szakasz/{famousPassage}', [FamousPassageController::class, 'show'])->name('famousPassages.show');
Route::get('/szakaszok-kepekkel', [FamousPassageController::class, 'pictures'])->name('famousPassages.pictures');
Route::get('/kepek/{uuid}/{size}.jpg', [PictureController::class, 'show'])
    ->withoutMiddleware('web')
    ->whereUuid('uuid')
    ->whereIn('size', PictureStorage::SIZES)
    ->name('pictures.show');

Route::get('/pdf/dialog/{translationAbbrev}/{refString}', '\SzentirasHu\Http\Controllers\Display\PdfController@getDialog');
Route::get('/pdf/ref/{translationId}/{refString}', '\SzentirasHu\Http\Controllers\Display\PdfController@getRef');

Route::get('/verse-card/dialog/{translationAbbrev}/{refString}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@getDialog');
Route::post('/verse-card/find-themes', '\SzentirasHu\Http\Controllers\Display\VerseCardController@findThemes');
Route::post('/verse-card/create', '\SzentirasHu\Http\Controllers\Display\VerseCardController@createSession')->name('verse-card.create');
Route::get('/verse-card/creator/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@showCreator')->name('verse-card.creator');
Route::get('/verse-card/status/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@getStatus')->name('verse-card.status');
Route::post('/verse-card/more/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@requestMore')->name('verse-card.more');
Route::post('/verse-card/select/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@selectCandidate')->name('verse-card.select');
Route::post('/verse-card/update/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@updateAndRender')->name('verse-card.update');
Route::post('/verse-card/end/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@endSession')->name('verse-card.end');
Route::get('/verse-card/download/{sessionId}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@download')->name('verse-card.download');
Route::get('/verse-card/asset/{assetId}/{type}', '\SzentirasHu\Http\Controllers\Display\VerseCardController@serveAsset')->name('verse-card.asset');

/** Places */
Route::get('/place/{placeIds}', [TextDisplayController::class, 'showPlaceDetails'])->where('placeIds', '[0-9,]+')->middleware('noindex');

/** QR code */
Route::get('/qr/dialog/{url}', '\SzentirasHu\Http\Controllers\Display\\QrCodeController@dialog')->where('url', '.+');
Route::get('/qr/img/{url}', '\SzentirasHu\Http\Controllers\Display\\QrCodeController@index')->where('url', '.+');

Route::get('/forditasok', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showTranslationList');

Route::get('/tervek/{plan_id}/{day_number}', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showReadingPlanDay')
    ->where(['plan_id' => '.+', 'day_number' => '.+']);

Route::get('/tervek/{id}', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showReadingPlan')
    ->where('id', '.+');

Route::get('/tervek', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showReadingPlanList');

Route::get('/register', [AnonymousIdController::class, 'showAnonymousRegistrationForm'])->middleware('noindex');
Route::post('/register', [AnonymousIdController::class, 'registerAnonymousId']);

// Self-service API keys (require anonymous login).
// Declared before /profile/{PROFILE_ID} so these specific paths take precedence.
Route::middleware(['anonymousId', 'noindex'])->prefix('profile/api-keys')->name('profile.apiKeys.')->group(function () {
    Route::get('/', [ProfileApiKeyController::class, 'index'])->name('index');
    Route::get('/create', [ProfileApiKeyController::class, 'create'])->name('create');
    Route::post('/', [ProfileApiKeyController::class, 'store'])->name('store');
    Route::get('/{apiKey}', [ProfileApiKeyController::class, 'show'])->name('show');
    Route::delete('/{apiKey}', [ProfileApiKeyController::class, 'destroy'])->name('destroy');
});

Route::get('/profile/{PROFILE_ID}', [AnonymousIdController::class, 'showProfile'])
    ->middleware(['throttle:100,1', 'noindex']);
Route::get('/profile', [AnonymousIdController::class, 'showProfile'])
    ->middleware(['anonymousId', 'noindex']);
Route::get('/logout', [AnonymousIdController::class, 'logout'])
    ->middleware('anonymousId');
Route::post('/login', [AnonymousIdController::class, 'login']);
Route::get('/login', [AnonymousIdController::class, 'showLoginForm'])->middleware('noindex');

// Contact routes
Route::get('/contact', [ContactController::class, 'showForm'])->name('contact.form')->middleware('noindex');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');
Route::get('/contact/thankyou', [ContactController::class, 'thankYou'])->name('contact.thankyou')->middleware('noindex');

// Tools routes
Route::get('/tools', [ToolsController::class, 'index'])->name('tools.index');
Route::get('/tools/memorygame', [MemoryGameController::class, 'index'])->name('tools.memoryGame');
Route::post('/tools/memorygame', [MemoryGameController::class, 'index'])->name('tools.memoryGame.process');
Route::match(['get', 'post'], '/tools/guessbook', [GuessTheBookController::class, 'index']);
Route::match(['get', 'post'], '/tools/memory-game-play', [OnlineMemoryGameController::class, 'index']);
Route::match(['get', 'post'], '/tools/guess-word', [GuessTheMissingWordController::class, 'index']);
Route::match(['get', 'post'], '/tools/verse-scramble', [VerseScrambleController::class, 'index']);
Route::match(['get', 'post'], '/tools/word-from-next-verse', [WordFromNextVerseController::class, 'index']);

// Quiz game routes
Route::prefix('quiz')->name('quiz.')->group(function () {
    Route::get('/', [QuizGameController::class, 'index'])->name('index');
    Route::post('/create', [QuizGameController::class, 'createGame'])->name('create');
    Route::get('/teacher/{roomCode}', [QuizGameController::class, 'teacherView'])->name('teacher')->middleware('noindex');
    Route::get('/player/{roomCode}', [QuizGameController::class, 'playerView'])->name('player')->middleware('noindex');
    Route::get('/animals/{roomCode}', [QuizGameController::class, 'getAvailableAnimals'])->name('animals');
    Route::get('/animals-svgs', [QuizGameController::class, 'getAllAnimalSvgs'])->name('animals-svgs');
    Route::post('/join/{roomCode}', [QuizGameController::class, 'joinGame'])->name('join');
    Route::post('/start/{roomCode}', [QuizGameController::class, 'startGame'])->name('start');
    Route::post('/answer/{roomCode}', [QuizGameController::class, 'submitAnswer'])->name('answer');
    Route::post('/results/{roomCode}', [QuizGameController::class, 'showResults'])->name('results');
    Route::post('/next/{roomCode}', [QuizGameController::class, 'nextQuestion'])->name('next');
    Route::get('/state/{roomCode}', [QuizGameController::class, 'getGameState'])->name('state');
    Route::post('/end/{roomCode}', [QuizGameController::class, 'endGame'])->name('end');
});

// User inbox routes (require anonymous login)
Route::middleware(['anonymousId', 'noindex'])->group(function () {
    Route::get('/inbox', [InboxController::class, 'index'])->name('contact.inbox');
    Route::get('/inbox/{message}', [InboxController::class, 'showThread'])->name('contact.thread');
    Route::post('/inbox/{message}/reply', [InboxController::class, 'reply'])->name('contact.reply');
});

Route::get('/media/{uuid}', [MediaController::class, 'show'])->withoutMiddleware('web')->name('media.show');

// Editor routes
Route::middleware('editor')->group(function () {
    Route::patch('/editor/guides/reorder', [EditorGuideController::class, 'reorder'])->name('editor.guides.reorder');
    Route::patch('/editor/guides/{guide}/toggle', [EditorGuideController::class, 'toggle'])->name('editor.guides.toggle');
    Route::resource('/editor/guides', EditorGuideController::class)->names('editor.guides');
    Route::resource('/editor/famous-passages', EditorFamousPassageController::class)
        ->except('show')
        ->parameters(['famous-passages' => 'famousPassage'])
        ->names('editor.famousPassages');

    // Commentary editor (except generate which has special permissions)
    Route::prefix('editor/commentaries')->name('editor.commentaries.')->group(function () {
        Route::get('/', [CommentaryEditorController::class, 'index'])->name('index');
        Route::get('/{commentary}', [CommentaryEditorController::class, 'show'])->name('show');
        Route::get('/{commentary}/status', [CommentaryEditorController::class, 'status'])->name('status');
        Route::put('/{commentary}', [CommentaryEditorController::class, 'update'])->name('update');
        Route::delete('/{commentary}', [CommentaryEditorController::class, 'destroy'])->name('destroy');
    });

    // Anonymous IDs editor
    Route::prefix('editor/anonymous-ids')->name('editor.anonymousIds.')->group(function () {
        Route::get('/', [AnonymousIdEditorController::class, 'index'])->name('index');
    });

    // Contact messages editor
    Route::prefix('editor/contact-messages')->name('editor.contactMessages.')->group(function () {
        Route::get('/', [ContactMessageEditorController::class, 'index'])->name('index');
        Route::get('/compose/{recipient}', [ContactMessageEditorController::class, 'compose'])->name('compose');
        Route::post('/compose/{recipient}', [ContactMessageEditorController::class, 'send'])->name('send');
        Route::get('/{message}',[ContactMessageEditorController::class, 'showThread'])->name('thread');
        Route::post('/{message}/reply', [ContactMessageEditorController::class, 'reply'])->name('reply');
        Route::post('/{message}/resolve', [ContactMessageEditorController::class, 'markResolved'])->name('resolve');
        Route::post('/{message}/delete', [ContactMessageEditorController::class, 'delete'])->name('delete');
    });

    // API keys editor
    Route::prefix('editor/api-keys')->name('editor.apiKeys.')->group(function () {
        Route::get('/', [ApiKeyController::class, 'index'])->name('index');
        Route::get('/create', [ApiKeyController::class, 'create'])->name('create');
        Route::post('/', [ApiKeyController::class, 'store'])->name('store');
        Route::get('/{apiKey}', [ApiKeyController::class, 'show'])->name('show');
        Route::get('/{apiKey}/edit', [ApiKeyController::class, 'edit'])->name('edit');
        Route::put('/{apiKey}', [ApiKeyController::class, 'update'])->name('update');
        Route::delete('/{apiKey}', [ApiKeyController::class, 'destroy'])->name('destroy');
    });

    // Strong word dictionary editor
    Route::prefix('editor/strong-words')->name('editor.strongWords.')->group(function () {
        Route::get('/', [StrongWordEditorController::class, 'index'])->name('index');
        Route::get('/{strongWord}', [StrongWordEditorController::class, 'show'])->name('show');
        Route::put('/{strongWord}', [StrongWordEditorController::class, 'update'])->name('update');
        Route::post('/{strongWord}/generate', [StrongWordEditorController::class, 'generate'])->name('generate');
    });

    // Verse text fixes editor
    Route::prefix('editor/verse-fixes')->name('editor.verseFixes.')->group(function () {
        Route::get('/', [VerseFixEditorController::class, 'index'])->name('index');
        Route::get('/create', [VerseFixEditorController::class, 'create'])->name('create');
        Route::post('/', [VerseFixEditorController::class, 'store'])->name('store');
        Route::get('/{verseFix}', [VerseFixEditorController::class, 'edit'])->name('edit');
        Route::put('/{verseFix}', [VerseFixEditorController::class, 'update'])->name('update');
        Route::post('/{verseFix}/disable', [VerseFixEditorController::class, 'disable'])->name('disable');
    });

    // Themes editor
    Route::prefix('editor/themes')->name('editor.themes.')->group(function () {
        Route::get('/', [ThemeController::class, 'index'])->name('index');
        Route::get('/create', [ThemeController::class, 'create'])->name('create');
        Route::post('/', [ThemeController::class, 'store'])->name('store');
        Route::post('/test-similarity', [ThemeController::class, 'testSimilarity'])->name('testSimilarity');
        Route::get('/{theme}', [ThemeController::class, 'show'])->name('show');
        Route::get('/{theme}', [ThemeController::class, 'show'])->name('show');
        Route::get('/{theme}/edit', [ThemeController::class, 'edit'])->name('edit');
        Route::put('/{theme}', [ThemeController::class, 'update'])->name('update');
        Route::delete('/{theme}', [ThemeController::class, 'destroy'])->name('destroy');
    });
});

// Commentary generation route - allows editors OR logged-in users when config permits
Route::middleware('commentaryGeneration')->group(function () {
    Route::post('/editor/commentaries/generate', [CommentaryEditorController::class, 'generate'])->name('editor.commentaries.generate');
});

// Public API for commentary status
Route::get('/api/commentaries/status', [CommentaryEditorController::class, 'statusByReference']);

// Commentary HTML fragment, loaded client-side so verse pages stay CDN-cacheable.
// Short shared TTL so bot floods (headless browsers run the JS) collapse to a few
// origin hits; logged-in users carry the anonymous_token cookie and bypass the cache.
Route::get('/api/commentaries/content', [CommentaryEditorController::class, 'contentByReference'])
    ->middleware('cacheable:300');

// News of the Bible Society, loaded client-side so the RÚF pages stay CDN-cacheable for long.
Route::get('/api/bible-society-news', BibleSocietyNewsController::class)
    ->name('bibleSocietyNews')
    ->middleware('cacheable:3600');

// Internal API for books (used by frontend components)
Route::get('/internal-api/books/{translationAbbrev?}', [\SzentirasHu\Http\Controllers\Api\ApiController::class, 'getBooks'])
    ->middleware('same-origin');

// Media API endpoints for editors
Route::prefix('api/media')->middleware('editor')->group(function () {
    Route::get('/{id}', [\SzentirasHu\Http\Controllers\Api\MediaApiController::class, 'show']);
    Route::post('/move', [\SzentirasHu\Http\Controllers\Api\MediaApiController::class, 'move']);
    Route::delete('/{id}', [\SzentirasHu\Http\Controllers\Api\MediaApiController::class, 'delete']);
    Route::get('/{usxCode}/{chapter}/{verse}/next', [\SzentirasHu\Http\Controllers\Api\MediaApiController::class, 'getNextVerse']);
    Route::get('/{usxCode}/{chapter}/{verse}/previous', [\SzentirasHu\Http\Controllers\Api\MediaApiController::class, 'getPreviousVerse']);
});

Route::get('/gorog-szotar', [GreekDictionaryController::class, 'index'])->name('greekDictionary.index');
Route::get('/gorog-szotar/filter', [GreekDictionaryController::class, 'filter'])->name('greekDictionary.filter')->middleware('noindex');

/** Trial lessons: not linked from anywhere and kept out of the search engines. */
Route::get('/gorog-olvasas/{number?}', [GreekReadingController::class, 'show'])->name('greekReading.show')->middleware('noindex')
    ->where('number', '[1-9]\d?');

Route::get('/GNT/verse-analysis/{gepi}', GreekVerseAnalysisController::class)
    ->name('greekVerseAnalysis.show')
    ->where('gepi', '[A-Z0-9]{3}_\d+_\d+');
Route::get('/GNT/{reference?}', [GreekTextController::class, 'show'])->middleware('cacheable')->where('reference', '[^/]+');

Route::get('/heber-szotar', [HebrewDictionaryController::class, 'index'])->name('hebrewDictionary.index');
Route::get('/heber-szotar/filter', [HebrewDictionaryController::class, 'filter'])->name('hebrewDictionary.filter')->middleware('noindex');
Route::get('/heber-szotar/{hebrewWord}', [HebrewDictionaryController::class, 'show'])->name('hebrewDictionary.show')->middleware('noindex')
    ->where('hebrewWord', '\d+[a-z]?');

Route::get('/heber-olvasas', [HebrewReadingController::class, 'index'])->name('hebrewReading.index')->middleware('cacheable');

Route::get('/WLC/elemzes/{gepi}', [HebrewTextController::class, 'verseAnalysis'])->name('hebrewVerseAnalysis.show')->middleware('noindex');
Route::get('/WLC/szo/{usxCode}/{chapter}/{verse}/{i}', [HebrewTextController::class, 'word'])->name('hebrewText.word')->middleware('noindex')
    ->where(['usxCode' => '[A-Z0-9]{3}', 'chapter' => '\d{1,3}', 'verse' => '\d{1,3}', 'i' => '\d{1,3}']);
Route::get('/WLC/{reference?}', [HebrewTextController::class, 'show'])->name('hebrewText.show')->middleware('cacheable')->where('reference', '[^/]+');

Route::get('/kaldi-1626-oldal/{page}.jpg', [Kaldi1626PageController::class, 'show'])
    ->withoutMiddleware('web')
    ->whereNumber('page')
    ->name('kaldi1626.page');
Route::get('/kaldi-1626/{reference?}', [Kaldi1626Controller::class, 'show'])->name('kaldi1626.show')->middleware('cacheable')->where('reference', '[^/]+');

/** UF is superseded by RUF (issue #71) */
Route::get('/{UF_ABBREV}/{REFERENCE?}', fn (Request $request) => redirect(preg_replace('#^/uf#i', '/RUF', $request->getRequestUri()), 301))
    ->where(['UF_ABBREV' => 'UF|uf', 'REFERENCE' => '[^/]+']);

/** These should come at the end to not collide with other routes! */
Route::get('/{TRANSLATION_ABBREV}', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showTranslation')
    ->middleware([RedirectLowerCaseTranslationAbbrev::class, 'cacheable'])
    ->where('TRANSLATION_ABBREV', Config::get('settings.translationAbbrevRegex'));

Route::get('/{TRANSLATION_ABBREV}/{REFERENCE}', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showTranslatedReferenceText')
    ->middleware([RedirectLowerCaseTranslationAbbrev::class, 'cacheable'])
    ->name('textDisplay.show')
    ->where(['TRANSLATION_ABBREV' => Config::get('settings.translationAbbrevRegex'),
        'REFERENCE' => '[^/]+']);

Route::get('/{REFERENCE}', '\SzentirasHu\Http\Controllers\Display\\TextDisplayController@showReferenceText')
     ->middleware('cacheable')
     ->where('REFERENCE', '[^/]+');
Route::get('/xref/{TRANSLATION_ABBREV}/{REFERENCE}', [TextDisplayController::class, 'showXrefText'])
    ->middleware([RedirectLowerCaseTranslationAbbrev::class, 'cacheable'])
    ->where(['TRANSLATION_ABBREV' => Config::get('settings.translationAbbrevRegex'),
        'REFERENCE' => '[^/]+']);
