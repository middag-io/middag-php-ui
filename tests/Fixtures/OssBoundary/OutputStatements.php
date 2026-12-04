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

// Negative fixture: the package never writes output or stops the request.
final class OutputStatements
{
    public function write(): never
    {
        echo 'x';
        print 'y';
        exit(1);
    }

    public function stop(): never
    {
        die('z');
    }
}
