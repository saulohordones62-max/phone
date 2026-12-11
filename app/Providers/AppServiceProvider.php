<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Device;
use App\Models\FinancialEntry;
use App\Models\Product;
use App\Models\ServiceOrder;
use App\Models\TechnicalDoc;
use App\Models\User;
use App\Policies\TeamRecordPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        foreach ([Client::class, Device::class, ServiceOrder::class, Product::class, FinancialEntry::class, TechnicalDoc::class, User::class] as $model) {
            Gate::policy($model, TeamRecordPolicy::class);
        }
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
