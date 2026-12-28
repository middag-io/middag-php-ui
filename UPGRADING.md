# Upgrading

Support starts at `2.0.0`.

Each MAJOR release after `2.0.0` adds an entry here: what changed in the
`@api` surface and what a consumer does about it, with the old and the new
symbol. A change that can be deprecated first is announced in a MINOR, as
[`API-STABILITY.md`](API-STABILITY.md) states.

## 2.0.0

This entry grows with each release candidate and becomes the entry of `2.0.0`.

### Who writes a class of an interface of this library

- **`Page\Contract\PageBuilderInterface`** has one more method, `allowedLinks(AllowedLinks $links): static`. A class that implements the interface and does not extend `PageBuilder` adds it.

### Who builds a page

- **What a link opens.** A page may carry `allowedLinks`. A client that reads it opens only `https:`, the site itself and what this list names, so a page with a `mailto:`, a `tel:` or a link to another site by `http:` declares them:

  ```php
  $page->allowedLinks(new AllowedLinks(['mailto', 'tel'], ['http://legacy.example.org:8080']));
  ```

  This library does not apply the list. Nothing changes until the client of the page reads it.
