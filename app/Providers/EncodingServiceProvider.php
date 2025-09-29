<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class EncodingServiceProvider extends ServiceProvider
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
        // Désactiver l'autodetection d'encodage pour éviter les erreurs iconv
        if (extension_loaded('mbstring')) {
            mb_internal_encoding('UTF-8');
            if (function_exists('mb_detect_order')) {
                mb_detect_order(['UTF-8']);
            }
        }
        
        // Configuration iconv si disponible
        if (extension_loaded('iconv')) {
            if (function_exists('iconv_set_encoding')) {
                iconv_set_encoding('internal_encoding', 'UTF-8');
                iconv_set_encoding('output_encoding', 'UTF-8');
            }
        }
        
        // Configuration par défaut de l'encodage des caractères
        if (!ini_get('default_charset')) {
            ini_set('default_charset', 'UTF-8');
        }
    }
}