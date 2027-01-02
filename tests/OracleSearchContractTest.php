<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMDocument;
use DOMElement;
use DOMException;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slothsoft\MTG\Oracle\OracleCardXml;

final class OracleSearchContractTest extends TestCase {
    
    /**
     * @param array<string, string|list<string>>|string $input
     * @param array<string, string> $expected
     * @throws DOMException
     */
    #[DataProvider('queryProvider')]
    public function testServerSearchKeepsItsQueryAttributesAndCards(array|string $input, array $expected): void {
        $doc = new DOMDocument();
        $ids = $this->getMockBuilder(OracleIdTable::class)->disableOriginalConstructor()->onlyMethods(['searchNameByCard', 'getPreferredCardsByNames'])->getMock();
        $ids->expects($this->once())->method('searchNameByCard')->with($this->callback(function (array $query) use ($expected): bool {
            foreach ($expected as $key => $value) {
                $this->assertSame($value, $query[$key]);
            }
            return true;
        }))->willReturn(['Forest']);
        $ids->expects($this->once())->method('getPreferredCardsByNames')->with(['Forest'])->willReturn([[
            'name' => 'Forest',
            'oracle_id' => 'forest',
            'description' => '',
            'type' => 'Basic Land',
            'cost' => '',
            'cmc' => 0,
            'price' => 0,
            'rarity' => 'Common',
            'expansion_name' => 'Fixture Set',
            'expansion_abbr' => 'fix',
            'legality' => ''
        ]]);
        $oracle = $this->getMockBuilder(Oracle::class)->setConstructorArgs(['mtg', $doc])->onlyMethods(['getIdTable'])->getMock();
        $oracle->expects($this->atLeastOnce())->method('getIdTable')->willReturn($ids);
        $result = $oracle->createSearchElement($doc, $input);
        $doc->appendChild($result);
        $this->assertSame('smo:search', $result->tagName);
        $this->assertSame(Oracle::XML_VERSION, $result->getAttribute('version'));
        $this->assertSame('1', $result->getAttribute('stock'));
        foreach ($expected as $key => $value) {
            $this->assertSame($value, $result->getAttribute('query-' . $key));
        }
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('smo', Oracle::XML_NAMESPACE);
        $this->assertSame('Forest', $xpath->evaluate('string(/smo:search/smo:card/@name)'));
    }
    
    #[DataProvider('oracleUrlProvider')]
    public function testCardReadersUseGeneratedUrls(?string $oracleUrl): void {
        $doc = new DOMDocument();
        $cardXml = OracleCardXml::create([
            'name' => 'Rock & Roll',
            'oracle_id' => 'rock-and-roll',
            'description' => '',
            'type' => 'Artifact',
            'cost' => '{2}',
            'cmc' => 2,
            'price' => 0,
            'rarity' => 'Uncommon',
            'expansion_name' => 'Fixture Set',
            'expansion_abbr' => 'fix',
            'legality' => '',
            'oracle_url' => $oracleUrl
        ]);
        $xml = $this->getMockBuilder(OracleXMLTable::class)->disableOriginalConstructor()->onlyMethods(['getXMLListByNameList'])->getMock();
        $xml->expects($this->exactly(2))->method('getXMLListByNameList')->with(['Rock & Roll'])->willReturn([$cardXml]);
        $oracle = $this->getMockBuilder(Oracle::class)->setConstructorArgs(['mtg', $doc])->onlyMethods(['getXMLTable'])->getMock();
        $oracle->expects($this->atLeastOnce())->method('getXMLTable')->willReturn($xml);
        
        $fragment = $oracle->createCardFragment($doc, ['Rock & Roll']);
        foreach ([$fragment?->firstChild, $oracle->createCardElement($doc, 'Rock & Roll')] as $card) {
            self::assertInstanceOf(DOMElement::class, $card);
            self::assertSame(Oracle::XML_NAMESPACE, $card->namespaceURI);
            self::assertSame('/slothsoft@mtg/image-card?oracle_id=rock-and-roll', $card->getAttribute('href-image'));
            self::assertSame('/slothsoft@mtg/image-rarity?expansion_abbr=fix&rarity=uncommon', $card->getAttribute('href-rarity'));
            self::assertSame($oracleUrl !== null, $card->hasAttribute('href-oracle'));
            self::assertSame($oracleUrl ?? '', $card->getAttribute('href-oracle'));
        }
    }
    
    /** @return iterable<string, array{?string}> */
    public static function oracleUrlProvider(): iterable {
        yield 'supplied card link' => ['https://cards.example.test/rock-and-roll'];
        yield 'no card link' => [null];
    }
    
    /**
     * @return iterable<string, array{array<string, string|list<string>>|string, array<string, string>}>
     */
    public static function queryProvider(): iterable {
        yield 'server array query' => [['name' => 'Forest', 'rarity' => ['Common', 'Uncommon']], ['name' => 'Forest', 'rarity' => 'Common Uncommon']];
        yield 'plain name' => ['Forest', ['name' => 'Forest']];
        yield 'set and number' => ['tst#42', ['name' => '', 'expansion_abbr' => 'tst', 'expansion_number' => '42']];
    }
}
