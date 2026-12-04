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

use InvalidArgumentException;
use RuntimeException;

/**
 * Reads the schema files of a published tag from git and finds the latest tag.
 *
 * @internal
 */
final readonly class GitSchemaSource
{
    private const string TAG_PATTERN = '/^v?(\d+)\.(\d+)\.(\d+)(?:-([0-9A-Za-z.-]+))?(?:\+[0-9A-Za-z.-]+)?$/';

    public function __construct(private string $repository) {}

    /**
     * The highest semantic version among the tags, a pre-release below its release.
     *
     * @param list<string> $tags
     */
    public static function latest(array $tags): ?string
    {
        $latest = null;

        foreach ($tags as $tag) {
            if (preg_match(self::TAG_PATTERN, $tag) !== 1) {
                continue;
            }

            if ($latest === null || self::compareVersions($tag, $latest) > 0) {
                $latest = $tag;
            }
        }

        return $latest;
    }

    public static function compareVersions(string $left, string $right): int
    {
        if (preg_match(self::TAG_PATTERN, $left, $a) !== 1 || preg_match(self::TAG_PATTERN, $right, $b) !== 1) {
            throw new InvalidArgumentException(sprintf('Not a semantic version tag: "%s" or "%s".', $left, $right));
        }

        for ($i = 1; $i <= 3; ++$i) {
            if ((int) $a[$i] !== (int) $b[$i]) {
                return (int) $a[$i] <=> (int) $b[$i];
            }
        }

        $preA = $a[4] ?? '';
        $preB = $b[4] ?? '';
        if ($preA === $preB) {
            return 0;
        }

        // A release is above any of its pre-releases.
        if ($preA === '' || $preB === '') {
            return $preA === '' ? 1 : -1;
        }

        $partsA = explode('.', $preA);
        $partsB = explode('.', $preB);
        foreach ($partsA as $index => $partA) {
            if (!isset($partsB[$index])) {
                return 1;
            }

            $partB = $partsB[$index];
            if ($partA === $partB) {
                continue;
            }

            $numericA = ctype_digit($partA);
            $numericB = ctype_digit($partB);
            if ($numericA && $numericB) {
                return (int) $partA <=> (int) $partB;
            }

            if ($numericA !== $numericB) {
                return $numericA ? -1 : 1;
            }

            return strcmp($partA, $partB) <=> 0;
        }

        return count($partsA) <=> count($partsB);
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return array_values(array_filter(explode("\n", $this->git(['tag', '--list']))));
    }

    /**
     * @return array<string, array<string, mixed>> decoded schema by file name at the tag
     */
    public function schemasAt(string $tag, string $directory = 'schema'): array
    {
        $names = $this->git(['ls-tree', '--name-only', $tag . ':' . $directory]);
        $files = [];

        foreach (array_filter(explode("\n", $names)) as $name) {
            if (!str_ends_with($name, '.json')) {
                continue;
            }

            $files[$name] = $this->decode($this->git(['show', $tag . ':' . $directory . '/' . $name]), $tag . ':' . $name);
        }

        if ($files === []) {
            throw new RuntimeException(sprintf('Tag %s has no %s/*.json.', $tag, $directory));
        }

        return $files;
    }

    /**
     * @return array<string, array<string, mixed>> decoded schema by file name in the working tree
     */
    public function schemasInTree(string $directory = 'schema'): array
    {
        $files = [];
        foreach (glob($this->repository . '/' . $directory . '/*.json') ?: [] as $path) {
            $files[basename($path)] = $this->decode((string) file_get_contents($path), $path);
        }

        return $files;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $json, string $origin): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new RuntimeException(sprintf('%s is not a JSON object.', $origin));
        }

        return $decoded;
    }

    /**
     * @param list<string> $arguments
     */
    private function git(array $arguments): string
    {
        $process = proc_open(['git', '-C', $this->repository, ...$arguments], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start git.');
        }

        $output = (string) stream_get_contents($pipes[1]);
        $error = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        if (proc_close($process) !== 0) {
            throw new RuntimeException(sprintf('git %s failed: %s', implode(' ', $arguments), trim($error)));
        }

        return $output;
    }
}
