<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Architecture;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * The published API reference holds the `@api` types only. phpDocumentor drops
 * every `@internal` symbol unless its visibility list names `internal`, so the
 * configuration must keep that value out and must read `src/` alone.
 *
 * @internal
 */
#[CoversNothing]
final class ReferenceConfigurationTest extends TestCase
{
    #[Test]
    public function referenceConfigurationNeverIncludesInternalSymbols(): void
    {
        $xml = simplexml_load_file(__DIR__ . '/../../phpdoc.dist.xml');
        self::assertInstanceOf(SimpleXMLElement::class, $xml);

        $xml->registerXPathNamespace('p', 'https://www.phpdoc.org');
        $visibilities = array_map(strval(...), $xml->xpath('//p:visibility') ?: []);
        $paths = array_map(strval(...), $xml->xpath('//p:source/p:path') ?: []);

        self::assertSame(['public'], $visibilities, 'only the public, non-@internal API is published');
        self::assertSame(['src'], $paths, 'the reference reads src/ alone');
    }
}
