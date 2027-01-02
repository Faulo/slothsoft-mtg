<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Masterminds\HTML5;
use Slothsoft\Core\CacheDirectoryStorage;
use Slothsoft\Core\DOMHelper;

/** @internal */
final class RemoteDocumentLoader {
    
    private ClientInterface $client;
    
    private CacheDirectoryStorage $cache;
    
    public function __construct(?ClientInterface $client = null, ?CacheDirectoryStorage $cache = null) {
        $this->client = $client ?? new Client(['timeout' => 10]);
        $this->cache = $cache ?? new CacheDirectoryStorage('mtg-remote');
    }
    
    public function loadText(string $url, int $cacheTime = 0): ?string {
        if ($cacheTime > 0) {
            $cached = $this->cache->retrieve($url, time() - $cacheTime);
            if ($cached !== null) {
                return $cached;
            }
        }
        $response = $this->client->request('GET', $url, ['http_errors' => false]);
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            return null;
        }
        $text = (string) $response->getBody();
        if ($text === '') {
            return null;
        }
        $this->cache->store($url, $text, time());
        return $text;
    }
    
    /**
     * @phpstan-impure
     */
    public function loadDocument(string $url, int $cacheTime = 0): ?DOMDocument {
        $text = $this->loadText($url, $cacheTime);
        if ($text === null) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            if ($document->loadXML($text, LIBXML_NONET | LIBXML_PARSEHUGE)) {
                return $document;
            }
            $document = (new HTML5())->loadHTML($text);
            return $document->documentElement
                ? $document
                : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
    
    public function loadXPath(string $url, int $cacheTime = 0): ?DOMXPath {
        $document = $this->loadDocument($url, $cacheTime);
        return $document
            ? DOMHelper::loadXPath($document)
            : null;
    }
    
    /**
     * @return array<array-key, mixed>|null
     */
    public function loadJson(string $url, int $cacheTime = 0): ?array {
        $text = $this->loadText($url, $cacheTime);
        if ($text === null) {
            return null;
        }
        $data = json_decode($text, true);
        return is_array($data)
            ? $data
            : null;
    }
}
