<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Les commandes Artisan fournies par votre application.
     *
     * @var array
     */
    protected $commands = [
        Commands\CheckAlerts::class,
    ];

    /**
     * Définir le planning des commandes de l'application.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Vérifier les alertes toutes les heures
        $schedule->command('alerts:check')
                ->hourly()
                ->withoutOverlapping()
                ->runInBackground();

        // Nettoyage des anciennes notifications une fois par semaine
        $schedule->call(function () {
            \App\Services\NotificationService::cleanupOldNotifications(60); // 60 jours
        })->weekly();
    }

    /**
     * Enregistrer les commandes pour l'application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}