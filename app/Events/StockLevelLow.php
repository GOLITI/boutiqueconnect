<?php

namespace App\Events;

use App\Models\Product;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockLevelLow
{
    use Dispatchable, SerializesModels;

    public $product;

    /**
     * Créer une nouvelle instance de l'événement.
     */
    public function __construct(Product $product)
    {
        $this->product = $product;
    }
}