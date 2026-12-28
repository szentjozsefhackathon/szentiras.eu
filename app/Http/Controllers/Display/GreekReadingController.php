<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\View\View;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Service\Greek\GreekReadingCourse;

class GreekReadingController extends Controller
{
    /**
     * A lesson of the Greek course, which teaches reading from the text of the New Testament itself.
     */
    public function show(GreekReadingCourse $course, int $number = 1): View
    {
        $lesson = $course->lesson($number);
        abort_if($lesson === null, 404);

        return view('greekText.reading', [
            'number' => $number,
            'lesson' => $lesson,
            'letters' => $course->lettersUpTo($number),
            'learnedWords' => $course->wordsUpTo($number),
            'lessonNumbers' => $course->numbers(),
            'teaser' => $lesson['teaser'],
        ]);
    }
}
