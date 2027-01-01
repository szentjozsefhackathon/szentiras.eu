<?php

namespace SzentirasHu\Models;

use Database\Factories\Kaldi1626VerseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A verse of the Káldi Bible of 1626: `original` keeps the letters of the print, `normalized` is the
 * same text in today's spelling.
 */
class Kaldi1626Verse extends Model
{
    /** @use HasFactory<Kaldi1626VerseFactory> */
    use HasFactory;

    protected $table = 'kaldi1626_verses';

    protected $guarded = [];
}
