<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page;

use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Navigation\Contract\BreadcrumbInterface;
use Middag\Ui\Page\Contract\PageMetaInterface;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Translatable;

/**
 * Page identity: key, title, subtitle, breadcrumbs, and page-level actions.
 *
 * Unlike the other value objects, this class stays open for extension, so a
 * product can carry extra page-header keys in the same envelope. The rule for
 * a subclass: a subclass only adds keys and calls `parent::jsonSerialize()`.
 * It keeps every key and value the parent emits, and never removes or changes
 * one.
 *
 * @api
 */
readonly class PageMeta implements PageMetaInterface
{
    /**
     * @param array<BreadcrumbInterface> $breadcrumbs
     * @param array<ActionInterface>     $actions
     */
    public function __construct(
        public string $key,
        public string|Translatable $title,
        public string|Translatable|null $subtitle = null,
        public array $breadcrumbs = [],
        public array $actions = [],
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'key' => $this->key,
            'title' => Label::serialize($this->title),
        ];

        if ($this->subtitle !== null) {
            $payload['subtitle'] = Label::serializeNullable($this->subtitle);
        }

        if ($this->breadcrumbs !== []) {
            $payload['breadcrumbs'] = array_map(
                static fn (BreadcrumbInterface $breadcrumb): array => $breadcrumb->jsonSerialize(),
                $this->breadcrumbs,
            );
        }

        if ($this->actions !== []) {
            $payload['actions'] = array_map(
                static fn (ActionInterface $action): array => $action->jsonSerialize(),
                $this->actions,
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
        return ['type' => 'object', 'required' => ['key', 'title'],
            'properties' => ['key' => ['type' => 'string'], 'title' => ['oneOf' => [['type' => 'string'], ['$ref' => '#/$defs/Translatable']], 'description' => 'The heading of the page. Unlike a label, it may be empty: a page with no title draws no heading.'], 'subtitle' => ['$ref' => '#/$defs/Label'], 'breadcrumbs' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Breadcrumb']], 'actions' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Action']]],
            // A subclass adds its own keys in the same envelope; the typed keys stay strict.
            'additionalProperties' => true];
    }
}
