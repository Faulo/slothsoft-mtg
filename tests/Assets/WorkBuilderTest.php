<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use DOMDocument;
use DOMElement;
use Exception;
use GuzzleHttp\Psr7\ServerRequest;
use JsonException;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\CacheDirectoryStorage;
use Slothsoft\Core\DBMS\Authority;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareCustom;
use Slothsoft\MTG\Oracle\Work\PrepareGatherer;
use Slothsoft\MTG\Oracle\Work\PrepareImages;
use Slothsoft\MTG\Oracle\Work\PreparePrices;
use Slothsoft\MTG\Oracle\Work\PrepareXml;
use Slothsoft\MTG\Oracle\Work\Start;
use Slothsoft\MTG\OracleInfo;
use XSLTProcessor;

final class WorkBuilderTest extends TestCase {
    private const SET_LIST = GathererCatalog::URL . '/sets';
    
    private const SET_PAGE = GathererCatalog::URL . '/sets/FIX';
    
    private const CARD_ID = 'BABABABABABABABABABABABABABABABABABABABABABABABABABABABABABABABA';
    
    private const PLAYTEST_ID = 'CDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCDCD';
    
    private const CARD_IMAGE = GathererCatalog::CARD_IMAGES . 'medium/fixture.webp';
    
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCustomCronRequiresASourceAndExposesTheWorkStream(): void {
        $strategy = new LookupAssetStrategy();
        $request = new ServerRequest('GET', 'https://localhost/slothsoft@mtg/cron/custom');
        self::assertSame(400, $strategy->process($request)->getStatusCode());
        $response = $strategy->process($request->withQueryParams(['source' => 'farah://slothsoft@mtg-test-files/custom-sets']));
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('filename="work.txt"', $response->getHeaderLine('Content-Disposition'));
        $response->getBody()->close();
    }
    
    /**
     * @throws Exception
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[DataProvider('missingCustomInputProvider')]
    public function testCustomImporterReportsTheMissingAsset(string $fixture, string $missing): void {
        $source = 'farah://slothsoft@mtg-test-files/' . $fixture;
        $work = (new OracleWorkManager(1, 'mtg'))->thenDo(PrepareCustom::class, ['source' => $source]);
        $log = implode('', iterator_to_array($work->toChunks(), false));
        self::assertStringContainsString($source . '/' . $missing, $log);
        self::assertStringNotContainsString('Imported ', $log);
    }
    
    /** @return iterable<string, array{string, string}> */
    public static function missingCustomInputProvider(): iterable {
        yield 'missing asset directory' => ['missing-directory', 'fixture-files'];
        yield 'missing referenced card image' => ['missing-image', 'fixture-files/card.7.png'];
    }
    
    /**
     * @throws Exception
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCardCronStreamsItsPhasesInOrder(): void {
        foreach ([Client::ENV_CONNECTION_SERVER, Client::ENV_CONNECTION_USER, Client::ENV_CONNECTION_PASSWORD, Client::ENV_CONNECTION_PASSWORD_FILE] as $name) {
            putenv($name);
        }
        $this->seedSet();
        $request = new ServerRequest('GET', 'https://localhost/slothsoft@mtg/cron/cards', ['Accept-Encoding' => 'gzip']);
        $response = (new LookupAssetStrategy())->process($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('filename="work.txt"', $response->getHeaderLine('Content-Disposition'));
        self::assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('no', $response->getHeaderLine('X-Accel-Buffering'));
        self::assertFalse($response->hasHeader('Content-Length'));
        self::assertFalse($response->hasHeader('Content-Encoding'));
        $body = $response->getBody();
        try {
            $log = $body->read(1024);
            self::assertStringContainsString('Start: Initializing...', $log);
            self::assertSame(1, substr_count($log, "\n"));
            while (! $body->eof()) {
                $log .= $body->read(1024);
            }
        } finally {
            $body->close();
        }
        
        $this->assertLogOrder($log, 'Start: Initializing...', 'PrepareGatherer: Preparing 1 set downloads!', 'FetchGatherer: Fetching "Fixture Set"...',
            'FetchGatherer: Prepared to update 0 cards from "Fixture Set"!', 'UpdateIdTable: Updated   0/  0 cards!', 'PreparePrices: TODO');
        $this->assertLogOrder($log, 'PreparePrices: TODO', 'PrepareXml: Skipping card XML without a database connection.', 'End: Finished!');
        self::assertStringNotContainsString('PrepareImages:', $log);
    }
    
    /**
     * @throws Exception
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testOracleCardBatchIsPersistedBeforeTheNextPhase(): void {
        $host = getenv('MTG_TEST_MYSQL_HOST');
        $user = getenv('MTG_TEST_MYSQL_USER');
        $password = getenv('MTG_TEST_MYSQL_PASSWORD');
        if ($host === false || $user === false || $password === false || ! extension_loaded('mysqli')) {
            self::markTestSkipped('The Oracle database test requires mysqli and MTG_TEST_MYSQL connection settings.');
        }
        $cache = $this->seedSet();
        $description = "Draw a card & discard a card.\nGain 1 life.";
        $card = [
            'id' => self::CARD_ID,
            'setReleaseDate' => '2025-01-01T00:00:00Z',
            'oracleName' => 'Fixture Adept',
            'nameKebab' => 'fixture-adept',
            'oracleTypeLine' => 'Creature — Wizard',
            'oracleManaText' => '2U',
            'convertedManaCost' => 3,
            'oracleText' => '$a',
            'rarityName' => 'Common',
            'setName' => 'Fixture Set',
            'setCode' => 'FIX',
            'cardNumberVariant' => '7',
            'languageCode' => 'en',
            'language' => ['code' => 'en-us'],
            'imageUrls' => ['medium' => self::CARD_IMAGE],
            'formatLegalities' => [['formatName' => 'Modern', 'legality' => 'Legal']]
        ];
        $playtest = array_replace($card, [
            'id' => self::PLAYTEST_ID,
            'oracleName' => 'Fixture Lotus (playtest)',
            'nameKebab' => 'fixture-lotus-playtest',
            'instanceName' => 'Fixture Lotus (playtest)',
            'instanceText' => 'Create &lt;i&gt;a token&lt;/i&gt;.',
            'oracleText' => null,
            'oracleTypeLine' => null,
            'oracleManaText' => '1000000',
            'convertedManaCost' => 1000000,
            'imageUrls' => ['medium' => GathererCatalog::CARD_IMAGES . 'medium/playtest.webp']
        ]);
        $this->storePage($cache, self::SET_PAGE, 'cards', 1, 2, [['setCode' => 'FIX', 'languageCode' => 'de']]);
        $this->storePage($cache, self::SET_PAGE . '?page=2', 'cards', 2, 2, [$card, $playtest], textRecord: 'a:T' . dechex(strlen($description)) . ',' . $description);
        
        $connection = new mysqli($host, $user, $password);
        $database = 'mtg_cron_' . bin2hex(random_bytes(8));
        self::assertTrue($connection->query('CREATE DATABASE ' . $database));
        try {
            Client::setDefaultAuthority(new Authority($host, $user, $password));
            $oracle = new Oracle($database);
            $manager = (new OracleWorkManager(2, $database))
                ->thenDo(Start::class)
                ->thenWait()
                ->thenDo(PrepareGatherer::class)
                ->thenWait()
                ->thenDo(PreparePrices::class)
                ->thenWait()
                ->thenDo(PrepareXml::class)
                ->thenWait()
                ->thenDo(End::class);
            $log = '';
            foreach ($manager->toChunks() as $chunk) {
                $log .= $chunk;
                if (str_contains($chunk, 'PreparePrices: TODO')) {
                    self::assertSame('Fixture Adept', $oracle->getIdTable()->getNameByOracleId(self::CARD_ID), $log);
                    self::assertSame('0', (string) ($oracle->getIdTable()->getCardByName('Fixture Adept')['price'] ?? ''));
                }
            }
            $this->assertLogOrder($log, 'Prepared to update 2 cards', 'Updated   2/  2 cards! Last card: Fixture Lotus', 'PreparePrices: TODO',
                'PrepareXml: Preparing XML for 2 cards!', 'FetchXml: Wrote XML for 2 cards!', 'End: Finished!');
            $document = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@mtg/static/oracle'))->toDocument();
            $search = $oracle->createSearchElement($document, ['name' => 'adept', 'expansion_abbr' => 'fix']);
            $result = $search->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'card')->item(0);
            self::assertInstanceOf(DOMElement::class, $result);
            self::assertSame('Fixture Adept', $result->getAttribute('name'));
            self::assertSame('Creature', $result->getAttribute('type'));
            self::assertSame('Creature — Wizard', $result->getAttribute('type-line'));
            self::assertSame('{2}{U}', $result->getAttribute('cost'));
            self::assertSame($description, $result->getAttribute('description'));
            self::assertSame('/slothsoft@mtg/image-card?oracle_id=' . self::CARD_ID, $result->getAttribute('href-image'));
            self::assertSame('/slothsoft@mtg/image-rarity?expansion_abbr=fix&rarity=common', $result->getAttribute('href-rarity'));
            self::assertSame(GathererCatalog::URL . '/FIX/en-us/7/fixture-adept', $result->getAttribute('href-oracle'));
            self::assertSame('Blue', $result->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'color')->item(0)?->textContent);
            self::assertSame('Modern', $result->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'legality')->item(0)?->textContent);
            $root = $document->documentElement;
            self::assertNotNull($root);
            $root->appendChild($search);
            self::assertTrue($document->schemaValidate('farah://slothsoft@mtg/schema/oracle/1.0'));
            $renderInput = new DOMDocument();
            $renderInput->appendChild($renderInput->createElement('data'))->appendChild($renderInput->importNode($root, true));
            $stylesheet = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@mtg/xsl/_search'))->toDocument();
            $processor = new XSLTProcessor();
            $processor->registerPHPFunctions('strtolower');
            self::assertTrue($processor->importStylesheet($stylesheet));
            $html = $processor->transformToXML($renderInput);
            self::assertIsString($html);
            self::assertStringContainsString('data-category="Creature"', $html);
            self::assertStringContainsString('data-category="Export"', $html);
            self::assertStringContainsString('data-card-name="Fixture Adept"', $html);
            self::assertStringContainsString('data-src="/slothsoft@mtg/image-card?oracle_id=' . self::CARD_ID . '"', $html);
            $lotus = $oracle->createCardElement($document, 'Fixture Lotus');
            self::assertInstanceOf(DOMElement::class, $lotus);
            self::assertSame('Create a token.', $lotus->getAttribute('description'));
            self::assertSame('1000000', $lotus->getAttribute('cmc'));
            self::assertSame(GathererCatalog::URL . '/FIX/en-us/7/fixture-lotus-playtest', $lotus->getAttribute('href-oracle'));
            self::assertSame(self::PLAYTEST_ID, $oracle->getIdTable()->getCardByName('Fixture Lotus')['oracle_id'] ?? null);
            
            $table = $oracle->getIdTable();
            $imported = $table->getCardListByName('Fixture Adept')[0] ?? null;
            self::assertIsArray($imported);
            self::assertSame(self::CARD_IMAGE, $imported['image']);
            unset($imported['id']);
            $otherSet = 'local set.1';
            self::assertTrue($table->createRow([
                    'name' => 'Local Art',
                    'oracle_id' => 'local-art',
                    'oracle_url' => '',
                    'expansion_abbr' => $otherSet,
                    'image' => 'ftp://images.example.test/fixture.jpg'
                ] + $imported));
            
            ServerEnvironment::setDataDirectory(temp_dir(self::class));
            $imageDirectory = dirname(OracleInfo::getImagePath($imported));
            self::assertTrue(mkdir($imageDirectory, 0777, true));
            foreach ([self::CARD_ID, self::PLAYTEST_ID] as $id) {
                $path = $imageDirectory . DIRECTORY_SEPARATOR . $id . '.png';
                self::assertTrue(copy(__DIR__ . '/../../assets/images/color.u.png', $path));
            }
            $rarity = OracleInfo::getRarityPath(['expansion_abbr' => 'fix', 'rarity' => 'common']);
            self::assertTrue(mkdir(dirname($rarity), 0777, true));
            self::assertTrue(copy(__DIR__ . '/../../assets/images/color.u.png', $rarity));
            $localImage = OracleInfo::getImagePath(['expansion_abbr' => $otherSet, 'oracle_id' => 'local-art']);
            self::assertTrue(mkdir(dirname($localImage), 0777, true));
            self::assertTrue(copy(__DIR__ . '/../../assets/images/color.u.png', $localImage));
            $warmup = (new OracleWorkManager(2, $database))->thenDo(PrepareImages::class, ['set' => null])->thenWait()->thenDo(End::class);
            $warmupLog = implode('', iterator_to_array($warmup->toChunks(), false));
            $this->assertLogOrder($warmupLog, 'Preparing images for 2 sets.', 'fix: Queuing 2 card images.', 'End: Finished!');
            $this->assertLogOrder($warmupLog, 'Preparing images for 2 sets.', 'local set.1: Queuing 1 card images.', 'End: Finished!');
            self::assertStringNotContainsString('unavailable', $warmupLog);
            self::assertSame('Fixture Lotus', $oracle->getIdTable()->getCardByNameInSet('Fixture Lotus', 'fix')['name'] ?? null);
            self::assertNull($oracle->getIdTable()->getCardByNameInSet('Fixture Lotus', 'absent'));
            
            $oldImage = GathererCatalog::CARD_IMAGES . 'medium/fixture.png';
            self::assertTrue($table->updateRowByName(['price' => 2.5, 'image' => $oldImage], 'Fixture Adept'));
            self::assertSame($oldImage, $table->getCardByName('Fixture Adept')['image'] ?? null);
            $card['oracleText'] = 'Draw two cards.';
            $this->storePage($cache, self::SET_PAGE . '?page=2', 'cards', 2, 2, [$card, $playtest]);
            $retry = (new OracleWorkManager(2, $database))->thenDo(PrepareGatherer::class)->thenWait()->thenDo(PrepareXml::class, ['set' => 'FIX']);
            $retryLog = implode('', iterator_to_array($retry->toChunks(), false));
            self::assertStringContainsString('FetchXml: Wrote XML for 2 cards!', $retryLog);
            $reimported = $table->getCardListByName('Fixture Adept') ?? [];
            self::assertCount(1, $reimported);
            self::assertSame(self::CARD_IMAGE, $reimported[0]['image']);
            self::assertSame('2.5', (string) ($oracle->getIdTable()->getCardByName('Fixture Adept')['price'] ?? ''));
            self::assertStringContainsString('Draw two cards.', $oracle->getXMLTable()->getXMLListByNameList(['Fixture Adept'])[0] ?? '');
            
            $source = 'farah://slothsoft@mtg-test-files/custom-sets';
            for ($run = 0; $run < 2; $run++) {
                $custom = (new OracleWorkManager(2, $database))->thenDo(PrepareCustom::class, ['source' => $source])->thenWait()
                    ->thenDo(PrepareXml::class, ['custom' => true]);
                $customLog = implode('', iterator_to_array($custom->toChunks(), false));
                $this->assertLogOrder($customLog, 'Preparing 1 custom sets', 'Imported 2 custom cards', 'FetchXml: Wrote XML for 1 cards!');
            }
            self::assertCount(3, $table->getCardListByName('Fixture Adept') ?? []);
            self::assertSame('custom-fixture-012', $table->getCardByName('Fixture Adept')['oracle_id'] ?? null);
            self::assertSame(self::CARD_ID, $table->getCardByNameInSet('Fixture Adept', 'fix')['oracle_id'] ?? null);
            foreach ([7, 12] as $number) {
                $id = sprintf('custom-fixture-%03d', $number);
                $printing = $table->getCardByOracleId($id);
                self::assertNotNull($printing);
                self::assertSame('2024-01-01', $printing['set_release_date']);
                self::assertSame(
                    file_get_contents(__DIR__ . '/../../test-files/custom-sets/fixture-files/card.' . $number . '.png'),
                    file_get_contents(OracleInfo::getImagePath($printing))
                );
            }
            $search = $oracle->createSearchElement($document, ['name' => 'adept', 'expansion_abbr' => 'fix']);
            $winner = $search->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'card')->item(0);
            self::assertInstanceOf(DOMElement::class, $winner);
            self::assertSame('/slothsoft@mtg/image-card?oracle_id=custom-fixture-012', $winner->getAttribute('href-image'));
            self::assertSame('/slothsoft@mtg/image-rarity?expansion_abbr=custom-fixture&rarity=mythic%20rare', $winner->getAttribute('href-rarity'));
            self::assertSame(
                file_get_contents(__DIR__ . '/../../test-files/custom-sets/fixture-files/set-symbol.png'),
                file_get_contents('farah://slothsoft@mtg/image-rarity?expansion_abbr=custom-fixture&rarity=mythic%20rare')
            );
            self::assertSame('Vigilance', $winner->getAttribute('description'));
            self::assertStringContainsString('oracle_id=custom-fixture-012', $oracle->getXMLTable()->getXMLListByNameList(['Fixture Adept'])[0] ?? '');
            
            $tokenQuery = ['type' => 'Token', 'expansion_abbr_prefix' => 'custom-'];
            $byName = $oracle->createSearchElement($document, $tokenQuery);
            self::assertCount(1, $byName->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'card'));
            $byPrinting = $oracle->createSearchElement($document, $tokenQuery, allPrintings: true);
            $imageUrls = [];
            foreach ($byPrinting->getElementsByTagNameNS(Oracle::XML_NAMESPACE, 'card') as $printing) {
                self::assertSame('Fixture Adept', $printing->getAttribute('name'));
                $imageUrls[] = $printing->getAttribute('href-image');
            }
            self::assertSame([
                '/slothsoft@mtg/image-card?oracle_id=custom-fixture-007',
                '/slothsoft@mtg/image-card?oracle_id=custom-fixture-012'
            ], $imageUrls);
            
            $refreshLog = implode('', iterator_to_array($retry->toChunks(), false));
            self::assertStringContainsString('FetchXml: Wrote XML for 2 cards!', $refreshLog);
            self::assertStringContainsString('oracle_id=custom-fixture-012', $oracle->getXMLTable()->getXMLListByNameList(['Fixture Adept'])[0] ?? '');
        } finally {
            $connection->query('DROP DATABASE ' . $database);
            $connection->close();
        }
    }
    
    /** @throws Exception */
    private function seedSet(): CacheDirectoryStorage {
        ServerEnvironment::setCacheDirectory(temp_dir(self::class));
        $cache = new CacheDirectoryStorage('mtg-remote');
        $this->storePage($cache, self::SET_LIST, 'sets', 1, 1, [['setCode' => 'FIX', 'setName' => 'Fixture Set']], true);
        $this->storePage($cache, self::SET_PAGE, 'cards', 1, 0, []);
        return $cache;
    }
    
    /**
     * @param list<array<string, mixed>> $items
     * @throws JsonException
     */
    private function storePage(CacheDirectoryStorage $cache, string $url, string $key, int $page, int $totalPages, array $items, bool $html = false, string $textRecord = ''): void {
        $payload = $textRecord . '1:' . json_encode([$key => ['pageIndex' => $page, 'totalPages' => $totalPages, 'items' => $items]], JSON_THROW_ON_ERROR) . "\n";
        if ($html) {
            $script = 'self.__next_f.push(' . json_encode([1, $payload], JSON_THROW_ON_ERROR) . ')';
            $payload = '<html lang="en"><script>' . $script . '</script></html>';
        }
        $cache->store($url, $payload, time());
    }
    
    private function assertLogOrder(string $log, string ...$messages): void {
        $offset = 0;
        foreach ($messages as $message) {
            $position = strpos($log, $message, $offset);
            self::assertIsInt($position, 'Expected "' . $message . '" in order. Log:' . PHP_EOL . $log);
            $offset = $position + strlen($message);
        }
    }
}
