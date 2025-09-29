<?php

namespace App\Events;

use App\Models\Sale;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SaleCreated
{
    use Dispatchable, SerializesModels;

    public $sale;

    /**
     * Créer une nouvelle instance de l'événement.
     */
    public function __construct(Sale $sale)
    {
        $this->sale = $sale;
    }
}