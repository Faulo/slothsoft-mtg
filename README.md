Magic: the Gathering Module
===========================
[![Packagist Version](https://img.shields.io/packagist/v/slothsoft/mtg)](https://packagist.org/packages/slothsoft/mtg)
[![PHP Version Support](https://img.shields.io/packagist/php-v/slothsoft/mtg)](https://www.php.net/)
[![Documentation](https://img.shields.io/badge/docs-reference-blue.svg)](https://faulo.github.io/slothsoft-mtg/)
[![Test Status](https://github.com/Faulo/slothsoft-mtg/actions/workflows/ci-tests.yml/badge.svg)](https://github.com/Faulo/slothsoft-mtg/actions/workflows/ci-tests.yml)
[![license badge](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

A Farah module that contains the content of mtg.slothsoft.net.

## Sync Oracle locally

Run `ddev start` and `ddev composer install --no-interaction --no-progress`. DDEV creates the local `mtg` database on startup. Resolve `farah://slothsoft@mtg/data/work` and consume its `work.txt` stream to import the English printings listed in [Wizards' Gatherer catalog](https://gatherer.wizards.com/sets) and build the XML used by search.

For a full import, use the Farah URL from the CLI so the sync can run beyond the web request timeout.

```sh
ddev exec --raw -- php -r 'require "vendor/autoload.php"; $url = Slothsoft\Farah\FarahUrl\FarahUrl::createFromReference("farah://slothsoft@mtg/data/work"); foreach (Slothsoft\Farah\Module\Module::resolveToResult($url)->lookupChunkWriter()->toChunks() as $chunk) { echo $chunk; }'
```

To refresh one set, append `?set=VMA` to the Farah URL or open the [VMA sync endpoint](https://slothsoft-mtg.ddev.site/data/work?set=VMA). After the XML phase finishes, try [searching the local database for lotus](https://slothsoft-mtg.ddev.site/html/search?search-query%5Bname%5D=lotus).
