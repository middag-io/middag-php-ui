<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Support;

/**
 * The URLs every URL field of the contract must refuse and accept, as data
 * providers for a test that uses this trait.
 *
 * @internal
 */
trait ProvidesUrlSchemeCases
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];

        yield 'mixed case with leading space' => [' JaVaScRiPt:x'];

        yield 'data' => ['data:text/html,x'];

        yield 'vbscript' => ['vbscript:x'];

        yield 'tab inside the scheme' => ["java\tscript:alert(1)"];

        yield 'control character prefix' => ["\x01javascript:alert(1)"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function safeUrls(): iterable
    {
        yield 'path' => ['/path'];

        yield 'https' => ['https://x'];

        yield 'mailto' => ['mailto:a@example.test'];
    }
}
