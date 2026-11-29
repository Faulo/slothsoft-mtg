<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use DOMDocument;
use DOMElement;
use Exception;
use JsonException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\CacheDirectoryStorage;
use Slothsoft\Core\DBMS\Authority;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareGatherer;
use Slothsoft\MTG\Oracle\Work\PreparePrices;
use Slothsoft\MTG\Oracle\Work\PrepareXml;
use Slothsoft\MTG\Oracle\Work\Start;

final class WorkBuilderTest extends TestCase {
    private const SET_LIST = GathererCatalog::URL . '/sets';
    
    private const SET_PAGE = GathererCatalog::URL . '/sets/FIX';
    
    private const CARD_IMAGE = GathererCatalog::CARD_IMAGES . 'medium/fixture.webp';
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @throws Exception
     */
    public function testWorkAssetStreamsItsPhasesInOrder(): void {
        foreach ([Client::ENV_CONNECTION_SERVER, Client::ENV_CONNECTION_USER, Client::ENV_CONNECTION_PASSWORD, Client::ENV_CONNECTION_PASSWORD_FILE] as $name) {
            putenv($name);
        }
        $this->seedSet();
        $result = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@mtg/data/work'));
        self::assertSame('work.txt', $result->lookupFileName());
        self::assertSame('text/plain', $result->lookupMimeType());
        $log = $result->lookupStringWriter()->toString();
        
        $this->assertLogOrder($log, 'Start: Initializing...', 'FetchCustom: TODO', 'PreparePrices: TODO');
        $this->assertLogOrder($log, 'Start: Initializing...', 'PrepareGatherer: Preparing 1 set downloads!', 'FetchGatherer: Fetching "Fixture Set"...',
            'FetchGatherer: Prepared to update 0 cards from "Fixture Set"!', 'UpdateIdTable: Updated   0/  0 cards!', 'PreparePrices: TODO');
        $this->assertLogOrder($log, 'PreparePrices: TODO', 'PrepareXml: Skipping card XML without a database connection.', 'End: Finished!');
        $this->assertLogOrder($log, 'PreparePrices: TODO', 'PrepareImages: TODO', 'End: Finished!');
    }
    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @throws Exception
     */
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
            'resourceId' => 'fixture',
            'multiverseId' => 123456,
            'oracleName' => 'Fixture Adept',
            'oracleTypeLine' => 'Creature — Wizard',
            'oracleManaText' => '2U',
            'convertedManaCost' => 3,
            'oracleText' => '$a',
            'rarityName' => 'Common',
            'setName' => 'Fixture Set',
            'setCode' => 'FIX',
            'cardNumberVariant' => '7',
            'languageCode' => 'en',
            'imageUrls' => ['medium' => self::CARD_IMAGE],
            'formatLegalities' => [['formatName' => 'Modern', 'legality' => 'Legal']]
        ];
        $playtest = array_replace($card, [
            'resourceId' => 'playtest-fixture',
            'oracleName' => 'Fixture Lotus (playtest)',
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
                    self::assertSame('Fixture Adept', $oracle->getIdTable()->getNameByOracleId(123456), $log);
                    self::assertSame('0', (string) ($oracle->getIdTable()->getCardByName('Fixture Adept')['price'] ?? ''));
                }
            }
            $this->assertLogOrder($log, 'Prepared to update 2 cards', 'Updated   2/  2 cards! Last card: Fixture Lotus', 'PreparePrices: TODO',
                'PrepareXml: Preparing XML for 2 cards!', 'FetchXml: Wrote XML for 2 cards!', 'End: Finished!');
            $document = new DOMDocument();
            $search = $oracle->createSearchElement($document, ['name' => 'adept', 'expansion_abbr' => 'fix']);
            $result = $search->getElementsByTagName('card')->item(0);
            self::assertInstanceOf(DOMElement::class, $result);
            self::assertSame('Fixture Adept', $result->getAttribute('name'));
            self::assertSame('Creature', $result->getAttribute('type'));
            self::assertSame('Creature — Wizard', $result->getAttribute('type-line'));
            self::assertSame('{2}{U}', $result->getAttribute('cost'));
            self::assertSame($description, $result->getAttribute('description'));
            self::assertSame(self::CARD_IMAGE, $result->getAttribute('href-image'));
            self::assertSame('Blue', $result->getElementsByTagName('color')->item(0)?->textContent);
            self::assertSame('Modern', $result->getElementsByTagName('legality')->item(0)?->textContent);
            $lotus = $oracle->createCardElement($document, 'Fixture Lotus');
            self::assertInstanceOf(DOMElement::class, $lotus);
            self::assertSame('Create a token.', $lotus->getAttribute('description'));
            self::assertSame('1000000', $lotus->getAttribute('cmc'));
            self::assertLessThan(0, $oracle->getIdTable()->getCardByName('Fixture Lotus')['oracle_id'] ?? 0);
            
            self::assertTrue($oracle->getIdTable()->updateRowByName(['price' => 2.5], 'Fixture Adept'));
            $card['oracleText'] = 'Draw two cards.';
            $this->storePage($cache, self::SET_PAGE . '?page=2', 'cards', 2, 2, [$card, $playtest]);
            $retry = (new OracleWorkManager(2, $database))->thenDo(PrepareGatherer::class)->thenWait()->thenDo(PrepareXml::class);
            $retryLog = implode('', iterator_to_array($retry->toChunks(), false));
            self::assertStringContainsString('FetchXml: Wrote XML for 2 cards!', $retryLog);
            self::assertSame('2.5', (string) ($oracle->getIdTable()->getCardByName('Fixture Adept')['price'] ?? ''));
            self::assertStringContainsString('Draw two cards.', $oracle->getXMLTable()->getXMLListByNameList(['Fixture Adept'])[0] ?? '');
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
