Magic: the Gathering Module
===========================
[![Packagist Version](https://img.shields.io/packagist/v/slothsoft/mtg)](https://packagist.org/packages/slothsoft/mtg)
[![PHP Version Support](https://img.shields.io/packagist/php-v/slothsoft/mtg)](https://www.php.net/)
[![Documentation](https://img.shields.io/badge/docs-reference-blue.svg)](https://faulo.github.io/slothsoft-mtg/)
[![Test Status](https://github.com/Faulo/slothsoft-mtg/actions/workflows/ci-tests.yml/badge.svg)](https://github.com/Faulo/slothsoft-mtg/actions/workflows/ci-tests.yml)
[![license badge](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

A Farah module that contains the content of mtg.slothsoft.net.

## Upgrading from 2.x

Version 3 requires Farah `^2.1`, Core `^1.18` and Cron `^2.1.1`. Replace set/index image URLs with `/image-card?oracle_id=…`. Run the full Oracle sync and reimport custom sets before serving the new gallery. The [changelog](CHANGELOG.md) lists the retired asset paths.

## Public API

The public API is the Farah assets declared in `assets/manifest.xml`, including their published paths, parameters, streams, and XML schemas. Composer registers `slothsoft@mtg` automatically. PHP applications can use Farah to resolve the same assets.

Resolve `farah://slothsoft@mtg/html/tokens` for the gallery of custom token printings or `farah://slothsoft@mtg/data/tokens?search-mode=printings` for its Oracle XML. The search uses `search-query[expansion_abbr_prefix]=custom-` and `search-query[type]=Token`.

The `/data/oracle` search defaults to `search-mode=names`, which returns one preferred printing per matching name. Use `search-mode=printings` to return each printing that matches the query. `/data/tokens` accepts the same option and keeps the name-based default.

Without a search query, `/data/oracle` resolves to `/static/oracle`. With a query, the XML document URI identifies the search and includes its normalized parameters.

To render another card gallery, import `/api/default`, use the `/xsl/_card-gallery` template, and supply XML containing `smo:card` elements. The gallery renders them in source order. To localize the title and empty-state text, link a Farah dictionary and set `gallery-title` and `gallery-empty` to its entry IDs.

## Sync Oracle locally

Run `ddev start` and `ddev composer install --no-interaction --no-progress`. DDEV creates the local `mtg` database on startup. Resolve `farah://slothsoft@mtg/cron/cards` and consume its `work.txt` stream to import the English printings listed in [Wizards' Gatherer catalog](https://gatherer.wizards.com/sets) and build the XML used by search.

For a full import, use the Farah URL from the CLI so the sync can run beyond the web request timeout.

```sh
ddev exec --raw -- php -r 'require "vendor/autoload.php"; $url = Slothsoft\Farah\FarahUrl\FarahUrl::createFromReference("farah://slothsoft@mtg/cron/cards"); foreach (Slothsoft\Farah\Module\Module::resolveToResult($url)->lookupChunkWriter()->toChunks() as $chunk) { echo $chunk; }'
```

To refresh one set, append `?set=VMA` to the Farah URL or open the [VMA sync endpoint](https://slothsoft-mtg.ddev.site/cron/cards?set=VMA). After the XML phase finishes, try [searching the local database for lotus](https://slothsoft-mtg.ddev.site/html/search?search-query%5Bname%5D=lotus).

Oracle XML uses the `http://schema.slothsoft.net/mtg/oracle` namespace with prefix `smo`. Farah serves version 1.0 of the schema at `farah://slothsoft@mtg/schema/oracle/1.0`. The string IDs require a full card sync and a fresh custom import when upgrading from v2. These populate new printing and XML tables alongside the old tables. [Oracle schema source](assets/schema/oracle/1.0.xsd)

## Import custom sets

Resolve `farah://slothsoft@mtg/cron/custom?source=custom-sets` and consume its `work.txt` stream. Register the source as a Farah resource directory. A relative source resolves from the site's module root, and an absolute Farah URL can name another module.

Use the Magic Set Editor HTML export. Each `<set>.html` needs a matching `<set>-files/` directory with the exported card PNGs and set symbols. Collector numbers must be numeric and unique within each export. A custom printing's ID looks like `custom-finalfantasy-007`. Add a `<meta name="setReleaseDate" content="YYYY-MM-DD">` element when the set has a release date. Undated sets sort after dated sets within the same source. The fixture in `test-files/custom-sets/` shows the format.

## Card images

Use `/image-card?oracle_id=…` for an exact printing, `/image-card?name=…` for the preferred printing by name, or `/image-card?name=…&expansion_abbr=…` to limit the lookup to one set. Search finds matching names and resolves each with the unrestricted name lookup. The order is custom first, then descending set release date, collector number, and database row ID. Templates use the exact printing URL from Oracle XML.

On a cache miss the host reads the stored image source and converts it to PNG as needed. Card images live at `images/<expansion_abbr>/<oracle_id>.png` under the data directory configured by `ServerEnvironment`. Custom reimports refresh their PNGs. Gatherer supplies rarity symbols for its sets, with the plain set symbol as a fallback.

For optional warmup, resolve `farah://slothsoft@mtg/cron/images?set=VMA` and consume the `work.txt` stream. Omit `set` to warm all sets with stored image URLs from the CLI. The normal Oracle sync leaves image download to on-demand requests and the separate warmup endpoint.

In DDEV, run the warmup from the web document root so the CLI and web requests use the same default data directory.

```sh
ddev exec -d /var/www/html/test-files --raw -- php -r 'require "../vendor/autoload.php"; $url = Slothsoft\Farah\FarahUrl\FarahUrl::createFromReference("farah://slothsoft@mtg/cron/images?set=VMA"); foreach (Slothsoft\Farah\Module\Module::resolveToResult($url)->lookupChunkWriter()->toChunks() as $chunk) { echo $chunk; }'
```
