<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use mysqli;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\CacheDirectoryStorage;
use Slothsoft\Core\DBMS\Authority;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareGatherer;
use Slothsoft\MTG\Oracle\Work\PreparePrices;
use Slothsoft\MTG\OracleInfo;

final class WorkBuilderTest extends TestCase {
    private const SET_LIST = 'https://gatherer.wizards.com/Pages/Advanced.aspx';
    private const CHECKLIST = 'https://gatherer.wizards.com/Pages/Search/Default.aspx?output=checklist&action=advanced&special=true&set=["Fixture+Set"]&page=';
    private const EMPTY_PAGE = '<html lang="en" xmlns="http://www.w3.org/1999/xhtml"><body><table/></body></html>';

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testWorkAssetStreamsItsPhasesInOrder(): void {
        $this->seedSet();
        $result = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@mtg/data/work'));
        self::assertSame('work.txt', $result->lookupFileName());
        self::assertSame('text/plain', $result->lookupMimeType());
        $log = $result->lookupStringWriter()->toString();

        $this->assertLogOrder($log, 'Start: Initializing...', 'FetchCustom: TODO', 'PreparePrices: TODO');
        $this->assertLogOrder($log, 'Start: Initializing...', 'PrepareGatherer: Preparing 1 set downloads!', 'FetchGatherer: Fetching "Fixture Set"...',
            'FetchGatherer: Prepared to update 0 cards from "Fixture Set"!', 'UpdateIdTable: Updated   0/  0 cards!', 'PreparePrices: TODO');
        $this->assertLogOrder($log, 'PreparePrices: TODO', 'PrepareXml: TODO', 'End: Finished!');
        $this->assertLogOrder($log, 'PreparePrices: TODO', 'PrepareImages: TODO', 'End: Finished!');
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testOracleCardBatchIsPersistedBeforeTheNextPhase(): void {
        $host = getenv('MTG_TEST_MYSQL_HOST');
        $user = getenv('MTG_TEST_MYSQL_USER');
        $password = getenv('MTG_TEST_MYSQL_PASSWORD');
        if ($host === false || $user === false || $password === false || ! extension_loaded('mysqli')) {
            self::markTestSkipped('The Oracle database test requires mysqli and MTG_TEST_MYSQL connection settings.');
        }
        $cache = $this->seedSet();
        $cache->store(self::CHECKLIST . '0', <<<'HTML'
            <html lang="en" xmlns="http://www.w3.org/1999/xhtml"><body><table>
                <tr class="cardItem"><td><a class="nameLink" href="?multiverseid=123456">Fixture Adept</a></td></tr>
            </table></body></html>
            HTML, time());
        $cache->store(self::CHECKLIST . '1', self::EMPTY_PAGE, time());
        $cache->store(sprintf(OracleInfo::URL_ORACLE, 123456), <<<'HTML'
            <html lang="en" xmlns="http://www.w3.org/1999/xhtml"><body>
            <h1 class="contentTitle">Fixture Adept</h1>
            <table><tr><td id="fixture-card">
                <div><span class="label">Card Name:</span><span class="value">Fixture Adept</span></div>
                <div><span class="label">Types:</span><span class="value">Creature</span></div>
                <div><span class="label">Rarity:</span><span class="value">Common</span></div>
                <div><span class="label">Expansion:</span><span class="value"><img src="symbol?set=FIX&amp;size=small"/>Fixture Set</span></div>
                <div><span class="label">Card Number:</span><span class="value">7</span></div>
            </td></tr></table>
            </body></html>
            HTML, time());
        $cache->store(OracleInfo::URL_GALLERY_HOST . OracleInfo::URL_GALLERY_INDEX, '{"data":[]}', time());
        $cache->store(OracleInfo::URL_LEGALITY_MODERN, self::EMPTY_PAGE, time());

        $connection = new mysqli($host, $user, $password);
        $database = 'mtg_cron_' . bin2hex(random_bytes(8));
        self::assertTrue($connection->query('CREATE DATABASE ' . $database));
        try {
            Client::setDefaultAuthority(new Authority($host, $user, $password));
            $manager = (new OracleWorkManager(2, $database))
                ->thenDo(PrepareGatherer::class)
                ->thenWait()
                ->thenDo(PreparePrices::class)
                ->thenWait()
                ->thenDo(End::class);
            $log = '';
            foreach ($manager->toChunks() as $chunk) {
                $log .= $chunk;
                if (str_contains($chunk, 'PreparePrices: TODO')) {
                    self::assertSame('Fixture Adept', (new Oracle($database))->getIdTable()->getNameByOracleId(123456), $log);
                }
            }
            $this->assertLogOrder($log, 'Prepared to update 1 cards', 'Updated   1/  1 cards! Last card: Fixture Adept', 'PreparePrices: TODO', 'End: Finished!');
        } finally {
            $connection->query('DROP DATABASE ' . $database);
            $connection->close();
        }
    }

    private function seedSet(): CacheDirectoryStorage {
        ServerEnvironment::setCacheDirectory(temp_dir(self::class));
        $cache = new CacheDirectoryStorage('mtg-remote');
        $cache->store(self::SET_LIST, '<div id="autoCompleteSourceBoxsetAddText0_InnerTextBoxcontainer"><span>Fixture Set</span></div>', time());
        $cache->store(self::CHECKLIST . '0', self::EMPTY_PAGE, time());
        return $cache;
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
