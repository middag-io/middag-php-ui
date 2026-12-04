<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support\SchemaCompat;

/**
 * Compares every schema file of the base tag with the same file of the
 * working tree and applies the accepted exceptions.
 *
 * @internal
 */
final readonly class SchemaCompatChecker
{
    public function __construct(private SchemaComparer $comparer = new SchemaComparer()) {}

    /**
     * @param array<string, array<string, mixed>> $baseFiles schema by file name at the base tag
     * @param array<string, array<string, mixed>> $headFiles schema by file name in the working tree
     */
    public function check(string $baseTag, array $baseFiles, array $headFiles, CompatExceptions $exceptions): CompatResult
    {
        ksort($baseFiles);
        $found = [];
        $files = [];

        foreach ($baseFiles as $file => $base) {
            $files[] = $file;

            if (!isset($headFiles[$file])) {
                $break = new SchemaBreak('file-removed', '#', 'schema file removed');
                $found[$break->id()] = ['break' => $break, 'files' => [$file]];

                continue;
            }

            foreach ($this->comparer->compare($base, $headFiles[$file]) as $break) {
                $found[$break->id()]['break'] = $break;
                $found[$break->id()]['files'][] = $file;
            }
        }

        $accepted = [];
        $unaccepted = [];
        foreach ($found as $id => $entry) {
            $reason = $exceptions->reason($entry['break']);
            if ($reason === null) {
                $unaccepted[$id] = $entry;
            } else {
                $accepted[$id] = $entry + ['reason' => $reason];
            }
        }

        return new CompatResult(
            $baseTag,
            $files,
            $unaccepted,
            $accepted,
            $exceptions->unused(array_column($found, 'break')),
            $exceptions->otherTags(),
        );
    }
}
