<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use DOMDocument;
use DOMException;
use RuntimeException;
use Slothsoft\MTG\OracleInfo;

/** Builds the card nodes consumed by the existing Oracle search templates. */
final class OracleCardXml {
    /**
     * @param array<string, mixed> $card
     * @throws DOMException
     */
    public static function create(array $card): string {
        $document = new DOMDocument('1.0', 'UTF-8');
        $node = $document->createElement('card');
        $document->appendChild($node);
        $rarity = OracleInfo::getCardRarityName($card);
        $setCode = strtoupper($card['expansion_abbr']);
        $image = $card['image'];
        $oracleUrl = $card['oracle_url'] ?? '';
        $hrefs = [
            'href-oracle' => str_starts_with($oracleUrl, GathererCatalog::URL . '/') ? $oracleUrl : GathererCatalog::URL . '/search?searchTerm=' . rawurlencode($card['name']),
            'href-image' => $image,
            'href-rarity' => sprintf('https://gatherer-static.wizards.com/set_symbols/%s/small-%s-%s.png', $setCode, strtolower(str_replace(' ', '-', $rarity)), $setCode)
        ];
        foreach (['name', 'description', 'cost', 'cmc', 'price'] as $key) {
            $node->setAttribute($key, (string) $card[$key]);
        }
        $node->setAttribute('type', OracleInfo::getCardTypeName($card));
        $node->setAttribute('type-line', $card['type']);
        $node->setAttribute('rarity', $rarity);
        foreach ($hrefs as $key => $value) {
            $node->setAttribute($key, $value);
        }
        $set = $document->createElement('set');
        $set->appendChild($document->createTextNode($card['expansion_name']));
        $node->appendChild($set);
        
        $colors = array_filter(OracleInfo::getCardColorList($card));
        foreach (array_keys(array_diff_key($colors, ['Colorless' => 0]) ?: ['Colorless' => 0]) as $color) {
            $node->appendChild($document->createElement('color', $color));
        }
        foreach (preg_split('/\R/', $card['legality'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $format) {
            $legality = $document->createElement('legality');
            $legality->appendChild($document->createTextNode($format));
            $node->appendChild($legality);
        }
        $xml = $document->saveXML($node);
        if ($xml === false) {
            throw new RuntimeException('Could not serialize card XML for ' . $card['name']);
        }
        return $xml;
    }
}
