<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Http\Response;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Service\News\BibleSocietyNewsService;

/**
 * The news list as an HTML fragment. Without news the answer is empty and is not cached by the CDN.
 */
class BibleSocietyNewsController extends Controller
{
    public function __construct(
        protected BibleSocietyNewsService $bibleSocietyNewsService
    ) {}

    public function __invoke(): Response
    {
        $items = $this->bibleSocietyNewsService->latest();

        return $items === []
            ? response()->noContent()
            : response()->view('partials.bibleSocietyNews', ['items' => $items]);
    }
}
