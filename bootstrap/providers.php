<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\ComposerServiceProvider::class,
    App\Providers\EventServiceProvider::class,
    App\Providers\EncodingServiceProvider::class, // Réactivé - les PDFs utilisent maintenant du HTML pur
];
