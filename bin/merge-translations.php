<?php

declare(strict_types=1);

/*
 * Developer helper: merges flat, dot-separated keys from a PHP file into the nested
 * translation catalogues, e.g.
 *   php bin/merge-translations.php translations/_new.php
 * where the file returns ['de' => ['cart.title' => 'Warenkorb', …], 'en' => […]].
 * Existing keys are overwritten, the result is sorted and written back as YAML.
 */

use Symfony\Component\Yaml\Yaml;

require dirname(__DIR__).'/vendor/autoload.php';

$source = $argv[1] ?? null;
if (null === $source || !is_file($source)) {
    fwrite(\STDERR, "Usage: php bin/merge-translations.php <file.php>\n");
    exit(1);
}

/** @var array<string, array<string, string>> $new */
$new = require $source;

foreach ($new as $locale => $messages) {
    $file = dirname(__DIR__).'/translations/messages+intl-icu.'.$locale.'.yaml';
    /** @var array<string, mixed> $catalogue */
    $catalogue = is_file($file) ? (Yaml::parseFile($file) ?? []) : [];

    foreach ($messages as $key => $value) {
        $node = &$catalogue;
        $parts = explode('.', $key);
        $last = array_pop($parts);
        foreach ($parts as $part) {
            if (!isset($node[$part]) || !is_array($node[$part])) {
                $node[$part] = [];
            }
            $node = &$node[$part];
        }
        $node[$last] = $value;
        unset($node);
    }

    $sort = static function (array &$array) use (&$sort): void {
        ksort($array);
        foreach ($array as &$value) {
            if (is_array($value)) {
                $sort($value);
            }
        }
    };
    $sort($catalogue);

    file_put_contents($file, Yaml::dump($catalogue, 10, 4, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK));
    echo sprintf("%s: %d keys merged\n", $locale, count($messages));
}
