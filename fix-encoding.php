<?php

// Script pour tester et réparer les problèmes d'encodage PDF

// Désactiver l'autodetection d'encodage globalement
if (function_exists('mb_detect_order')) {
    mb_detect_order(['UTF-8', 'ISO-8859-1']);
}

// Forcer l'encodage interne
mb_internal_encoding('UTF-8');

// Désactiver l'autodetection iconv
if (function_exists('iconv_set_encoding')) {
    iconv_set_encoding('internal_encoding', 'UTF-8');
    iconv_set_encoding('output_encoding', 'UTF-8');
    iconv_set_encoding('input_encoding', 'UTF-8');
}

echo "Configuration d'encodage appliquée pour réparer les PDFs\n";
echo "mb_internal_encoding: " . mb_internal_encoding() . "\n";
echo "mb_detect_order: " . implode(', ', mb_detect_order()) . "\n";

if (function_exists('iconv_get_encoding')) {
    print_r(iconv_get_encoding());
}