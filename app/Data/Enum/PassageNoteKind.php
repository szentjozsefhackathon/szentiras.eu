<?php

namespace SzentirasHu\Data\Enum;

/**
 * A note beside the text is either a fact written by us (with its source) or an exact
 * quotation, which is read from the Bible text itself.
 */
enum PassageNoteKind: string
{
    case Fact = 'fact';
    case Quotation = 'quotation';
}
