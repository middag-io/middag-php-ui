<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Navigation;

use InvalidArgumentException;
use Middag\Ui\Navigation\Contract\BreadcrumbInterface;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * A single breadcrumb trail entry: label plus optional href.
 *
 * The constructor rejects an `href` that uses the `javascript:`, `data:` or
 * `vbscript:` scheme.
 *
 * @api
 */
final readonly class Breadcrumb implements BreadcrumbInterface
{
    /**
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public string|Translatable $label,
        public ?string $href = null,
        public bool $external = false,
    ) {
        UrlSchemeGuard::assertSafe($href, 'Breadcrumb href');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = ['label' => Label::serialize($this->label)];

        if ($this->href !== null) {
            $payload['href'] = $this->href;
        }

        if ($this->external) {
            $payload['external'] = true;
        }

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['label'],
            'properties' => ['label' => ['$ref' => '#/$defs/Label'], 'href' => ['type' => 'string'], 'external' => ['const' => true]],
            'additionalProperties' => false];
    }
}
