<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$currentYear = date('Y');
$header = <<<"EOF"
middag-io/ui — MIDDAG UI contract builders.

@author      MIDDAG <opensource@middag.io>
@copyright   {$currentYear} MIDDAG (https://middag.io)
@license     Apache-2.0
EOF;

$finder = Finder::create()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    // Negative fixtures keep the exact code the boundary scan must reject.
    ->notPath('Fixtures/OssBoundary');

$cacheDir = __DIR__ . '/.cache';
if (!is_dir($cacheDir) && (!mkdir($cacheDir, 0755, true) && !is_dir($cacheDir))) {
    throw new RuntimeException(sprintf('Directory "%s" was not created', $cacheDir));
}

return (new Config())
    ->setCacheFile($cacheDir . '/php-cs-fixer.cache')
    ->setRiskyAllowed(true)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setRules([
        '@PSR12' => true,
        '@PhpCsFixer' => true,

        'header_comment' => [
            'header' => $header,
            'comment_type' => 'PHPDoc',
            'location' => 'after_declare_strict',
            'separate' => 'both',
        ],

        'class_attributes_separation' => [
            'elements' => [
                'const' => 'one',
                'property' => 'one',
                'method' => 'one',
                'trait_import' => 'one',
                'case' => 'one',
            ],
        ],

        'concat_space' => ['spacing' => 'one'],
        'global_namespace_import' => true,

        // The @PhpCsFixer preset injects a covers marker into every test class
        // that has none, and php_unit_attributes renders it as #[CoversNothing].
        // PHPUnit then discards the coverage of that test: the production code
        // runs, its lines are simply never credited. The coverage floor of this
        // library is aggregate line coverage, so the marker only hides work that
        // the suite already does. A test that genuinely exercises nothing under
        // src/ still carries #[CoversNothing], written by hand.
        'php_unit_test_class_requires_covers' => false,

        'is_null' => false,
        'heredoc_to_nowdoc' => false,
        'multiline_whitespace_before_semicolons' => ['strategy' => 'no_multi_line'],
        'native_function_invocation' => false,
        'no_blank_lines_after_phpdoc' => false,
        'phpdoc_no_package' => false,
        'yoda_style' => false,

        'comment_to_phpdoc' => ['ignored_tags' => ['var']],
        'no_superfluous_phpdoc_tags' => false,
    ])
    ->setFinder($finder);
