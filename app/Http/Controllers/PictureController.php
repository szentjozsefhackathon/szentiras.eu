<?php

namespace SzentirasHu\Http\Controllers;

use Illuminate\Http\Response;
use SzentirasHu\Service\FamousPassage\PictureStorage;

/**
 * Serves the files of the pictures. The address changes with the file, so browsers and the CDN
 * may keep it; the route runs without the session, so no cookie prevents that.
 */
class PictureController extends Controller
{
    public function show(string $uuid, string $size, PictureStorage $pictureStorage): Response
    {
        $contents = $pictureStorage->get($uuid, $size);
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
