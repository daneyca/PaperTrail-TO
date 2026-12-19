<?php

namespace App\Providers;

use App\Models\CompetitiveBiddingSignatureDocument;
use App\Observers\CompetitiveBiddingSignatureDocumentObserver;
use App\Services\BiddingSignatoryDirectory;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(BiddingSignatoryDirectory::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        CompetitiveBiddingSignatureDocument::observe(CompetitiveBiddingSignatureDocumentObserver::class);
        Paginator::defaultView('vendor.pagination.papertrail');
    }
}
