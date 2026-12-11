<?php

namespace App\Providers;

use App\Models\Ajuste;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_CO.UTF-8', 'es_ES.UTF-8', 'es');

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Blade::directive('pesos', fn ($e) => "<?php echo \\App\\Support\\Formato::pesos($e); ?>");

        View::composer('*', function ($view) {
            try {
                $negocio = Ajuste::todos();
            } catch (\Throwable) {
                $negocio = config('zapateria');
            }
            $view->with('negocio', $negocio);
        });
    }
}
