<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use GuzzleHttp\Psr7\ServerRequest;
use Laminas\Http\Client;
use Laminas\Http\Client\Adapter\Test;
use Laminas\Http\Response;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\MTG\OracleInfo;

final class OracleImageCacheTest extends TestCase {
    public function testFileNamesPreserveWordCharactersAndFitTheByteLimit(): void {
        self::assertSame('Black_Lotus.png', OracleImageCache::cardFileName('Black Lotus'));
        self::assertSame('_____.png', OracleImageCache::cardFileName('_____'));
        self::assertNotSame(OracleImageCache::cardFileName('A B'), OracleImageCache::cardFileName('A/B'));
        self::assertNotSame('NUL.png', OracleImageCache::cardFileName('NUL'));
        $long = OracleImageCache::cardFileName(str_repeat('é', 100));
        self::assertMatchesRegularExpression('/^\w+\.png$/uD', $long);
        self::assertLessThanOrEqual(150, strlen($long));
    }
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCardDownloadIsValidatedAndReused(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $adapter = new Test();
        $client = new Client(null, ['adapter' => $adapter]);
        $cache = new OracleImageCache($client);
        $hash = str_repeat('a', 64);
        $card = [
            'name' => 'Fixture Adept',
            'expansion_abbr' => 'FIX',
            'expansion_index' => 7,
            'image' => GathererCatalog::CARD_IMAGES . "medium/$hash.webp"
        ];
        $path = ServerEnvironment::getDataDirectory() . '/images/set-fix/Fixture_Adept.png';
        $response = new Response();
        $response->setStatusCode(200)->setContent('Not a PNG');
        $adapter->setResponse($response);
        self::assertNull($cache->card($card));
        self::assertFileDoesNotExist($path);
        
        $png = file_get_contents(__DIR__ . '/../../assets/images/color.u.png');
        self::assertIsString($png);
        $response->setContent($png);
        $adapter->setResponse($response);
        self::assertSame($path, $cache->card($card));
        self::assertSame(GathererCatalog::CARD_IMAGES . "medium/$hash.png", (string) $client->getUri());
        self::assertSame($png, file_get_contents($path));
        
        $adapter->setNextRequestWillFail(true);
        self::assertSame($path, $cache->card($card));
        self::assertNull($cache->card(array_replace($card, ['name' => 'Missing Art'])));
    }
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testImageRoutesServeLegacyCardAndRarityFiles(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $card = ['name' => 'Fixture Adept', 'expansion_abbr' => 'custom-fixture', 'expansion_index' => 7, 'rarity' => 'Common'];
        self::assertTrue(mkdir(OracleInfo::getSetImageDirectory($card['expansion_abbr']), 0777, true));
        $png = __DIR__ . '/../../assets/images/color.u.png';
        self::assertTrue(copy($png, OracleInfo::getImagePath($card)));
        self::assertTrue(copy($png, OracleInfo::getRarityPath($card)));
        self::assertSame(OracleInfo::getImagePath($card), (new OracleImageCache())->card($card));
        $strategy = new LookupAssetStrategy();
        foreach ([
                     'image-card' => ['expansion_abbr' => 'custom-fixture', 'expansion_index' => '7'],
                     'image-rarity' => ['expansion_abbr' => 'custom-fixture', 'rarity' => 'common']
                 ] as $asset => $arguments) {
            $request = new ServerRequest('GET', 'https://localhost/slothsoft@mtg/' . $asset);
            $response = $strategy->process($request->withQueryParams($arguments));
            self::assertSame(200, $response->getStatusCode());
            self::assertStringStartsWith('image/png', $response->getHeaderLine('Content-Type'));
            self::assertSame(file_get_contents($png), (string) $response->getBody());
        }
        
        $missing = $strategy->process(new ServerRequest('GET', 'https://localhost/slothsoft@mtg/image-card'));
        self::assertSame(404, $missing->getStatusCode());
    }
}
