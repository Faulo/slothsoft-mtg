<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use Imagick;
use ImagickException;
use RuntimeException;
use Slothsoft\Core\FileSystem;
use Slothsoft\MTG\OracleInfo;

/** @internal */
final class OracleImageCache {
    public static function cardFileName(string $name): string {
        return FileSystem::filenameSanitize($name) . '.' . OracleInfo::EXTENSION_CARDIMAGE;
    }
    
    /** @param array<string, mixed> $card */
    public function card(array $card): ?string {
        $path = OracleInfo::getSetImageDirectory($card['expansion_abbr']) . DIRECTORY_SEPARATOR . self::cardFileName($card['name']);
        if (is_file($path)) {
            return $path;
        }
        $image = $card['image'] ?? null;
        if (is_string($image) && $image !== '') {
            return $this->lookup($path, $image);
        }
        // Legacy and custom rows retain their local numeric filename mapping.
        $legacyPath = OracleInfo::getImagePath($card);
        return is_file($legacyPath) ? $legacyPath : null;
    }
    
    /** @param array{key: string, url: string, fallbackUrl?: string}|null $source */
    public function rarity(string $set, string $rarity, ?array $source = null): ?string {
        $path = OracleInfo::getRarityPath(['expansion_abbr' => $set, 'rarity' => $rarity]);
        if (is_file($path)) {
            return $path;
        }
        if ($source === null || $source['url'] === '') {
            return null;
        }
        $urls = [$source['url']];
        $fallbackUrl = $source['fallbackUrl'] ?? '';
        if ($fallbackUrl !== '') {
            $urls[] = $fallbackUrl;
        }
        return $this->lookup(OracleInfo::getRarityCachePath($set, $source['key']), ...$urls);
    }
    
    private function lookup(string $path, string ...$urls): ?string {
        if (is_file($path)) {
            return $path;
        }
        $directory = dirname($path);
        $lockDirectory = dirname($directory) . DIRECTORY_SEPARATOR . '.locks';
        foreach ([$directory, $lockDirectory] as $folder) {
            if (! is_dir($folder) && ! @mkdir($folder, 0777, true) && ! is_dir($folder)) {
                throw new RuntimeException('Could not create an image cache directory.');
            }
        }
        $lock = fopen($lockDirectory . DIRECTORY_SEPARATOR . substr(hash('sha256', strtolower($path)), 0, 2) . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Could not open the image cache lock.');
        }
        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock the image cache.');
            }
            clearstatcache(true, $path);
            if (is_file($path)) {
                return $path;
            }
            foreach ($urls as $url) {
                $result = $this->download($path, $url);
                if ($result !== null) {
                    return $result;
                }
            }
        } finally {
            fclose($lock);
        }
        return null;
    }
    
    private function download(string $path, string $url): ?string {
        $data = @file_get_contents($url);
        if ($data === false || $data === '') {
            return null;
        }
        try {
            $image = new Imagick();
            $image->readImageBlob($data);
            $image->setIteratorIndex(0);
            if (strtolower($image->getImageFormat()) === OracleInfo::EXTENSION_CARDIMAGE) {
                $png = $data;
            } else {
                $image->setImageFormat(OracleInfo::EXTENSION_CARDIMAGE);
                $png = $image->getImageBlob();
            }
        } catch (ImagickException) {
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
