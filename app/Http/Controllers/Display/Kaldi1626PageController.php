<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Http\Response;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Service\Kaldi1626\Kaldi1626PageService;

/**
 * Serves the photographs of the printed pages. The route runs without the session, so browsers and
 * the CDN may keep them.
 */
class Kaldi1626PageController extends Controller
{
    public function show(int $page, Kaldi1626PageService $pageService): Response
    {
        $contents = $pageService->get($page);
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
