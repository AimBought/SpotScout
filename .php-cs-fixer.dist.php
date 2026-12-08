<?php

declare(strict_types=1);

/*
 * Formatowanie kodu PHP: standard PSR-12 oraz uporządkowane importy, pojedyncze cudzysłowy
 * i przecinek po ostatnim elemencie listy zapisanej w kilku liniach (dopisanie elementu zmienia jedną linię).
 * Narzędzie uruchamia się z oficjalnego obrazu Dockera, bez instalowania go w projekcie:
 *
 *   docker run --rm -v "${PWD}:/code" -w /code ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.3 check
 *
 * Szablony widoków (public/views) zawierają HTML z wstawkami PHP, więc nie są formatowane tym narzędziem.
 */

$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/src', __DIR__ . '/tests', __DIR__ . '/bin', __DIR__ . '/translations'])
    ->append([__DIR__ . '/public/index.php', __DIR__ . '/config.php', __FILE__]);

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arguments', 'arrays', 'match', 'parameters']],
    ])
    ->setFinder($finder)
    ->setCacheFile(sys_get_temp_dir() . '/spotscout-php-cs-fixer.cache');
