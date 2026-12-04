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
 * The outcome of comparing the schema files of two versions.
 *
 * @internal
 */
final readonly class CompatResult
{
    /**
     * @param list<string>                                                                  $files      compared files
     * @param array<string, array{break: SchemaBreak, files: list<string>}>                 $unaccepted breaks no exception covers, by id
     * @param array<string, array{break: SchemaBreak, files: list<string>, reason: string}> $accepted   breaks an exception covers, by id
     * @param list<string>                                                                  $stale      exceptions that name no break
     * @param list<string>                                                                  $otherTags  tags other than the base that still list exceptions
     */
    public function __construct(
        public string $baseTag,
        public array $files,
        public array $unaccepted,
        public array $accepted,
        public array $stale,
        public array $otherTags = [],
    ) {}

    /**
     * @param bool $lenient a stale exception or one keyed to another tag only warns (push, schedule, manual run);
     *                      a break no exception covers fails either way
     */
    public function passed(bool $lenient = false): bool
    {
        if ($this->unaccepted !== []) {
            return false;
        }

        return $lenient || ($this->stale === [] && $this->otherTags === []);
    }

    /**
     * @param bool $lenient report a stale exception as a GitHub `::warning::` annotation instead of a failure
     */
    public function report(bool $lenient = false): string
    {
        // A GitHub annotation must start the line.
        $marker = $lenient ? '::warning::schema-compat: ' : '  ';
        $hint = $lenient ? 'clear it before the next pull request' : 'remove it';

        $lines = [
            sprintf('schema-compat: working tree against %s', $this->baseTag),
            'files compared: ' . implode(', ', $this->files),
            '',
            sprintf('accepted breaks (%d)', count($this->accepted)),
        ];

        foreach ($this->accepted as $id => $entry) {
            $lines[] = sprintf('  [accepted] %s -- %s', $id, $entry['reason']);
        }

        $lines[] = '';
        $lines[] = sprintf('breaks (%d)', count($this->unaccepted));
        foreach ($this->unaccepted as $id => $entry) {
            $lines[] = sprintf('  [break] %s -- %s (%s)', $id, $entry['break']->detail, implode(', ', $entry['files']));
        }

        $lines[] = '';
        $lines[] = sprintf('stale exceptions (%d)', count($this->stale));
        foreach ($this->stale as $id) {
            $lines[] = sprintf('%s[stale] %s -- the exception matches no break; %s', $marker, $id, $hint);
        }

        $lines[] = '';
        $lines[] = sprintf('exceptions keyed to another tag (%d)', count($this->otherTags));
        foreach ($this->otherTags as $tag) {
            $lines[] = sprintf('%s[stale] exceptions keyed to %s, but the base is %s; %s', $marker, $tag, $this->baseTag, $lenient ? 'clear them before the next pull request' : 'remove them');
        }

        $lines[] = '';
        $lines[] = $this->passed($lenient) ? 'result: PASS' : 'result: FAIL';

        return implode("\n", $lines) . "\n";
    }
}
