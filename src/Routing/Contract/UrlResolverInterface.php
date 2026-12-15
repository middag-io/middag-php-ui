<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Routing\Contract;

/**
 * Resolves a host route name to the URL the wire carries.
 *
 * The contract describes pages as JSON and never resolves a route itself: only
 * the host knows where its routes live. This is the single seam through which
 * a route name becomes a URL, for the navigation tree and for an action alike.
 *
 * The host implements it over the URL generator it already has — a router that
 * knows its named routes, or the helpers its platform gives for an admin or a
 * public URL — and the page is built with the result:
 *
 * ```php
 * ActionTarget::link($urls->url('admin_connectors_edit_page', ['id' => 7]));
 * ```
 *
 * There is no `route` target kind on the wire: the client has no route table
 * of the host, so a name it cannot resolve would describe a destination it
 * cannot reach.
 *
 * **The URL must be root-relative** (`/admin/connectors/7/edit`), not absolute.
 * A client shell reads an `http://` or `https://` href as a link that leaves
 * the app: it opens in a new tab and the SPA router never intercepts the
 * click, so an absolute URL turns an in-app destination into an external one.
 *
 * A row action of a table is resolved per row, and the row carries the URL:
 * build it with the id of the row, put it on the row, and point the action at
 * that field (`ActionTarget::link('{edit_url}')`). Resolving the route into a
 * pattern that still holds `{id}` is not supported: a route whose parameter
 * declares a requirement refuses the literal token, and a URL generator that
 * is asked not to check requirements answers with an empty string.
 *
 * Implementations follow the builder rule (see API-STABILITY.md): a MINOR may
 * add an optional parameter, and implementations must add it to keep up. They
 * must use these parameter names, so named arguments work against any
 * implementation.
 *
 * @api
 */
interface UrlResolverInterface
{
    /**
     * Resolve a route name and its parameters to a root-relative URL.
     *
     * @param string               $route  the host route name, as the host registered it
     * @param array<string, mixed> $params route parameters, by name
     *
     * @return string a root-relative URL, starting with `/`
     */
    public function url(string $route, array $params = []): string;
}
