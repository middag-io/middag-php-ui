<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\ValueObject;

use InvalidArgumentException;
use JsonSerializable;
use Middag\Ui\Schema\EnumPolicy;

/**
 * What a link of the page may open besides `https:` and the site itself.
 *
 * A client opens an address that is `https:`, a path or a relative address, or
 * an address of the site that serves the page, also with `http:`. Any other
 * address opens only when the application declares it here:
 *
 * - `schemes`: `mailto`, `tel`;
 * - `origins`: another site that has no `https:`, as `http://host` or
 *   `http://host:port`. The scheme, the host and the port are compared whole:
 *   a subdomain, another port or a name that only starts the same is another
 *   site.
 *
 * It travels with the page because the client is who opens the address, and who
 * sanitizes the formatted text that carries links and images. The list is of
 * one page, and not a setting of the process: several plugins with different
 * lists may run in one.
 *
 * It widens what opens and never narrows it, and it does not undo the refusal
 * of `javascript:`, `data:` and `vbscript:`, which holds when the page is built.
 *
 * @api
 */
final readonly class AllowedLinks implements JsonSerializable
{
    /** The schemes an application may allow. */
    public const array SCHEMES = ['mailto', 'tel'];

    /** The shape of an entry of `origins`: `http://`, a host in lowercase and an optional port. */
    private const string ORIGIN = '^http:\/\/([a-z0-9]([a-z0-9.-]*[a-z0-9])?|\[[0-9a-f:.]+\])(:[1-9][0-9]{0,4})?$';

    /** @var list<string> */
    public array $schemes;

    /** @var list<string> each one in lowercase, without the default port */
    public array $origins;

    /**
     * @param list<string> $schemes any of {@see self::SCHEMES}
     * @param list<string> $origins sites without `https:`, such as `http://legacy.example.org:8080`
     *
     * @throws InvalidArgumentException when a scheme is not one of {@see self::SCHEMES}, or an origin is
     *                                  not `http://host` or `http://host:port` (an `https:` address needs
     *                                  no permission, and a path or a user name is not part of an origin)
     */
    public function __construct(array $schemes = [], array $origins = [])
    {
        foreach ($schemes as $scheme) {
            if (!in_array($scheme, self::SCHEMES, true)) {
                throw new InvalidArgumentException(sprintf('AllowedLinks takes the schemes %s, "%s" given.', implode(' and ', self::SCHEMES), $scheme));
            }
        }

        $this->schemes = array_values(array_unique($schemes));
        $this->origins = array_values(array_unique(array_map(self::origin(...), $origins)));
    }

    /**
     * Whether nothing is allowed besides `https:` and the site itself.
     */
    public function isEmpty(): bool
    {
        return $this->schemes === [] && $this->origins === [];
    }

    /** @return array{schemes?: list<string>, origins?: list<string>} */
    public function jsonSerialize(): array
    {
        return array_filter(['schemes' => $this->schemes, 'origins' => $this->origins], static fn (array $list): bool => $list !== []);
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'What a link of the page may open besides https: and the site that serves the page. Without it, a client opens only those two. It holds for every address of the page: a link, an action, a cell, and a link or an image inside formatted text.',
            'properties' => [
                'schemes' => [
                    'type' => 'array',
                    'items' => ['enum' => self::SCHEMES, ...EnumPolicy::inline('AllowedLinks.schemes')],
                ],
                'origins' => [
                    'type' => 'array',
                    'items' => ['type' => 'string', 'pattern' => self::ORIGIN],
                    'description' => 'Other sites that have no https:, as http://host or http://host:port, in lowercase and without the default port. The scheme, the host and the port are compared whole.',
                ],
            ],
            'additionalProperties' => false,
        ];
    }

    private static function origin(string $origin): string
    {
        $origin = strtolower($origin);

        if (preg_match('/' . self::ORIGIN . '/D', $origin, $match) !== 1 || (int) substr($match[3] ?? '', 1) > 65535) {
            throw new InvalidArgumentException(sprintf('AllowedLinks takes an origin as http://host or http://host:port, "%s" given.', $origin));
        }

        return preg_replace('/:80$/', '', $origin) ?? $origin;
    }
}
