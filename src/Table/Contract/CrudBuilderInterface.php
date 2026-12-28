<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Table\Contract;

use Closure;
use InvalidArgumentException;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Page\Contract\PageContractInterface;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\FilterDefinition;

/** @api */
interface CrudBuilderInterface
{
    public function without(string ...$actions): static;

    public function columns(array $columns): static;

    public function column(string $name, Closure $configurator): static;

    /**
     * Each item is a convention name or a ready ActionInterface (any target,
     * including the editable panel); instances are emitted as given.
     *
     * @param array<ActionInterface|string> $actions
     */
    public function rowActions(array $actions): static;

    /**
     * Make each index row a link; the client replaces `{field}` placeholders with the row values.
     *
     * @throws InvalidArgumentException when $href uses a javascript:, data: or vbscript: scheme
     */
    public function rowHref(string $href): static;

    /**
     * Customize the generated page through its PageBuilder, for every action.
     *
     * @param Closure(PageBuilder, string): void $configurator
     */
    public function page(Closure $configurator): static;

    public function bulkActions(array $actions): static;

    public function pageActions(array $actions): static;

    /**
     * The index table's filters: `select` or `date_range` definitions with a
     * label, option labels and scalar option values.
     *
     * @param list<FilterDefinition> $filters
     *
     * @throws InvalidArgumentException when a filter's type or the value of an option is not one a dense_table takes
     */
    public function filters(array $filters): static;

    public function searchable(bool $searchable = true): static;

    public function perPage(int $count): static;

    /**
     * @param string $direction `asc` or `desc`, in any case
     *
     * @throws InvalidArgumentException when `$direction` is neither `asc` nor `desc`
     */
    public function sort(string $column, string $direction = 'desc'): static;

    /**
     * The `$verbs` default literal MUST track the implementer's verb domain
     * (see {@see CrudBuilder::VERB_DOMAIN}); an interface cannot reference the
     * implementer's private constant, so the value is mirrored here as `'ui'`.
     */
    public function i18n(string $domain, string $verbs = 'ui'): static;

    public function label(string|Translatable $singular, string|Translatable|null $plural = null): static;

    /**
     * Set the entity route map: entity type to route pattern, where `{id}` is
     * the placeholder for the entity id (e.g. `['user' => '/users/{id}']`).
     * Blocks resolve entity refs against it. Applied to every built page.
     *
     * @param array<string, string> $map
     *
     * @throws InvalidArgumentException when a pattern uses a javascript:, data: or vbscript: scheme
     */
    public function entities(array $map): static;

    public function layout(string $template): static;

    public function capability(string $cap): static;

    /**
     * Build the contract of a CRUD action. For `index`, `$data` takes `rows`,
     * `pagination`, `sort` and `filters`: the applied filter values the caller
     * read from the table's block key (UI-004); only the keys of the
     * configured filters with a string or a list of strings are kept.
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException when the action is not a CRUD action, or was removed with {@see without()}
     */
    public function build(string $action = 'index', array $data = []): PageContractInterface;

    /**
     * Build the props for the given CRUD action: the contract plus the page-level settings that travel next to it.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException as {@see build()}
     */
    public function toProps(string $action = 'index', array $data = []): array;

    public function hasAction(string $action): bool;

    public function getSlug(): string;
}
