<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\View\View;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Service\Greek\GreekReadingCourse;

class GreekReadingController extends Controller
{
    /**
     * The first lesson of the Greek course, which teaches the letters from John 1:1-2.
     */
    public function index(GreekReadingCourse $course): View
    {
        return view('greekText.reading', [
            'words' => $course->words(),
            'verses' => $course->verses(),
            'steps' => $course->steps(),
            'alone' => $course->aloneStep(),
            'gifts' => $course->gifts(),
            'teaser' => 'Görög olvasólecke kezdőknek: az első betűk és szavak János evangéliumának első két verséből.',
        ]);
    }
}
