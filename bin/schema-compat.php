#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * middag-io/ui — schema compatibility gate.
 *
 * Compares schema/*.json of the working tree with the same files at the latest
 * published tag and fails on a change that breaks the wire contract: an enum
 * value removed, a new value in a control enum, a $def or property removed, a
 * property newly required, a type changed or narrowed, additionalProperties
 * tightened or propertyNames added. The accepted breaks of one release
 * candidate are listed in .github/schema-compat-exceptions.json, keyed by the
 * base tag; an entry keyed to another tag and an entry that matches no break
 * both fail the gate on a pull request (remove them).
 *
 * The event decides how strict the stale entries are. On pull_request (and on
 * an unknown or absent event) they fail. On push, schedule and
 * workflow_dispatch they only print a `::warning::` annotation and the gate
 * passes, so a release tag does not turn main red: after a release tag the
 * first pull request must clear the exceptions of the previous base. A real
 * break fails on every event.
 *
 * Usage:
 *   php bin/schema-compat.php                       # against the latest tag
 *   php bin/schema-compat.php --base=v2.0.0-rc.6    # against a given tag
 *   php bin/schema-compat.php --exceptions=<file>   # another exceptions file
 *   php bin/schema-compat.php --event=push          # event name; default: $GITHUB_EVENT_NAME
 *
 * The checkout needs the git tags (CI: fetch-depth 0).
 * Exit: 0 compatible, 1 breaks or stale exceptions, 2 the gate could not run.
 */

namespace Middag\Ui\Bin;

use Middag\Ui\Tests\Support\SchemaCompat\CompatEvent;
use Middag\Ui\Tests\Support\SchemaCompat\CompatExceptions;
use Middag\Ui\Tests\Support\SchemaCompat\GitSchemaSource;
use Middag\Ui\Tests\Support\SchemaCompat\SchemaCompatChecker;
use Throwable;

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Run `composer install` first (vendor/autoload.php missing).\n");
    exit(2);
}
require $autoload;

$options = getopt('', ['base::', 'exceptions::', 'event::']);
$base = isset($options['base']) && is_string($options['base']) ? $options['base'] : null;
$exceptionsFile = isset($options['exceptions']) && is_string($options['exceptions']) ? $options['exceptions'] : $root . '/.github/schema-compat-exceptions.json';

$event = isset($options['event']) && is_string($options['event']) ? $options['event'] : (getenv('GITHUB_EVENT_NAME') ?: null);
$lenient = CompatEvent::isLenient($event);

try {
    $source = new GitSchemaSource($root);

    if ($base === null) {
        $base = GitSchemaSource::latest($source->tags());
        if ($base === null) {
            fwrite(STDERR, "schema-compat: no published version tag found. Fetch the tags (CI: fetch-depth 0).\n");
            exit(2);
        }
    }

    $decoded = [];
    if (is_file($exceptionsFile)) {
        $decoded = json_decode((string) file_get_contents($exceptionsFile), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \RuntimeException($exceptionsFile . ' must hold a JSON object keyed by base tag.');
        }
    }

    $result = (new SchemaCompatChecker())->check(
        $base,
        $source->schemasAt($base),
        $source->schemasInTree(),
        CompatExceptions::forTag($decoded, $base),
    );
} catch (Throwable $throwable) {
    fwrite(STDERR, 'schema-compat: ' . $throwable->getMessage() . "\n");
    exit(2);
}

$passed = $result->passed($lenient);
fwrite($passed ? STDOUT : STDERR, $result->report($lenient));
exit($passed ? 0 : 1);
