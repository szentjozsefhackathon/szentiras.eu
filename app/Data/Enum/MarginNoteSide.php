<?php

namespace SzentirasHu\Data\Enum;

/**
 * The background of the text (places, objects, customs) stands on its left, what grew out of it
 * (parallels, paintings, the Catechism) on its right.
 */
enum MarginNoteSide: string
{
    case Left = 'left';
    case Right = 'right';
}
