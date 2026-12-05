<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use Imagick;
use ImagickException;
use RuntimeException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\MTG\OracleInfo;

/** @internal */
final class OracleImageCache {
    /** @param array<string, mixed> $card */
    public function card(array $card, bool $refresh = false): ?string {
        $id = $card['oracle_id'] ?? '';
        if (! is_string($id) || ! preg_match('/^[a-z0-9-]+$/iD', $id)) {
            return null;
        }
        $path = OracleInfo::getImagePath($card);
        if (! $refresh && is_file($path)) {
            return $path;
        }
        $image = $card['image'] ?? null;
        if (is_string($image) && $image !== '') {
            return $this->lookup($path, $refresh, $image);
        }
        return null;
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
        return $this->lookup(OracleInfo::getRarityCachePath($set, $source['key']), false, ...$urls);
    }
    
    public function importRarity(string $set, string $rarity, string $source): ?string {
        return $this->lookup(OracleInfo::getRarityCachePath($set, $rarity), true, $source);
    }
    
    private function lookup(string $path, bool $refresh, string ...$urls): ?string {
        if (! $refresh && is_file($path)) {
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
            if (! $refresh && is_file($path)) {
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
    
    /**
     * @throws \Exception
     */
    private function download(string $path, string $url): ?string {
        if (str_starts_with($url, 'farah://')) {
            $url = Module::resolveToAsset(FarahUrl::createFromReference($url))->getFileInfo()->getPathname();
        }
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
        
        $temporary = tempnam(dirname($path), '.mtg-');
        if ($temporary === false) {
            throw new RuntimeException('Could not allocate a temporary image file.');
        }
        
        try {
            if (file_put_contents($temporary, $png) !== strlen($png) || ! chmod($temporary, 0666 & ~umask()) || ! rename($temporary, $path)) {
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
