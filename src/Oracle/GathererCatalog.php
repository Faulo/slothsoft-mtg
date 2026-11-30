<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use Laminas\Http\Client;
use Laminas\Http\Exception\ExceptionInterface as HttpException;
use RuntimeException;
use Slothsoft\Core\Calendar\Seconds;
use Slothsoft\MTG\OracleInfo;
use Slothsoft\MTG\RemoteDocumentLoader;

/**
 * Reads the paged catalog published by the Gatherer website.
 *
 * @internal
 */
final class GathererCatalog {
    public const URL = 'https://gatherer.wizards.com';
    
    public const CARD_IMAGES = 'https://gatherer-static.wizards.com/Cards/';
    
    public const SET_SYMBOLS = 'https://gatherer-static.wizards.com/set_symbols/';
    
    private RemoteDocumentLoader $loader;
    
    public function __construct() {
        $client = new Client();
        $client->setOptions(['timeout' => 30]);
        $client->setHeaders(['RSC' => '1', 'User-Agent' => 'slothsoft-mtg Oracle sync']);
        $this->loader = new RemoteDocumentLoader($client);
    }
    
    public static function cardImageKey(string $image): string {
        // Older imports stored PNG URLs for the same printing as the catalog's WebP URLs.
        if (str_starts_with($image, self::CARD_IMAGES . 'medium/')) {
            return preg_replace('/\.(?:png|webp)$/D', '', $image) ?? $image;
        }
        return $image;
    }
    
    /** @return array{key: string, url: string, fallbackUrl: string} */
    public static function rarityImageSource(string $set, string $rarity): array {
        $rarity = strtolower($rarity);
        $symbol = match ($rarity) {
            'c', 'l', 'land', 'basic land' => 'common',
            'u' => 'uncommon',
            'r' => 'rare',
            'm', 'mythic rare' => 'mythic',
            'b' => 'bonus',
            's' => 'special',
            default => $rarity
        };
        $code = rawurlencode(strtoupper($set));
        return [
            'key' => $symbol,
            'url' => self::SET_SYMBOLS . "$code/small-" . rawurlencode($symbol) . "-$code.png",
            'fallbackUrl' => self::SET_SYMBOLS . "$code/$code.png"
        ];
    }
    
    /** @return iterable<string, string> Set code to display name. */
    public function getSets(): iterable {
        foreach ($this->getItems('/sets', 'sets') as $set) {
            $code = self::text($set, 'setCode');
            $name = self::text($set, 'setName');
            if ($code === '' || $name === '') {
                throw new RuntimeException('Gatherer returned a set without a code or name.');
            }
            yield $code => $name;
        }
    }
    
    /** @return iterable<array<string, scalar>> */
    public function getCards(string $setCode): iterable {
        foreach ($this->getItems('/sets/' . rawurlencode($setCode), 'cards') as $item) {
            if (strcasecmp(self::text($item, 'setCode'), $setCode) !== 0) {
                throw new RuntimeException('Gatherer returned a printing from a different set while fetching ' . $setCode . '.');
            }
            $card = $this->createRow($item);
            if ($card !== null) {
                yield $card;
            }
        }
    }
    
    /** @return iterable<array<string, mixed>> */
    private function getItems(string $path, string $key): iterable {
        $totalPages = 1;
        for ($page = 1; $page <= $totalPages; $page++) {
            $url = self::URL . $path . ($page === 1 ? '' : '?page=' . $page);
            try {
                $body = $this->loader->loadText($url, Seconds::DAY);
            } catch (HttpException) {
                $body = null;
            }
            $body ??= $this->loader->loadText($url) ?? throw new RuntimeException('Could not load ' . $url);
            $result = $this->readPage($body, $key);
            if ($result === null || $result['pageIndex'] !== $page) {
                throw new RuntimeException('Could not read Gatherer catalog page ' . $url);
            }
            $totalPages = $result['totalPages'];
            yield from $result['items'];
        }
    }
    
    /** @return array{pageIndex: int, totalPages: int, items: list<array<string, mixed>>}|null */
    private function readPage(string $body, string $key): ?array {
        // Gatherer serves the same data in a React payload or in scripts embedded in HTML.
        if (str_starts_with(ltrim($body), '<')) {
            preg_match_all('~self\.__next_f\.push\((\[1,.*?])\)</script>~s', $body, $matches);
            $body = '';
            foreach ($matches[1] as $script) {
                $chunk = json_decode($script, true)[1] ?? null;
                if (is_string($chunk)) {
                    $body .= $chunk;
                }
            }
        }
        $offset = 0;
        $length = strlen($body);
        $strings = [];
        $page = null;
        $needle = '"' . $key . '":{';
        while (($colon = strpos($body, ':', $offset)) !== false) {
            $id = substr($body, $offset, $colon - $offset);
            $start = $colon + 1;
            if (($body[$start] ?? '') === 'T') {
                // Long strings (usually rulings) use a byte count and may contain newlines.
                $comma = strpos($body, ',', $start);
                if ($comma === false) {
                    return null;
                }
                $size = hexdec(substr($body, $start + 1, $comma - $start - 1));
                if (! is_int($size) || $size > $length - $comma - 1) {
                    return null;
                }
                $strings['$' . $id] = substr($body, $comma + 1, $size);
                $offset = $comma + 1 + $size;
                continue;
            }
            $end = strpos($body, "\n", $start);
            $line = substr($body, $start, ($end === false ? $length : $end) - $start);
            $offset = $end === false ? $length : $end + 1;
            if ($page === null && str_contains($line, $needle)) {
                $page = $this->findPage(json_decode($line, true), $key);
            }
        }
        if ($page !== null) {
            array_walk_recursive($page['items'], static function (mixed &$value) use ($strings): void {
                if (is_string($value) && str_starts_with($value, '$')) {
                    $value = $strings[$value] ?? (str_starts_with($value, '$$') ? substr($value, 1) : $value);
                }
            });
        }
        return $page;
    }
    
    /** @return array{pageIndex: int, totalPages: int, items: list<array<string, mixed>>}|null */
    private function findPage(mixed $data, string $key): ?array {
        if (! is_array($data)) {
            return null;
        }
        $page = $data[$key] ?? null;
        if (is_array($page) && is_int($page['pageIndex'] ?? null) && is_int($page['totalPages'] ?? null)
            && is_array($page['items'] ?? null) && array_is_list($page['items'])) {
            foreach ($page['items'] as $item) {
                if (! is_array($item) || array_filter(array_keys($item), is_int(...))) {
                    throw new RuntimeException('Gatherer returned an invalid catalog item.');
                }
            }
            /** @var array{pageIndex: int, totalPages: int, items: list<array<string, mixed>>} $page */
            return $page;
        }
        foreach ($data as $value) {
            $page = $this->findPage($value, $key);
            if ($page !== null) {
                return $page;
            }
        }
        return null;
    }
    
    /**
     * @param array<string, mixed> $item
     * @return array<string, scalar>|null
     */
    private function createRow(array $item): ?array {
        if (self::text($item, 'languageCode') !== 'en') {
            return null;
        }
        $printedName = self::text($item, 'instanceName');
        $oracleType = self::text($item, 'oracleTypeLine');
        $name = $oracleType === '' ? ($printedName ?: self::text($item, 'oracleName')) : self::text($item, 'oracleName');
        $name = preg_replace('/ \(playtest\)$/D', '', $name) ?? $name;
        $type = $oracleType ?: self::text($item, 'instanceTypeLine');
        $description = self::text($item, 'oracleText');
        $description = $description === '' && $oracleType === '' ? self::text($item, 'instanceText') : $description;
        $description = str_replace(['<i>', '</i>'], '', html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $set = self::text($item, 'setName');
        $code = self::text($item, 'setCode');
        $number = self::text($item, 'cardNumberVariant') ?: self::text($item, 'cardNumber');
        $resourceId = self::text($item, 'resourceId');
        if ($name === '' || $set === '' || $code === '' || $number === '' || $resourceId === '') {
            throw new RuntimeException('Gatherer returned an incomplete printing in ' . $set . ' (' . $name . ').');
        }
        if (in_array(OracleInfo::getCardTypeName(['type' => $type]), ['Token', 'Emblem', 'Plane', 'Scheme', 'Vanguard', 'Phenomenon'], true)) {
            return null;
        }
        
        $id = $item['multiverseId'] ?? 0;
        // Resource IDs identify printings even when their numeric IDs are absent or shared.
        $resourceKey = -(int) hexdec(substr(hash('sha256', $resourceId), 0, 15)) - 1;
        $cost = self::normalizeCost(self::text($item, 'oracleManaText'));
        $legalities = [];
        foreach (is_array($item['formatLegalities'] ?? null) ? $item['formatLegalities'] : [] as $format) {
            if (is_array($format) && in_array($format['legality'] ?? null, ['Legal', 'Restricted'], true) && is_string($format['formatName'] ?? null)) {
                $legalities[] = $format['formatName'];
            }
        }
        $image = is_array($item['imageUrls'] ?? null) ? ($item['imageUrls']['medium'] ?? '') : '';
        if ((! is_string($image) || $image === '') && preg_match('/^[a-f0-9]{64}$/iD', $resourceId)) {
            $image = self::CARD_IMAGES . 'medium/' . $resourceId . '.png';
        }
        $slug = self::text($item, 'nameKebab');
        $locale = is_array($item['language'] ?? null) ? self::text($item['language'], 'code') : '';
        $row = [
            'oracle_id' => is_int($id) && $id > 0 ? $id : $resourceKey,
            'oracle_url' => $slug !== '' ? self::URL . '/' . implode('/', array_map(rawurlencode(...), [$code, $locale ?: 'en-us', $number, $slug])) : '',
            'resource_key' => $resourceKey,
            'name' => $name,
            'type' => $type,
            'cost' => $cost,
            'cmc' => is_numeric($item['convertedManaCost'] ?? null) ? (int) $item['convertedManaCost'] : 0,
            'rarity' => self::text($item, 'rarityName'),
            'expansion_name' => $set,
            'expansion_abbr' => strtolower($code),
            'expansion_number' => $number,
            'description' => $description,
            'flavor' => self::text($item, 'flavorText'),
            'legality' => implode("\n", $legalities),
            'image' => is_string($image) ? $image : ''
        ];
        return $row + ['colors' => OracleInfo::getCardColors($row)];
    }
    
    private static function normalizeCost(string $cost): string {
        if ($cost === '' || str_contains($cost, '{')) {
            return $cost;
        }
        preg_match_all('~(?:\d+|[WUBRGCXYZS])(?:/[WUBRGCPS]){0,2}~', $cost, $matches);
        return implode('', $matches[0]) === $cost ? '{' . implode('}{', $matches[0]) . '}' : $cost;
    }
    
    /** @param array<string, mixed> $record */
    private static function text(array $record, string $key): string {
        $value = $record[$key] ?? '';
        return is_string($value) ? $value : '';
    }
}
