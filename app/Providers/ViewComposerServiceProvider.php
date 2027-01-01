<?php
/**
 */

namespace SzentirasHu\Providers;

use Illuminate\Support\ServiceProvider;
use SzentirasHu\Http\ViewComposers\BookNavigationComposer;

class ViewComposerServiceProvider extends ServiceProvider
{

    public function boot(): void
    {
        view()->composer('menu', 'SzentirasHu\\Http\\ViewComposers\\MenuComposer');
        view()->composer('bookAbbrevList', '\\SzentirasHu\\Http\\ViewComposers\\BookAbbrevListComposer');
        view()->composer(['bookNavigation', 'textDisplay.bookDirectory', 'kaldi1626.books'], BookNavigationComposer::class);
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