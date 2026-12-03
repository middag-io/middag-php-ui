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
use JsonSerializable;
use Middag\Ui\Shared\Enum\Emphasis;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * A node in the navigation tree.
 *
 * Can represent any level: group (N1), section (N2), or item (N3).
 * Serialized for the client navigation component.
 *
 * The constructor rejects an `href` whose scheme is `javascript:`, `data:` or
 * `vbscript:`, checked after removing whitespace and control characters and
 * lowercasing. Root-relative and http(s) URLs are accepted.
 *
 * @api
 */
final readonly class NavigationNode implements JsonSerializable
{
    /** Schemes that run code or embed content in the client; refused in `href`. */
    private const array UNSAFE_SCHEMES = ['javascript:', 'data:', 'vbscript:'];

    /**
     * @param string              $key           Unique dot-notation key (e.g. 'audience.segments.index')
     * @param string|Translatable $label         Display label (i18n intent or raw literal)
     * @param null|string         $icon          Client icon-set name
     * @param null|string         $href          URL (leaf nodes only); a javascript:, data: or vbscript: URL is rejected
     * @param null|string         $badge         Badge value, a hint the client shell may show (lazy-resolved before serialization)
     * @param bool                $active        Whether this node is active (server-resolved)
     * @param bool                $drilldown     Drill-down hint: a client shell may replace its navigation with the children and a back control
     * @param bool                $collapsible   Collapsible hint: a client shell may render the group with an expand/collapse toggle
     * @param bool                $defaultOpen   Whether a collapsible group starts expanded (default: false)
     * @param self[]              $children      Child nodes
     * @param int                 $weight        Sort order (lower = higher)
     * @param null|string         $capability    Opaque authorization token mapped by the adapter (not a host
     *                                           API call); node hidden if the current user lacks it
     * @param null|string         $entityType    Client-defined entity type hint (open string)
     * @param null|Emphasis       $badgeEmphasis How much the badge stands out (open vocabulary)
     * @param null|Tone           $tone          Semantic colour of the node status (open vocabulary)
     * @param null|string         $target        HTML link target (for example '_blank')
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public string $key,
        public string|Translatable $label,
        public ?string $icon = null,
        public ?string $href = null,
        public ?string $badge = null,
        public bool $active = false,
        public bool $drilldown = false,
        public bool $collapsible = false,
        public bool $defaultOpen = false,
        public array $children = [],
        public int $weight = 50,
        public ?string $capability = null,
        public ?string $entityType = null,
        public ?Emphasis $badgeEmphasis = null,
        public ?Tone $tone = null,
        public ?string $target = null,
    ) {
        $this->assertSafeHref($href);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'key' => $this->key,
            'label' => Label::serialize($this->label),
        ];

        if ($this->icon !== null) {
            $payload['icon'] = $this->icon;
        }

        if ($this->href !== null) {
            $payload['href'] = $this->href;
        }

        if ($this->badge !== null) {
            $payload['badge'] = $this->badge;
        }

        if ($this->entityType !== null) {
            $payload['entityType'] = $this->entityType;
        }

        if ($this->badgeEmphasis instanceof Emphasis) {
            $payload['badgeEmphasis'] = $this->badgeEmphasis->value;
        }

        if ($this->tone instanceof Tone) {
            $payload['tone'] = $this->tone->value;
        }

        if ($this->target !== null) {
            $payload['target'] = $this->target;
        }

        if ($this->active) {
            $payload['active'] = true;
        }

        if ($this->drilldown) {
            $payload['drilldown'] = true;
        }

        if ($this->collapsible) {
            $payload['collapsible'] = true;
        }

        if ($this->defaultOpen) {
            $payload['defaultOpen'] = true;
        }

        if ($this->children !== []) {
            $payload['children'] = array_map(
                static fn (self $child): array => $child->jsonSerialize(),
                $this->children,
            );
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
        return ['type' => 'object', 'required' => ['key', 'label'],
            'properties' => ['key' => ['type' => 'string'], 'label' => ['$ref' => '#/$defs/Label'], 'icon' => ['type' => 'string'], 'href' => ['type' => 'string'], 'badge' => ['type' => 'string'], 'entityType' => ['type' => 'string'], 'badgeEmphasis' => ['$ref' => '#/$defs/Emphasis'], 'tone' => ['$ref' => '#/$defs/Tone'], 'target' => ['type' => 'string'], 'active' => ['const' => true], 'drilldown' => ['const' => true], 'collapsible' => ['const' => true], 'defaultOpen' => ['const' => true], 'children' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/NavigationNode']]],
            'additionalProperties' => false];
    }

    private function assertSafeHref(?string $href): void
    {
        if ($href === null) {
            return;
        }

        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', $href));

        foreach (self::UNSAFE_SCHEMES as $scheme) {
            if (str_starts_with($normalized, $scheme)) {
                throw new InvalidArgumentException(sprintf('NavigationNode href must not use the %s scheme.', rtrim($scheme, ':')));
            }
        }
    }
}
