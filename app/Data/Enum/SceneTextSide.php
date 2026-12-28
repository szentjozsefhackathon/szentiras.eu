<?php

namespace SzentirasHu\Data\Enum;

/**
 * Where the quotation stands on the picture on wide screens; on phones it is always at the bottom.
 */
enum SceneTextSide: string
{
    case Left = 'left';
    case Right = 'right';
    case Top = 'top';
    case Bottom = 'bottom';
}
