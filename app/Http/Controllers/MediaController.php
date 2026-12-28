<?php

namespace SzentirasHu\Http\Controllers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Log;
use Storage;
use Symfony\Component\Mime\MimeTypes;
use SzentirasHu\Models\Media;

class MediaController extends Controller
{
    /**
     * An uploaded file gets a new uuid each time, so browsers and the CDN may keep the picture for good.
     */
    public function show($uuid)
    {
        if (! Str::isUuid($uuid)) {
            abort(404);
        }
        $record = Media::where('uuid', $uuid)->with('mediaType')->firstOrFail();
        // Check if image path exists
        $imagePath = "media/{$record->id}";
        if (!Storage::exists($imagePath)) {
            Log::debug("Image not found: $imagePath");            
            abort(404, 'Image not found.');
        }
        $file = Storage::get($imagePath);
        $mimeType = $record->mime_type;
        $brand = Config::get('settings.brand.domain');
        $mimeTypes = new MimeTypes();
        $extension = $mimeTypes->getExtensions($mimeType)[0];
        $fileName = "{$brand}_{$record->usx_code}_{$record->chapter}_{$record->verse}_{$record->mediaType->name}.{$extension}";
        // Return the image as a response
        return response($file, 200)
                  ->header('Content-Type', $mimeType)
                  ->header('Cache-Control', 'public, max-age=31536000, immutable')
                  ->header('Content-Disposition', 'inline; filename="' . $fileName . '"');
    }
}
