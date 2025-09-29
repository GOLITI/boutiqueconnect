<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\SaleCreated;
use App\Events\CreditCreated;
use App\Events\PaymentReceived;
use App\Events\StockLevelLow;
use App\Listeners\SendSaleNotification;
use App\Listeners\SendCreditNotification;
use App\Listeners\SendPaymentNotification;
use App\Listeners\SendStockAlertNotification;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Les mappings d'événements et de listeners pour l'application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        SaleCreated::class => [
            SendSaleNotification::class,
        ],
        CreditCreated::class => [
            SendCreditNotification::class,
        ],
        PaymentReceived::class => [
            SendPaymentNotification::class,
        ],
        StockLevelLow::class => [
            SendStockAlertNotification::class,
        ],
    ];

    /**
     * Enregistrer tous les événements pour votre application.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Déterminer si les événements et listeners doivent être découverts automatiquement.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}