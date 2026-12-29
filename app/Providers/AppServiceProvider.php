<?php

namespace App\Providers;

use App\Domains\Assessment\Models\DetailNilai;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Observers\ReportCardDetailNilaiObserver;
use App\Domains\ReportCard\Observers\ReportCardNilaiObserver;
use App\Domains\ReportCard\Observers\ReportCardWaliContentObserver;
use App\View\Composers\AcademicPeriodContextComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DetailNilai::observe(ReportCardDetailNilaiObserver::class);
        Nilai::observe(ReportCardNilaiObserver::class);
        Rapor::observe(ReportCardWaliContentObserver::class);

        View::composer(
            ['components.it-support-layout', 'layouts.app'],
            AcademicPeriodContextComposer::class
        );
    
        if ($this->app->environment('production') || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        };
    }
    
}
