<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use Laminas\Http\Client;
use Laminas\Http\Exception\ExceptionInterface as HttpException;
use RuntimeException;
use Slothsoft\MTG\OracleInfo;

final class OracleImageCache {
    private const MAX_FILENAME_BYTES = 150;
    
    private Client $client;
    
    public function __construct(?Client $client = null) {
        $this->client = $client ?? new Client();
        $this->client->setOptions(['timeout' => 12, 'maxredirects' => 0]);
    }
    
    public static function cardFileName(string $name): string {
        $slug = preg_replace('/[^\w\d]+/u', '_', $name) ?? '';
        $simple = preg_match('/^(?:[a-z0-9]+(?: [a-z0-9]+)*|_+)$/iD', $name);
        $reserved = preg_match('/^(?:con|prn|aux|nul|com[1-9]|lpt[1-9])$/iD', $slug);
        if ($simple && ! $reserved && strlen($slug . '.png') <= self::MAX_FILENAME_BYTES) {
            return $slug . '.png';
        }
        // Keep the readable stem and distinguish names that collapse to the same slug.
        $suffix = '__' . substr(hash('sha256', $name), 0, 16) . '.png';
        return mb_strcut($slug ?: 'card', 0, self::MAX_FILENAME_BYTES - strlen($suffix), 'UTF-8') . $suffix;
    }
    
    public static function isSetCode(string $set): bool {
        return (bool) preg_match('/^[a-z0-9_-]{1,50}$/iD', $set);
    }
    
    /** @param array<string, mixed> $card */
    public function card(array $card): ?string {
        $set = $card['expansion_abbr'];
        if (! self::isSetCode($set)) {
            return null;
        }
        $path = OracleInfo::getSetImageDirectory($set) . '/' . self::cardFileName($card['name']);
        if (is_file($path)) {
            return $path;
        }
        $image = $card['image'] ?? '';
        if (preg_match('~^' . preg_quote(GathererCatalog::CARD_IMAGES, '~') . 'medium/([a-f0-9]{64})\.(?:webp|png)$~iD', $image, $matches) === 1) {
            return $this->lookup($path, GathererCatalog::CARD_IMAGES . 'medium/' . $matches[1] . '.png');
        }
        // Legacy and custom rows retain their local numeric filename mapping.
        $legacyPath = OracleInfo::getImagePath($card);
        return is_file($legacyPath) ? $legacyPath : null;
    }
    
    public function rarity(string $set, string $rarity): ?string {
        if (! self::isSetCode($set) || ! preg_match('/^[a-z][a-z ]*$/iD', $rarity)) {
            return null;
        }
        $path = OracleInfo::getRarityPath(['expansion_abbr' => $set, 'rarity' => $rarity]);
        if (is_file($path)) {
            return $path;
        }
        $symbol = match (strtolower($rarity)) {
            'c', 'common', 'l', 'land', 'basic land' => 'common',
            'u', 'uncommon' => 'uncommon',
            'r', 'rare' => 'rare',
            'm', 'mythic', 'mythic rare' => 'mythic',
            'b', 'bonus' => 'bonus',
            's', 'special' => 'special',
            default => null
        };
        if ($symbol === null || str_starts_with(strtolower($set), 'custom-')) {
            return null;
        }
        $code = strtoupper($set);
        // Keep the remote symbol cache distinct from legacy single-letter PNGs.
        $path = dirname($path) . '/' . strtolower($set) . '-rarity-' . $symbol . '.png';
        return $this->lookup($path, GathererCatalog::SET_SYMBOLS . "$code/small-$symbol-$code.png");
    }
    
    private function lookup(string $path, string $url): ?string {
        if (is_file($path)) {
            return $path;
        }
        $directory = dirname($path);
        $lockDirectory = dirname($directory) . '/.locks';
        foreach ([$directory, $lockDirectory] as $folder) {
            if (! is_dir($folder) && ! @mkdir($folder, 0777, true) && ! is_dir($folder)) {
                throw new RuntimeException('Could not create an image cache directory.');
            }
        }
        $lock = fopen($lockDirectory . '/' . substr(hash('sha256', strtolower($path)), 0, 2) . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Could not open the image cache lock.');
        }
        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock the image cache.');
            }
            clearstatcache(true, $path);
            $result = is_file($path) ? $path : $this->download($path, $url);
        } finally {
            fclose($lock);
        }
        return $result;
    }
    
    private function download(string $path, string $url): ?string {
        try {
            $response = $this->client->setUri($url)->send();
        } catch (HttpException) {
            return null;
        }
        $png = $response->isSuccess() ? $response->getBody() : '';
        $info = str_starts_with($png, "\x89PNG\r\n\x1a\n") ? @getimagesizefromstring($png) : false;
        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            return null;
        }
        $temporary = tempnam(dirname($path), 'mtg-');
        if ($temporary === false) {
            throw new RuntimeException('Could not create a temporary image file.');
        }
        try {
            if (file_put_contents($temporary, $png) !== strlen($png) || ! chmod($temporary, 0644) || ! rename($temporary, $path)) {
                throw new RuntimeException('Could not publish a cached image.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
        return $path;
    }
}
