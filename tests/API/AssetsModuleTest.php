<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\API;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\FarahTesting\Module\AbstractModuleTest;

class AssetsModuleTest extends AbstractModuleTest {
    
    /** @return array<array-key, array{FarahUrl}> */
    public function assetLocalUrlProvider(): array {
        $urls = parent::assetLocalUrlProvider();
        // These routes require parameters and are exercised by OracleImageCacheTest.
        unset($urls['farah://slothsoft@mtg/image-card'], $urls['farah://slothsoft@mtg/image-rarity']);
        return $urls;
    }
    
    protected static function getManifestAuthority(): FarahUrlAuthority {
        return FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'mtg');
    }
}
