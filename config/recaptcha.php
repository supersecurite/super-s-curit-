<?php

/*
|--------------------------------------------------------------------------
| Google reCAPTCHA v2
|--------------------------------------------------------------------------
|
| Protection des formulaires publics (contact, candidature carrières).
|
| Obligatoire en production pour afficher le widget :
|   RECAPTCHA_ENABLED=true
|   RECAPTCHA_SITE_KEY=…
|   RECAPTCHA_SECRET_KEY=…
|   RECAPTCHA_USE_TEST_KEYS=false
|
| En local Herd (domaine .test) : RECAPTCHA_USE_TEST_KEYS=true pour les
| clés de test Google (tout domaine). Enregistrez les domaines réels sur
| la clé de production dans la console Google reCAPTCHA.
|
| Après toute modification des variables : php artisan config:clear
| (ou config:cache en prod).
|
| @see https://developers.google.com/recaptcha/docs/faq
|
*/

$useTestKeys = filter_var(
    env('RECAPTCHA_USE_TEST_KEYS', false),
    FILTER_VALIDATE_BOOLEAN
);

$enabled = filter_var(
    env('RECAPTCHA_ENABLED', false),
    FILTER_VALIDATE_BOOLEAN
);

/** Clés de test Google — toujours acceptées, affichent un bandeau « for testing purposes ». */
$testSiteKey = '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI';
$testSecretKey = '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe';

$siteKey = $useTestKeys ? $testSiteKey : env('RECAPTCHA_SITE_KEY');
$secretKey = $useTestKeys ? $testSecretKey : env('RECAPTCHA_SECRET_KEY');

return [

    /*
    | Sans clés utilisables, on force enabled=false pour ne pas afficher
    | un widget cassé ni exiger un token côté validation.
    */
    'enabled' => $enabled && filled($siteKey) && filled($secretKey),

    'use_test_keys' => $useTestKeys,

    'site_key' => $siteKey,

    'secret_key' => $secretKey,

    'language' => env('RECAPTCHA_LANGUAGE', env('APP_LOCALE', 'fr')),

];
