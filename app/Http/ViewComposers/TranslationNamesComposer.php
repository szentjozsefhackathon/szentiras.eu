<?php

namespace SzentirasHu\Http\ViewComposers;

use Illuminate\Contracts\View\View;
use SzentirasHu\Data\TranslationNames;

/**
 * Gives the menu the names of the translations, and the chapter pages the named links to the same text elsewhere.
 */
class TranslationNamesComposer
{
    public function compose(View $view): void
    {
        $view->with([
            'translationGroups' => array_diff_key(TranslationNames::GROUPS, [TranslationNames::ORIGINAL_LANGUAGES => true]),
            'translationLinkGroups' => TranslationNames::groupLinks($view->getData()['translationLinks'] ?? []),
        ]);
    }
}
