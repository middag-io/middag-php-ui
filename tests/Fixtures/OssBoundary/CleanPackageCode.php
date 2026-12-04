<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Fixtures\OssBoundary;

use JsonSerializable;
use Middag\Ui\Shared\UrlSchemeGuard;

// Positive fixture: the package namespace and PHP core only.
final class CleanPackageCode implements JsonSerializable
{
    public function jsonSerialize(): array
    {
        UrlSchemeGuard::assertTree([], 'x');
        $e = new \InvalidArgumentException(sprintf('%s', 'y'));

        return ['n' => strlen('abc'), 'e' => $e instanceof \Throwable, 'max' => \PHP_INT_MAX];
    }
}
