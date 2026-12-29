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

use InvalidArgumentException;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\Inspector\Contract\InspectorDescriptorInterface;
use Middag\Ui\Page\Contract\PageContractInterface;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Shared\WireLists;

/**
 * Top-level page contract envelope.
 *
 * Describes a complete server-driven page: shell, page identity, layout with
 * regions and blocks, notifications, the entity route map, the optional
 * contextual `help` and `inspector` side panel, and what its links may open
 * besides `https:` and the site itself. Serialized to JSON and
 * consumed by the client renderer.
 *
 * @api
 */
final readonly class PageContract implements PageContractInterface
{
    /**
     * @param Notification[]                                                                             $notifications
     * @param array<string, string>                                                                      $entities      entity type → route pattern map; `{id}` in a pattern is the placeholder for the entity id, and blocks resolve entity refs against it (e.g. `['user' => '/users/{id}']`)
     * @param null|array{title: string|Translatable, body: string|Translatable, learnMore?: null|string} $help          contextual help (title, body, optional learn-more link)
     * @param null|AllowedLinks                                                                          $allowedLinks  what a link may open besides `https:` and the site itself; null or empty = nothing else, and the key is omitted
     *
     * @throws InvalidArgumentException when a key of $entities is not a string, a value of $entities, or the `learnMore` link of $help, uses a javascript:, data: or vbscript: scheme
     */
    public function __construct(
        public string $shell,
        public PageMeta $page,
        public LayoutDescriptor $layout,
        public array $notifications = [],
        public array $entities = [],
        public ?array $help = null,
        public ?InspectorDescriptorInterface $inspector = null,
        public ?AllowedLinks $allowedLinks = null,
    ) {
        UrlSchemeGuard::assertStringKeys($entities, 'PageContract entities');

        foreach ($entities as $type => $pattern) {
            UrlSchemeGuard::assertSafe($pattern, sprintf('PageContract entities[%s]', $type));
        }

        UrlSchemeGuard::assertSafe($help['learnMore'] ?? null, 'PageContract help learnMore');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $data = [
            'version' => self::VERSION,
            'shell' => $this->shell,
            'page' => $this->page->jsonSerialize(),
            'layout' => $this->layout->jsonSerialize(),
        ];

        if ($this->notifications !== []) {
            $data['notifications'] = array_map(
                static fn (Notification $notification): array => $notification->jsonSerialize(),
                WireLists::entries($this->notifications, 'Page notifications'),
            );
        }

        if ($this->entities !== []) {
            $data['entities'] = $this->entities;
        }

        if ($this->help !== null) {
            $data['help'] = array_filter(
                ['title' => $this->help['title'], 'body' => $this->help['body'], 'learnMore' => $this->help['learnMore'] ?? null],
                static fn (string|Translatable|null $value): bool => $value !== null,
            );
        }

        if ($this->inspector instanceof InspectorDescriptorInterface) {
            $data['inspector'] = $this->inspector->jsonSerialize();
        }

        if ($this->allowedLinks instanceof AllowedLinks && !$this->allowedLinks->isEmpty()) {
            $data['allowedLinks'] = $this->allowedLinks->jsonSerialize();
        }

        return $data;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['version', 'shell', 'page', 'layout'],
            'properties' => ['version' => ['const' => '2'], 'shell' => ['type' => 'string'],
                'page' => ['$ref' => '#/$defs/PageMeta'], 'layout' => ['$ref' => '#/$defs/LayoutDescriptor'],
                'notifications' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Notification']],
                'entities' => ['type' => 'object', 'additionalProperties' => ['type' => 'string'],
                    'description' => 'Entity type to route pattern, for example {"user": "/users/{id}"}. `{id}` is the only placeholder: a client resolves an entity reference by substituting the entity id for that literal token, and leaves every other character of the pattern as it is. A pattern without `{id}` resolves to itself. Blocks that carry an entity reference (a table cell, a link) resolve it against this map.'],
                'help' => ['type' => 'object', 'required' => ['title', 'body'],
                    'properties' => ['title' => ['$ref' => '#/$defs/Label'], 'body' => ['$ref' => '#/$defs/Label'], 'learnMore' => ['type' => 'string']],
                    'additionalProperties' => false],
                'inspector' => ['$ref' => '#/$defs/InspectorDescriptor'],
                'allowedLinks' => ['$ref' => '#/$defs/AllowedLinks']],
            'additionalProperties' => false];
    }
}
