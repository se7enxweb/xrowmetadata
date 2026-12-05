# The meta data of a page on the Exponential API contract (feature set meta)

The feature set `meta` gives headless front ends the meta data of a page as the site's head shows it, over REST and
GraphQL from one description (the OpenAPI document, generated clients such as `@exponentialcms/api/meta`). It needs an
Exponential kernel with the operation catalogue (6.0.15 and later); on an older kernel the provider defines nothing.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `meta.page` | `GET /api/content/v1/meta/pages/{nodeId}` | `metaPage(nodeId)` | `title` (the meta title, else the node name), `description`, `keywords`, `canonicalUrl`, `share` (the Open Graph / Twitter card values: `title`, `description`, `image` with `url`, `width`, `height`, `type`, `alt`, `type`, `url`, `siteName`, `locale`, `card`), `license` (`id`, `name`, `url`, `source`: object, class or installation) |

```bash
curl -s https://www.example.com/api/content/v1/meta/pages/331
# {"nodeId":331,"title":"Test Product","description":"","keywords":[],"canonicalUrl":"https://www.example.com/showcase/test-product",
#  "share":{"title":"Test Product","description":"...","image":null,"type":"website","url":"...","siteName":"Exponential","locale":"en_US","card":"summary"},
#  "license":{"id":"GPL-2.0-or-later","name":"GNU General Public License v2.0 or later","url":"https://www.gnu.org/licenses/old-licenses/gpl-2.0.html","source":"class"}}
```

**The same values as the head.** The share card is made by `xrowMetadataShare::forNode()`, the code of
`design:xrowmetadata/share_head.tpl`, with the `[ShareSettings]` of xrowmetadata.ini (sources, per-class sections,
default image); title, description and keywords come from the xrowmetadata field of the object, or the class default.
`canonicalUrl` is the address of the head's `<link rel="canonical">`: the field's canonical address when it is an
absolute http(s) address, else `https://<SiteURL>/<url alias>`, with `SiteURL` from site.ini `[SiteSettings]` of the
siteaccess. It is never built from the request's `Host` header: a client chooses that header, so a canonical address
taken from it could be poisoned and would split one page across several host names in search engines. The Open Graph
address (`og:url`) is a separate value, `share.url`, exactly as the share card of the head prints it.

**Who.** Public: what the page shows anybody who may read it; a node the requester may not read answers 404 like an
unknown one.

**Switching it on.** `settings/rest.ini.append.php` registers the provider; switch the set on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=meta
```

Then clear the INI and GraphQL caches. Tests: `php tests/xrowmetadata_api_operations_test.php` (no kernel needed).
