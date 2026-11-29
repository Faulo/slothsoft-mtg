<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use GuzzleHttp\Psr7\ServerRequest;
use Imagick;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\MTG\OracleInfo;

final class OracleImageCacheTest extends TestCase {
    /** @dataProvider cardFileNameProvider */
    public function testCardFileNameUsesCoreSanitizer(string $name, string $expected): void {
        self::assertSame($expected, OracleImageCache::cardFileName($name));
    }
    
    /** @return iterable<string, array{string, string}> */
    public function cardFileNameProvider(): iterable {
        yield 'spaces' => ['Black Lotus', 'Black Lotus.png'];
        yield 'underscores' => ['_____', '_____.png'];
        yield 'comma' => ['Glimpse, the Unthinkable', 'Glimpse, the Unthinkable.png'];
        yield 'periods and parentheses' => ['B.F.M. (Big Furry Monster)', 'B.F.M. (Big Furry Monster).png'];
        yield 'apostrophe' => ["Aang's Defense", "Aang's Defense.png"];
        yield 'colon' => ['Avengers: Under Siege', 'Avengers - Under Siege.png'];
        yield 'split card' => ['Bind//Liberate', 'BindLiberate.png'];
        yield 'exclamation mark' => ['Avengers Assemble!', 'Avengers Assemble.png'];
        yield 'accent' => ['Jötun Grunt', 'Jotun Grunt.png'];
    }
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCardDownloadIsValidatedAndReused(): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $cache = new OracleImageCache();
        $source = ServerEnvironment::getDataDirectory() . DIRECTORY_SEPARATOR . 'source';
        $card = [
            'name' => 'Fixture Adept',
            'expansion_abbr' => 'Fixture Set.1',
            'expansion_index' => 7,
            'image' => $source
        ];
        $path = implode(DIRECTORY_SEPARATOR, [ServerEnvironment::getDataDirectory(), 'images', 'set-fixture%20set%2E1', 'Fixture Adept.png']);
        self::assertNotFalse(file_put_contents($source, 'Not an image'));
        self::assertNull($cache->card($card));
        self::assertFileDoesNotExist($path);
        
        $png = file_get_contents(__DIR__ . '/../../assets/images/color.u.png');
        self::assertIsString($png);
        self::assertNotFalse(file_put_contents($source, $png));
        self::assertSame($path, $cache->card($card));
        self::assertSame($png, file_get_contents($path));
        
        self::assertTrue(unlink($source));
        self::assertSame($path, $cache->card($card));
        self::assertNull($cache->card(array_replace($card, ['name' => 'Missing Art'])));
    }
    
    /**
     * @dataProvider sourceFormatProvider
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testDownloadConvertsSourceToPng(string $format): void {
        ServerEnvironment::setDataDirectory(temp_dir(self::class));
        $image = new Imagick();
        $image->newImage(3, 2, '#ff0000', $format);
        $source = 'data:application/octet-stream;base64,' . base64_encode($image->getImageBlob());
        $cache = new OracleImageCache();
        $card = $cache->card(['name' => 'Fixture Adept', 'expansion_abbr' => 'fix', 'image' => $source]);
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
    public function sourceFormatProvider(): iterable {
        yield 'WebP' => ['WEBP'];
        yield 'JPEG' => ['JPEG'];
    }
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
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
