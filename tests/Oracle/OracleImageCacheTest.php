<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use GuzzleHttp\Psr7\ServerRequest;
use Imagick;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\MTG\OracleInfo;

final class OracleImageCacheTest extends TestCase {
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCardDownloadIsValidatedAndReused(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $cache = new OracleImageCache();
        $source = ServerEnvironment::getDataDirectory() . DIRECTORY_SEPARATOR . 'source';
        $card = [
            'oracle_id' => 'custom-fixture-007',
            'expansion_abbr' => 'Fixture Set.1',
            'expansion_index' => 7,
            'image' => $source
        ];
        $path = implode(DIRECTORY_SEPARATOR, [ServerEnvironment::getDataDirectory(), 'images', 'fixture%20set%2E1', 'custom-fixture-007.png']);
        self::assertNotFalse(file_put_contents($source, 'Not an image'));
        self::assertNull($cache->card($card));
        self::assertFileDoesNotExist($path);
        
        $png = file_get_contents(__DIR__ . '/../../assets/images/color.u.png');
        self::assertIsString($png);
        self::assertNotFalse(file_put_contents($source, $png));
        self::assertSame($path, $cache->card($card));
        self::assertSame($png, file_get_contents($path));
        
        $replacement = file_get_contents(__DIR__ . '/../../assets/images/color.g.png');
        self::assertIsString($replacement);
        self::assertNotFalse(file_put_contents($source, $replacement));
        self::assertSame($path, $cache->card($card, refresh: true));
        self::assertSame($replacement, file_get_contents($path));
        
        self::assertTrue(unlink($source));
        self::assertSame($path, $cache->card($card));
        self::assertNull($cache->card(array_replace($card, ['oracle_id' => 'missing-art'])));
    }
    
    #[DataProvider('sourceFormatProvider')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDownloadConvertsSourceToPng(string $format): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $image = new Imagick();
        $image->newImage(3, 2, '#ff0000', $format);
        $source = 'data:application/octet-stream;base64,' . base64_encode($image->getImageBlob());
        $cache = new OracleImageCache();
        $card = $cache->card(['oracle_id' => 'custom-fixture-007', 'expansion_abbr' => 'fix', 'image' => $source]);
        $rarity = $cache->rarity('fix', 'Fixture', ['key' => 'fixture', 'url' => $source]);
        foreach ([$card, $rarity] as $path) {
            self::assertNotNull($path);
            self::assertStringEndsWith('.png', $path);
            $info = getimagesize($path);
            self::assertIsArray($info);
            self::assertSame([3, 2, IMAGETYPE_PNG], array_slice($info, 0, 3));
        }
    }
    
    /** @return iterable<string, array{string}> */
    public static function sourceFormatProvider(): iterable {
        yield 'WebP' => ['WEBP'];
        yield 'JPEG' => ['JPEG'];
    }
    
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRarityCachesTheFallbackWhenItsSourceIsUnavailable(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $cache = new OracleImageCache();
        $source = [
            'key' => 'bonus',
            'url' => ServerEnvironment::getDataDirectory() . DIRECTORY_SEPARATOR . 'missing.png'
        ];
        $png = __DIR__ . '/../../assets/images/color.u.png';
        $path = OracleInfo::getRarityCachePath('fix', 'bonus');
        self::assertSame($path, $cache->rarity('fix', 'Bonus', $source + ['fallbackUrl' => $png]));
        self::assertSame(file_get_contents($png), file_get_contents($path));
        self::assertSame($path, $cache->rarity('fix', 'Bonus', $source));
    }
    
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRarityRouteServesLocalFilesAndCardRouteRequiresALookup(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $card = ['expansion_abbr' => 'custom-fixture', 'rarity' => 'Common'];
        self::assertTrue(mkdir(OracleInfo::getSetImageDirectory($card['expansion_abbr']), 0777, true));
        $png = __DIR__ . '/../../assets/images/color.u.png';
        self::assertTrue(copy($png, OracleInfo::getRarityPath($card)));
        $strategy = new LookupAssetStrategy();
        $request = new ServerRequest('GET', 'https://localhost/slothsoft@mtg/image-rarity');
        $response = $strategy->process($request->withQueryParams(['expansion_abbr' => 'custom-fixture', 'rarity' => 'common']));
        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('image/png', $response->getHeaderLine('Content-Type'));
        self::assertSame(file_get_contents($png), (string) $response->getBody());
        
        $missing = $strategy->process(new ServerRequest('GET', 'https://localhost/slothsoft@mtg/image-card'));
        self::assertSame(404, $missing->getStatusCode());
    }
}
