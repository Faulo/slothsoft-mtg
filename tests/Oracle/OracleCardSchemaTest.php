<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Schema\SchemaLocator;
use Slothsoft\MTG\Oracle;

final class OracleCardSchemaTest extends TestCase {
    /**
     * @param array<string, mixed> $printing
     */
    #[DataProvider('printingProvider')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPublishedSchemaValidatesGeneratedCardXml(array $printing): void {
        $schemaLocation = 'farah://slothsoft@mtg/schema/oracle/1.0';
        $url = FarahUrl::createFromReference($schemaLocation);
        $result = Module::resolveToResult($url);
        self::assertSame('application/x-xsd+xml', $result->lookupMimeType());
        $schema = $result->lookupDOMWriter()->toDocument()->saveXML();
        self::assertIsString($schema);
        
        $card = $printing + [
                'name' => 'Fixture Lotus',
                'oracle_id' => 'fixture-lotus',
                'description' => '',
                'cost' => '{0}',
                'cmc' => 0,
                'price' => 0,
                'type' => 'Artifact',
                'rarity' => 'Rare',
                'expansion_name' => 'Fixture Set',
                'expansion_abbr' => 'fix',
                'legality' => ''
            ];
        $document = new DOMDocument();
        self::assertTrue($document->loadXML(OracleCardXml::create($card)));
        self::assertSame(Oracle::XML_NAMESPACE, $document->documentElement?->namespaceURI);
        self::assertSame($schemaLocation, (new SchemaLocator())->findSchemaLocation($document));
        self::assertTrue($document->schemaValidateSource($schema));
    }
    
    /** @return iterable<string, array{array<string, mixed>}> */
    public static function printingProvider(): iterable {
        yield 'colorless without a printing link or format legalities' => [[]];
        yield 'multicolor with a printing link and multiple format legalities' => [[
            'name' => 'Rock & Roll',
            'description' => 'Draw a card & discard a card.',
            'cost' => '{2}{U}{R}',
            'cmc' => 4,
            'price' => 2.5,
            'type' => 'Creature — Wizard',
            'oracle_url' => 'https://gatherer.wizards.com/FIX/en-us/7/rock-and-roll',
            'legality' => "Modern\nVintage"
        ]];
    }
}
