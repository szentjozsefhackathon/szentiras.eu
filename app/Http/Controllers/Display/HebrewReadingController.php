<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\View\View;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Service\Hebrew\HebrewReadingCourse;
use SzentirasHu\Service\Hebrew\HebrewTextService;

class HebrewReadingController extends Controller
{
    /**
     * The lesson that teaches reading the Hebrew letters.
     */
    public function index(HebrewReadingCourse $course, HebrewTextService $hebrewTextService): View
    {
        abort_unless(HebrewVerse::query()->exists(), 404);

        return view('hebrewText.reading', [
            'steps' => $course->steps(),
            'similarLetters' => $course->similarLetters(),
            'firstVerse' => $course->firstVerse(),
            'genesis' => $hebrewTextService->getBooks()->firstWhere('usx_code', 'GEN'),
            'teaser' => 'A héber ábécé 22 betűje és a magánhangzójelek hét lépésben: a héber betűk neve, kiejtése és olvasása bibliai szavakkal, gyakorlással, kezdőknek.',
        ]);
    }
}
