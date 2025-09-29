<?php

namespace App\Events;

use App\Models\Credit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CreditCreated
{
    use Dispatchable, SerializesModels;

    public $credit;

    /**
     * Créer une nouvelle instance de l'événement.
     */
    public function __construct(Credit $credit)
    {
        $this->credit = $credit;
    }
}