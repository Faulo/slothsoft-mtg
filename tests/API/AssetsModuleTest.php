<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\API;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Module\AbstractModuleTest;

class AssetsModuleTest extends AbstractModuleTest {
    
    /** @return array<array-key, array{FarahUrl}> */
    public function assetLocalUrlProvider(): array {
        $urls = parent::assetLocalUrlProvider();
        // These routes require parameters and have focused tests.
        unset($urls['farah://slothsoft@mtg/image-card'], $urls['farah://slothsoft@mtg/image-rarity'], $urls['farah://slothsoft@mtg/cron/custom']);
        return $urls;
    }
    
    protected static function getManifestAuthority(): FarahUrlAuthority {
        return FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'mtg');
    }
    
    #[RunInSeparateProcess]
    public function testUnfilteredOracleReferencesStaticDocument(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@mtg/data/oracle?search-mode=printings');
        $result = Module::resolveToResult($url);
        $target = 'farah://slothsoft@mtg/static/oracle';
        self::assertSame($target, (string) $result->createRealUrl());
        self::assertSame($target, $result->lookupDOMWriter()->toDocument()->documentURI);
        self::assertSame($target . '#html', (string) Module::resolveToAsset($url)->resolveReference(null, 'html'));
    }
    
    #[RunInSeparateProcess]
    public function testOracleSearchKeepsCanonicalQueryAndDocumentUri(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@mtg/data/oracle?search-query[name]=Forest&search-mode=printings');
        $result = Module::resolveToResult($url);
        $document = $result->lookupDOMWriter()->toDocument();
        self::assertSame((string) $result->createRealUrl(), $document->documentURI);
        self::assertSame('printings', $result->createRealUrl()->getQueryArguments()->get('search-mode'));
        self::assertSame('Forest', $document->getElementsByTagNameNS('http://schema.slothsoft.net/mtg/oracle', 'search')->item(0)?->getAttribute('query'));
    }
}
