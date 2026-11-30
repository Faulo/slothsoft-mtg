<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMDocument;
use DOMException;

/** @internal */
class OracleXSLT {
    
    /**
     * @throws DOMException
     */
    public static function cardsByExpansion(string $expansion): DOMDocument {
        $query = [
            'expansion_name' => $expansion
        ];
        
        $dataDoc = new DOMDocument();
        $oracle = new Oracle('mtg', $dataDoc);
        
        $retNode = $dataDoc->createElementNS(Oracle::XML_NAMESPACE, 'smo:oracle');
        $retNode->setAttribute('version', Oracle::XML_VERSION);
        
        $retNode->appendChild($oracle->createCategoriesElement($dataDoc));
        $retNode->appendChild($oracle->createSearchElement($dataDoc, $query));
        
        $dataDoc->appendChild($retNode);
        
        return $dataDoc;
    }
}
