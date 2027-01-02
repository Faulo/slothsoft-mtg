<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMException;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\CacheDirectoryStorage;
use Slothsoft\Core\ServerEnvironment;

#[RunTestsInSeparateProcesses]
final class RemoteDocumentLoaderTest extends TestCase {
    
    private const URL = 'https://fixtures.example.test/card';
    
    private MockHandler $handler;
    
    private CacheDirectoryStorage $cache;
    
    private RemoteDocumentLoader $loader;
    
    /**
     * @throws Exception
     */
    protected function setUp(): void {
        ServerEnvironment::setCacheDirectory(temp_dir(self::class));
        $this->cache = new CacheDirectoryStorage('remote-tests');
        $this->handler = new MockHandler();
        $client = new Client(['handler' => HandlerStack::create($this->handler)]);
        $this->loader = new RemoteDocumentLoader($client, $this->cache);
    }
    
    /**
     * @throws DOMException
     */
    public function testFreshCacheIsUsedAndZeroLifetimeForcesAFetch(): void {
        $this->respond('<oracle/>');
        $this->assertSame('oracle', $this->loader->loadDocument(self::URL, 60)?->documentElement?->tagName);
        $this->handler->append(new Response(503));
        $cachedDocument = $this->loader->loadDocument(self::URL, 60);
        $this->assertStringContainsString('<oracle/>', $cachedDocument?->saveXML()
            ?: '');
        $this->assertNull($this->loader->loadDocument(self::URL));
    }
    
    public function testExpiredCacheIsRefreshed(): void {
        $this->cache->store(self::URL, '<old/>', time() - 120);
        $this->respond('<fresh/>');
        $this->assertSame('fresh', $this->loader->loadDocument(self::URL, 60)?->documentElement?->tagName);
    }
    
    public function testHtmlKeepsAnXhtmlNamespaceForGathererQueries(): void {
        $this->respond('<!doctype html><title>Test</title><a href="/card">Forest &amp; Island</a>');
        $xpath = $this->loader->loadXPath(self::URL);
        $this->assertNotNull($xpath);
        $this->assertSame('Forest & Island', $xpath->evaluate('string(//html:a)'));
    }
    
    public function testHttpErrorsAreNotCached(): void {
        $this->handler->append(new Response(404, [], 'missing'));
        $this->assertNull($this->loader->loadDocument(self::URL, 60));
        $this->respond('<found/>');
        $this->assertSame('found', $this->loader->loadDocument(self::URL, 60)?->documentElement?->tagName);
    }
    
    public function testJsonAndInvalidJsonRetainNullableResults(): void {
        $this->respond('{"data":["gallery"]}');
        $this->assertSame(['data' => ['gallery']], $this->loader->loadJson(self::URL));
        $this->respond('{invalid');
        $this->assertNull($this->loader->loadJson(self::URL));
    }
    
    public function testParsingRestoresTheLibxmlErrorMode(): void {
        $previous = libxml_use_internal_errors(false);
        try {
            $this->respond('<!doctype html><title>Test</title>');
            $this->assertNotNull($this->loader->loadDocument(self::URL));
            $this->assertFalse(libxml_use_internal_errors());
        } finally {
            libxml_use_internal_errors($previous);
        }
    }
    
    private function respond(string $body): void {
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain; charset=utf-8'], $body));
    }
}
