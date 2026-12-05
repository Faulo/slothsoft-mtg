<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use DOMDocument;
use DOMElement;
use DOMException;
use RuntimeException;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\OracleInfo;

/**
 * Builds the card nodes consumed by the existing Oracle search templates.
 *
 * @internal
 */
final class OracleCardXml {
    /**
     * @param array<string, mixed> $card
     * @throws DOMException
     */
    public static function create(array $card): string {
        $document = new DOMDocument('1.0', 'UTF-8');
        $node = $document->appendChild(self::createElement($document, $card));
        $xml = $document->saveXML($node);
        if ($xml === false) {
            throw new RuntimeException('Could not serialize card XML for ' . $card['name']);
        }
        return $xml;
    }
    
    /**
     * @param array<string, mixed> $card
     * @throws DOMException
     */
    public static function createElement(DOMDocument $document, array $card): DOMElement {
        $node = $document->createElementNS(Oracle::XML_NAMESPACE, 'smo:card');
        $node->setAttribute('version', Oracle::XML_VERSION);
        foreach (['name', 'description', 'cost', 'cmc', 'price'] as $key) {
            $node->setAttribute($key, (string) $card[$key]);
        }
        $node->setAttribute('type', OracleInfo::getCardTypeName($card));
        $node->setAttribute('type-line', $card['type']);
        $node->setAttribute('rarity', OracleInfo::getCardRarityName($card));
        $oracleUrl = $card['oracle_url'] ?? '';
        if ($oracleUrl !== '') {
            $node->setAttribute('href-oracle', $oracleUrl);
        }
        $node->setAttribute('href-image', OracleInfo::getImageURL($card));
        $node->setAttribute('href-rarity', OracleInfo::getRarityURL($card));
        $set = $document->createElementNS(Oracle::XML_NAMESPACE, 'smo:set');
        $set->appendChild($document->createTextNode($card['expansion_name']));
        $node->appendChild($set);
        
        $colors = array_filter(OracleInfo::getCardColorList($card));
        foreach (array_keys(array_diff_key($colors, ['Colorless' => 0]) ?: ['Colorless' => 0]) as $color) {
            $node->appendChild($document->createElementNS(Oracle::XML_NAMESPACE, 'smo:color', $color));
        }
        foreach (preg_split('/\R/', $card['legality'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $format) {
            $legality = $document->createElementNS(Oracle::XML_NAMESPACE, 'smo:legality');
            $legality->appendChild($document->createTextNode($format));
            $node->appendChild($legality);
        }
        return $node;
    }
}
