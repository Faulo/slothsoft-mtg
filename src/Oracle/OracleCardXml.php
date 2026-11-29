<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use DOMDocument;
use DOMElement;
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
        $oracleUrl = $card['oracle_url'] ?? '';
        foreach (['name', 'description', 'cost', 'cmc', 'price'] as $key) {
            $node->setAttribute($key, (string) $card[$key]);
        }
        $node->setAttribute('type', OracleInfo::getCardTypeName($card));
        $node->setAttribute('type-line', $card['type']);
        $node->setAttribute('rarity', $rarity);
        $node->setAttribute('href-oracle',
            str_starts_with($oracleUrl, GathererCatalog::URL . '/') ? $oracleUrl : GathererCatalog::URL . '/search?searchTerm=' . rawurlencode($card['name']));
        self::setImageUrls($node, $card);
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
    
    /** Normalize image routes in previously generated Oracle XML. */
    public static function restoreLegacyImageUrls(DOMElement $node): void {
        $legacyPrefix = '/getData.php/mtg/';
        foreach (['href-image', 'href-rarity'] as $attribute) {
            $url = $node->getAttribute($attribute);
            if (str_starts_with($url, $legacyPrefix)) {
                $node->setAttribute($attribute, '/slothsoft@mtg/' . substr($url, strlen($legacyPrefix)));
            }
        }
        
        // The first Gatherer importer stored the printing's set code in the symbol URL.
        $symbolUrl = $node->getAttribute('href-rarity');
        if (! str_starts_with($symbolUrl, GathererCatalog::SET_SYMBOLS)) {
            return;
        }
        $set = explode('/', substr($symbolUrl, strlen(GathererCatalog::SET_SYMBOLS)), 2)[0];
        if (! OracleImageCache::isSetCode($set)) {
            return;
        }
        self::setImageUrls($node, [
            'name' => $node->getAttribute('name'),
            'expansion_abbr' => strtolower($set),
            'rarity' => $node->getAttribute('rarity')
        ]);
    }
    
    /** @param array<string, mixed> $card */
    private static function setImageUrls(DOMElement $node, array $card): void {
        $node->setAttribute('href-image', OracleInfo::getImageURL($card) . '&set=' . rawurlencode($card['expansion_abbr']));
        $node->setAttribute('href-rarity', OracleInfo::getRarityURL($card));
    }
}
