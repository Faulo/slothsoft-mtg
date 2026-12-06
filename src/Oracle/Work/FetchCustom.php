<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use DOMElement;
use DOMXPath;
use Masterminds\HTML5;
use RuntimeException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\OracleImageCache;
use Slothsoft\MTG\OracleInfo;

/** @internal */
class FetchCustom extends AbstractOracleWork {
    
    protected function work(): void {
        $html = FarahUrl::createFromReference($this->getOption('html'));
        $files = FarahUrl::createFromReference($this->getOption('files'));
        $key = $this->getOption('key');
        if (! preg_match('/^[a-z0-9][a-z0-9-]{0,42}$/iD', $key)) {
            throw new RuntimeException('Invalid custom set code at ' . $html);
        }
        $set = 'custom-' . strtolower($key);
        $file = Module::resolveToAsset($html)->getFileInfo()->getPathname();
        $body = @file_get_contents($file);
        if ($body === false) {
            throw new RuntimeException('Could not read ' . $html);
        }
        $xpath = new DOMXPath((new HTML5(['disable_html_ns' => true]))->loadHTML($body));
        $title = (string) $xpath->evaluate('normalize-space(//title)');
        $date = (string) $xpath->evaluate('string(//meta[@name="setReleaseDate"]/@content)');
        if ($date !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            throw new RuntimeException('Expected an ISO setReleaseDate at ' . $html);
        }
        $sources = [];
        foreach (Module::resolveToAsset($files)->getAssetChildren() as $asset) {
            $sources[$asset->getFileInfo()->getFilename()] = (string) $asset->createUrl();
        }
        $plainSymbol = $sources['set-symbol.png'] ?? null;
        if ($plainSymbol === null) {
            throw new RuntimeException('Missing set symbol: ' . $files . '/set-symbol.png');
        }
        $rows = [];
        $symbols = ['default' => $plainSymbol];
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " card ")]') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $name = self::field($xpath, $node, 'name');
            $number = self::field($xpath, $node, 'card-number');
            $type = self::field($xpath, $node, 'type');
            if ($name === '' || $type === '' || ! preg_match('/^\d{1,3}$/D', $number)) {
                throw new RuntimeException('Incomplete card or invalid collector number at ' . $html . ' (' . $name . ').');
            }
            $number = (int) $number;
            $id = sprintf('%s-%03d', $set, $number);
            if (isset($rows[$id])) {
                throw new RuntimeException('Duplicate collector number at ' . $html . ' (' . $number . ').');
            }
            $image = self::field($xpath, $node, 'card-image', '/@src');
            $filename = basename(rawurldecode($image));
            $imageUrl = $sources[$filename] ?? null;
            if ($imageUrl === null) {
                throw new RuntimeException('Missing card image for ' . $name . ': ' . $files . '/' . rawurlencode($filename));
            }
            $rarity = strtolower(self::field($xpath, $node, 'rarity', '/img/@title')) ?: 'common';
            $symbol = self::field($xpath, $node, 'rarity', '/img/@src');
            $rarityKey = GathererCatalog::rarityImageSource($set, $rarity)['key'];
            $symbols[$rarityKey] = $sources[basename(rawurldecode($symbol))] ?? $plainSymbol;
            $cost = GathererCatalog::normalizeCost(self::field($xpath, $node, 'casting-cost'));
            preg_match_all('/\{([^}]+)}/', $cost, $mana);
            $cmc = 0;
            foreach ($mana[1] as $symbol) {
                $cmc += ctype_digit($symbol) ? (int) $symbol : ($symbol === 'X' ? 0 : (str_starts_with($symbol, '2/') ? 2 : 1));
            }
            $row = [
                'oracle_id' => $id,
                'name' => $name,
                'type' => $type,
                'cost' => $cost,
                'cmc' => $cmc,
                'rarity' => $rarity,
                'expansion_name' => $title ?: $key,
                'expansion_abbr' => $set,
                'expansion_number' => (string) $number,
                'expansion_index' => count($rows),
                'set_release_date' => $date,
                'description' => self::field($xpath, $node, 'rule-text'),
                'flavor' => self::field($xpath, $node, 'flavor-text'),
                'legality' => 'Custom',
                'image' => $imageUrl
            ];
            $rows[$id] = $row + ['colors' => OracleInfo::getCardColors($row)];
        }
        if ($rows === []) {
            throw new RuntimeException('No cards found in ' . $html);
        }
        $cache = new OracleImageCache();
        foreach ($symbols as $rarity => $source) {
            if ($cache->importRarity($set, $rarity, $source) === null) {
                throw new RuntimeException('Could not import set symbol: ' . $source);
            }
        }
        foreach ($rows as $row) {
            if ($cache->card($row, refresh: true) === null) {
                throw new RuntimeException('Could not import card image: ' . $row['image']);
            }
        }
        $table = $this->getOracle()->getIdTable();
        foreach ($rows as $row) {
            if ($table->createRow($row) === null) {
                throw new RuntimeException('Could not import ' . $row['oracle_id'] . ' from ' . $html);
            }
        }
        $this->log(sprintf('Imported %d custom cards from %s.', count($rows), $html));
    }
    
    private static function field(DOMXPath $xpath, DOMElement $node, string $class, string $suffix = ''): string {
        return trim((string) $xpath->evaluate('string(.//*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]' . $suffix . ')', $node));
    }
}

