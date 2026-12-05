# Die Metadaten einer Seite im Exponential-API-Vertrag (Funktionsbereich meta)

Der Funktionsbereich `meta` gibt Headless-Frontends die Metadaten einer Seite so, wie der Seitenkopf sie zeigt, über
REST und GraphQL aus einer Beschreibung (das OpenAPI-Dokument, generierte Clients wie `@exponentialcms/api/meta`). Er
braucht einen Exponential-Kernel mit dem Operationskatalog (6.0.15 und später); auf einem älteren Kernel definiert der
Anbieter nichts.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `meta.page` | `GET /api/content/v1/meta/pages/{nodeId}` | `metaPage(nodeId)` | `title` (der Metatitel, sonst der Knotenname), `description`, `keywords`, `canonicalUrl`, `share` (die Werte für Open Graph / Twitter Card: `title`, `description`, `image` mit `url`, `width`, `height`, `type`, `alt`, `type`, `url`, `siteName`, `locale`, `card`), `license` (`id`, `name`, `url`, `source`: object, class oder installation) |

**Dieselben Werte wie der Seitenkopf.** Die Share-Karte erzeugt `xrowMetadataShare::forNode()`, der Code von
`design:xrowmetadata/share_head.tpl`, mit den `[ShareSettings]` der xrowmetadata.ini; Titel, Beschreibung und
Schlüsselwörter kommen aus dem xrowmetadata-Feld des Objekts oder der Vorgabe der Klasse.
`canonicalUrl` ist die Adresse von `<link rel="canonical">` im Seitenkopf: die kanonische Adresse des Feldes, wenn sie
eine absolute http(s)-Adresse ist, sonst `https://<SiteURL>/<URL-Alias>`, mit `SiteURL` aus site.ini `[SiteSettings]` des
Siteaccess. Sie wird nie aus dem `Host`-Header der Anfrage gebildet: diesen Header wählt der Client, eine daraus
gebildete kanonische Adresse ließe sich vergiften und würde eine Seite in Suchmaschinen auf mehrere Hostnamen
verteilen. Die Open-Graph-Adresse (`og:url`) ist ein eigener Wert, `share.url`, genau wie die Share-Karte des
Seitenkopfs sie ausgibt.

**Wer.** Öffentlich: was die Seite jedem zeigt, der sie lesen darf; ein nicht lesbarer Knoten ergibt 404 wie ein
unbekannter.

**Einschalten.** `settings/rest.ini.append.php` registriert den Anbieter; den Bereich je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=meta
```

Danach die INI- und GraphQL-Caches leeren. Tests: `php tests/xrowmetadata_api_operations_test.php` (ohne Kernel).
