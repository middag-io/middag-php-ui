<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Page\Contract;

use Closure;
use InvalidArgumentException;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\Translatable;

/** @api */
interface PageBuilderInterface
{
    public function title(string|Translatable $title): static;

    public function subtitle(string|Translatable $subtitle): static;

    public function shell(string $shell): static;

    public function layout(string $template): static;

    /**
     * Set layout-level metadata (e.g. wizard steps).
     *
     * @param array<string, mixed> $meta
     */
    public function meta(array $meta): static;

    /**
     * Set the entity route map: entity type to route pattern, where `{id}` is
     * the placeholder for the entity id (e.g. `['user' => '/users/{id}']`).
     * Blocks resolve entity refs against it. Replaces any map set before.
     *
     * @param array<string, string> $map
     *
     * @throws InvalidArgumentException when a pattern uses a javascript:, data: or vbscript: scheme
     */
    public function entities(array $map): static;

    /**
     * Declare what a link of this page may open besides `https:` and the site
     * itself: `mailto:`, `tel:`, or a site that has no `https:`. Replaces any
     * list set before. Without it, nothing else opens.
     */
    public function allowedLinks(AllowedLinks $links): static;

    public function region(string $name, array|Closure $blocks): static;

    public function breadcrumbs(Closure $callback): static;

    public function actions(array $actions): static;

    public function overlay(): static;

    public function help(string|Translatable $title, string|Translatable $body, ?string $learnMore = null): static;

    public function inspector(string $endpoint, int $width = 440): static;

    /**
     * Declare an editable side-panel (drawer) for this page.
     *
     * The source of the panel's URLs for an `ActionTarget::panel()` that
     * carries none of its own; one that carries an `endpoint` replaces this
     * descriptor for that opening and takes only `$width` from it (UI-006).
     *
     * @param string      $endpoint       GET endpoint with `{id}` placeholder
     * @param null|string $submitEndpoint Save endpoint with `{id}`; defaults to $endpoint
     * @param HttpMethod  $submitMethod   Save method (post | put | patch)
     * @param int         $width          Panel width in pixels; an action's `ActionTarget::panel()` size, when present, prevails over it
     *
     * @throws InvalidArgumentException when `$submitMethod` is GET or DELETE
     */
    public function editablePanel(
        string $endpoint,
        ?string $submitEndpoint = null,
        HttpMethod $submitMethod = HttpMethod::Post,
        int $width = 440,
    ): static;

    /**
     * Attach a notification (flash / toast) to the page.
     */
    public function notify(Notification $notification): static;

    /**
     * Attach a success notification.
     */
    public function notifySuccess(string|Translatable $message, string|Translatable|null $title = null): static;

    /**
     * Attach an info notification.
     */
    public function notifyInfo(string|Translatable $message, string|Translatable|null $title = null): static;

    /**
     * Attach a warning notification.
     */
    public function notifyWarning(string|Translatable $message, string|Translatable|null $title = null): static;

    /**
     * Attach an error notification, at the `danger` level.
     */
    public function notifyError(string|Translatable $message, string|Translatable|null $title = null): static;

    public function build(): PageContractInterface;

    public function toProps(): array;
}
