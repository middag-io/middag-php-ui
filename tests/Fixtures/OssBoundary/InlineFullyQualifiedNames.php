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

// Negative fixture: never loaded by src. Each line reaches outside the package.
final class InlineFullyQualifiedNames
{
    public function reach(): void
    {
        \core\output\renderer::make();
        new \Psr\Log\NullLogger();
        $x = new \Symfony\Component\HttpFoundation\Response();
        $x instanceof \Vendor\Thing;
        \wpdb::query();
    }
}
