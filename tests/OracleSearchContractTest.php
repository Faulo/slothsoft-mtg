<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMDocument;
use DOMElement;
use DOMException;
use DOMXPath;
use PHPUnit\Framework\TestCase;

final class OracleSearchContractTest extends TestCase {
    
    /**
     * @param array<string, string|list<string>>|string $input
     * @param array<string, string> $expected
     * @dataProvider queryProvider
     * @throws DOMException
     */
    public function testServerSearchKeepsItsQueryAttributesAndCards(array|string $input, array $expected): void {
        $doc = new DOMDocument();
        $ids = $this->getMockBuilder(OracleIdTable::class)->disableOriginalConstructor()->onlyMethods(['searchNameByCard'])->getMock();
        $ids->expects($this->once())->method('searchNameByCard')->with($this->callback(function (array $query) use ($expected): bool {
            foreach ($expected as $key => $value) {
                $this->assertSame($value, $query[$key]);
            }
            return true;
        }))->willReturn(['Forest']);
        $xml = $this->getMockBuilder(OracleXMLTable::class)->disableOriginalConstructor()->onlyMethods(['getXMLListByNameList'])->getMock();
        //language=XML
        $cardXml = '<card name="Forest" rarity="Common"/>';
        $xml->expects($this->once())->method('getXMLListByNameList')->with(['Forest'])->willReturn([$cardXml]);
        $oracle = $this->getMockBuilder(Oracle::class)->setConstructorArgs(['mtg', $doc])->onlyMethods(['getIdTable', 'getXMLTable'])->getMock();
        $oracle->method('getIdTable')->willReturn($ids);
        $oracle->method('getXMLTable')->willReturn($xml);
        $result = $oracle->createSearchElement($doc, $input);
        $doc->appendChild($result);
        $this->assertSame('search', $result->tagName);
        $this->assertSame('1', $result->getAttribute('stock'));
        foreach ($expected as $key => $value) {
            $this->assertSame($value, $result->getAttribute('query-' . $key));
        }
        $this->assertSame('Forest', (new DOMXPath($doc))->evaluate('string(/search/card/@name)'));
    }
    
    /** @dataProvider legacyImageUrlProvider */
    public function testCardReadersRestoreLocalImageUrls(string $image, string $rarity, string $expectedImage, string $expectedRarity): void {
        $doc = new DOMDocument();
        $xml = $this->getMockBuilder(OracleXMLTable::class)->disableOriginalConstructor()->onlyMethods(['getXMLListByNameList'])->getMock();
        $xml->expects($this->exactly(2))->method('getXMLListByNameList')->with(['Rock & Roll'])->willReturn([
            sprintf('<card name="Rock &amp; Roll" rarity="Uncommon" href-image="%s" href-rarity="%s"/>',
                htmlspecialchars($image, ENT_QUOTES | ENT_XML1), htmlspecialchars($rarity, ENT_QUOTES | ENT_XML1))
        ]);
        $oracle = $this->getMockBuilder(Oracle::class)->setConstructorArgs(['mtg', $doc])->onlyMethods(['getXMLTable'])->getMock();
        $oracle->method('getXMLTable')->willReturn($xml);
        
        $fragment = $oracle->createCardFragment($doc, ['Rock & Roll']);
        foreach ([$fragment?->firstChild, $oracle->createCardElement($doc, 'Rock & Roll')] as $card) {
            self::assertInstanceOf(DOMElement::class, $card);
            self::assertSame($expectedImage, $card->getAttribute('href-image'));
            self::assertSame($expectedRarity, $card->getAttribute('href-rarity'));
        }
    }
    
    /** @return iterable<string, array{string, string, string, string}> */
    public function legacyImageUrlProvider(): iterable {
        yield 'Gatherer URLs' => [
            'https://gatherer-static.wizards.com/Cards/medium/fixture.webp',
            'https://gatherer-static.wizards.com/set_symbols/FIX/small-uncommon-FIX.png',
            '/slothsoft@mtg/image-card?name=Rock%20%26%20Roll&set=fix',
            '/slothsoft@mtg/image-rarity?expansion_abbr=fix&rarity=uncommon'
        ];
        yield 'old MTG routes' => [
            '/getData.php/mtg/image-card?name=Rock%20%26%20Roll',
            '/getData.php/mtg/image-rarity?expansion_abbr=fix&rarity=Uncommon',
            '/slothsoft@mtg/image-card?name=Rock%20%26%20Roll',
            '/slothsoft@mtg/image-rarity?expansion_abbr=fix&rarity=Uncommon'
        ];
    }
    
    /**
     * @return iterable<string, array{array<string, string|list<string>>|string, array<string, string>}>
     */
    public function queryProvider(): iterable {
        yield 'server array query' => [['name' => 'Forest', 'rarity' => ['Common', 'Uncommon']], ['name' => 'Forest', 'rarity' => 'Common Uncommon']];
        yield 'plain name' => ['Forest', ['name' => 'Forest']];
        yield 'set and number' => ['tst#42', ['name' => '', 'expansion_abbr' => 'tst', 'expansion_number' => '42']];
    }
}
