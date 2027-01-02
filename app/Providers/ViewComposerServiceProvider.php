<?php
/**
 */

namespace SzentirasHu\Providers;

use Illuminate\Support\ServiceProvider;
use SzentirasHu\Http\ViewComposers\BookNavigationComposer;
use SzentirasHu\Http\ViewComposers\TranslationNamesComposer;

class ViewComposerServiceProvider extends ServiceProvider
{

    public function boot(): void
    {
        view()->composer('menu', 'SzentirasHu\\Http\\ViewComposers\\MenuComposer');
        view()->composer('bookAbbrevList', '\\SzentirasHu\\Http\\ViewComposers\\BookAbbrevListComposer');
        view()->composer(['bookNavigation', 'textDisplay.bookDirectory', 'partials.bookList'], BookNavigationComposer::class);
        view()->composer(['navbar', 'textDisplay.translationSwitcher', 'textDisplay.otherTranslations'], TranslationNamesComposer::class);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register(): void
    {

    }
}