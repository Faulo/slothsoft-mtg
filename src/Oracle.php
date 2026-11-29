<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use DOMDocument;
use DOMDocumentFragment;
use DOMElement;
use DOMException;
use DOMNode;
use Exception;
use LogicException;
use Serializable;
use Slothsoft\Core\Calendar\Seconds;
use Slothsoft\Core\DOMHelper;
use Slothsoft\MTG\Oracle\OracleCardXml;

class Oracle implements Serializable {
    
    private ?DOMDocument $doc;
    
    private string $dbName;
    
    private string $idTableName = 'oracle-ids';
    
    private string $xmlTableName = 'oracle-xml';
    
    private string $customTableName = 'oracle-custom';
    
    private ?OracleIdTable $idTable;
    
    private ?OracleXMLTable $xmlTable;
    
    private ?OracleCustomTable $customTable;
    
    private string $_oracleSetURL = 'https://gatherer.wizards.com/Pages/Advanced.aspx';
    
    private string $_oracleSetQuery = '//*[@id="autoCompleteSourceBoxsetAddText0_InnerTextBoxcontainer"]/*';
    
    /** @var list<string>|null */
    private ?array $_oracleSetList = null;
    
    /** @var list<string> */
    private array $_oracleSetBlacklist = [
        'Promo set for Gatherer'
    ];
    
    public function __construct(string $dbName, ?DOMDocument $doc = null) {
        $this->initialize($dbName, $doc);
    }
    
    private function initialize(string $dbName, ?DOMDocument $doc = null): void {
        $this->dbName = $dbName;
        
        $this->doc = $doc;
        
        $this->idTable = null;
        $this->xmlTable = null;
        $this->customTable = null;
        
        // $this->initTables();
        // my_dump(array_diff(OracleInfo::getSetList(), $this->getOracleSetList()));
    }
    
    public function initTables(): void {
        $table = $this->getIdTable();
        $table->init();
        $table = $this->getXMLTable();
        $table->init();
        $table = $this->getCustomTable();
        $table->init();
    }
    
    public function getIdTable(): OracleIdTable {
        if (! $this->idTable) {
            $this->idTable = new OracleIdTable($this->dbName, $this->idTableName);
        }
        return $this->idTable;
    }
    
    public function getXMLTable(): OracleXMLTable {
        if (! $this->xmlTable) {
            $this->xmlTable = new OracleXMLTable($this->dbName, $this->xmlTableName);
        }
        return $this->xmlTable;
    }
    
    public function getCustomTable(): OracleCustomTable {
        if (! $this->customTable) {
            $this->customTable = new OracleCustomTable($this->dbName, $this->customTableName);
        }
        return $this->customTable;
    }
    
    /**
     * @return array<array-key, array{name: string, count: int}>
     */
    public function getSetList(): array {
        $ret = [];
        $idTable = $this->getIdTable();
        foreach ($idTable->getExpansionList() ?? [] as $name) {
            $ret[$name] = [
                'name' => $name,
                'count' => count($idTable->getNameListBySetName($name) ?? [])
            ];
        }
        return $ret;
    }
    
    /**
     * @return list<string>|null
     * @throws Exception
     */
    public function getOracleSetList(bool $downloadFreshCopy = false): ?array {
        if ($this->_oracleSetList === null) {
            if ($xpath = (new RemoteDocumentLoader())->loadXPath($this->_oracleSetURL, $downloadFreshCopy ? 0 : Seconds::YEAR)) {
                $nodeList = $xpath->query($this->_oracleSetQuery);
                if ($nodeList === false) {
                    throw new LogicException('Invalid Oracle set XPath expression.');
                }
                $this->_oracleSetList = [];
                foreach ($nodeList as $node) {
                    if (! $node instanceof DOMElement) {
                        continue;
                    }
                    $set = (string) $xpath->evaluate('normalize-space(.)', $node);
                    if (strlen($set) and ! in_array($set, $this->_oracleSetBlacklist)) {
                        $this->_oracleSetList[] = $set;
                    }
                }
            }
        }
        return $this->_oracleSetList;
    }
    
    /**
     * @param array<string, string|array<array-key, string>>|string $inputQuery
     * @throws DOMException
     */
    public function createSearchElement(DOMDocument $dataDoc, array|string $inputQuery, int|string $stock = 1): DOMElement {
        if (is_array($inputQuery)) {
            $query = $inputQuery;
        } else {
            $match = null;
            if (preg_match('/(.+)#(.+)/', $inputQuery, $match)) {
                $query = [
                    'expansion_abbr' => $match[1],
                    'expansion_number' => $match[2]
                ];
            } else {
                $query = [
                    'name' => $inputQuery
                ];
            }
        }
        $defaults = array_fill_keys(['name', 'type', 'rarity', 'expansion_name', 'description', 'cost', 'legality', 'cmc', 'expansion_abbr', 'expansion_number'], '');
        $query = array_map(
            static fn(array|string $value): string => is_array($value) ? implode(' ', $value) : $value,
            array_merge($defaults, $query)
        );
        // my_dump([$stock, $query]);
        $retNode = $dataDoc->createElement('search');
        $retNode->setAttribute('query', ($query['name'] !== '' || is_array($inputQuery)) ? $query['name'] : $inputQuery);
        foreach ($query as $key => $val) {
            $retNode->setAttribute('query-' . $key, $val);
        }
        $retNode->setAttribute('stock', (string) $stock);
        // my_dump($query);
        /*
         * $cardList = implode('', $query) === $query['name']
         * ? $this->getXMLTable()->searchNameByName($query['name'])
         * : $this->getIdTable()->searchNameByCard($query);
         * //
         */
        $cardList = $this->getIdTable()->searchNameByCard($query) ?? [];
        // my_dump($cardList);
        if ($searchFragment = $this->createCardFragment($dataDoc, $cardList)) {
            $retNode->appendChild($searchFragment);
        }
        return $retNode;
    }
    
    /**
     * @param array<array-key, int> $stockList
     * @throws DOMException
     */
    public function createSetElement(DOMDocument $dataDoc, string $setName, array $stockList = []): DOMElement {
        $retNode = $dataDoc->createElement('set');
        $retNode->setAttribute('name', $setName);
        
        $idTable = $this->getIdTable();
        $nameList = $idTable->getNameListBySetName($setName) ?? [];
        if ($fragment = $this->createCardFragment($dataDoc, $nameList, $stockList)) {
            $retNode->appendChild($fragment);
        }
        /*
         * $cardList = $idTable->getCardListBySetName($setName);
         * if ($fragment = $this->createCardListFragment($dataDoc, $cardList, $stockList)) {
         * $retNode->appendChild($fragment);
         * }
         * //
         */
        return $retNode;
    }
    
    /**
     * @throws DOMException
     * @throws Exception
     */
    public function createCategoriesElement(?DOMDocument $dataDoc = null): DOMElement {
        $dataDoc ??= $this->doc ?? new DOMDocument();
        $categoryNode = $dataDoc->createElement('categories');
        $categoryNode->appendChild(OracleInfo::getTypeFragment($dataDoc));
        $categoryNode->appendChild(OracleInfo::getRarityFragment($dataDoc));
        $categoryNode->appendChild(OracleInfo::getColorFragment($dataDoc));
        $categoryNode->appendChild(OracleInfo::getSetFragment($dataDoc));
        $categoryNode->appendChild(OracleInfo::getLegalityFragment($dataDoc));
        return $categoryNode;
    }
    
    /**
     * @param array<array-key, string> $nameList
     * @param array<array-key, int>|null $stockList
     * @throws DOMException
     */
    public function createCardFragment(?DOMDocument $dataDoc = null, array $nameList = [], ?array $stockList = null): ?DOMDocumentFragment {
        $dataDoc ??= $this->doc;
        foreach ($nameList as &$name) {
            $name = $this->_sanitizeName($name);
        }
        unset($name);
        $xml = $this->getXMLTable()->getXMLListByNameList($nameList) ?? [];
        $fragment = $this->parseCardNodes(implode('', $xml), $dataDoc);
        if (is_array($stockList)) {
            foreach ($fragment->childNodes as $cardNode) {
                if ($cardNode instanceof DOMElement) {
                    $name = $cardNode->getAttribute('name');
                    $stock = $stockList[$name] ?? 0;
                    $cardNode->setAttribute('stock', (string) $stock);
                    if ($stock > 0) {
                        $cardNode->setAttribute('owned', '');
                    }
                }
            }
        }
        return $fragment->hasChildNodes() ? $fragment : null;
    }
    
    /**
     * @throws DOMException
     */
    public function createCardElement(?DOMDocument $dataDoc = null, string $name = ''): DOMNode|false|null {
        $dataDoc ??= $this->doc;
        $name = $this->_sanitizeName($name);
        $ret = null;
        $xmlTable = $this->getXMLTable();
        if ($xml = $xmlTable->getXMLListByNameList([
            $name
        ])) {
            $fragment = $this->parseCardNodes(implode('', $xml), $dataDoc);
            if ($fragment->firstChild !== null) {
                $ret = $fragment->removeChild($fragment->firstChild);
            }
        }
        return $ret;
    }
    
    private function parseCardNodes(string $xml, ?DOMDocument $dataDoc): DOMDocumentFragment {
        $fragment = $this->dom()->parse($xml, $dataDoc);
        foreach ($fragment->childNodes as $node) {
            if ($node instanceof DOMElement && $node->tagName === 'card') {
                OracleCardXml::restoreLegacyImageUrls($node);
            }
        }
        return $fragment;
    }
    
    /**
     * @param array<array-key, int> $stockList
     * @throws DOMException
     * @throws Exception
     */
    public function createChecklistElement(DOMDocument $dataDoc, array $stockList): DOMElement {
        $checklistNode = $dataDoc->createElement('checklist');
        $setNameList = OracleInfo::getVintageLegalList();
        foreach ($setNameList as $setName) {
            $checklistNode->appendChild($this->createSetElement($dataDoc, $setName, $stockList));
        }
        return $checklistNode;
    }
    
    /**
     * @param array<array-key, int> $stockList
     * @throws DOMException
     */
    public function createPricelistElement(DOMDocument $dataDoc, array $stockList): DOMElement {
        $retNode = $dataDoc->createElement('pricelist');
        
        // $idTable = $this->getIdTable();
        $setNode = $dataDoc->createElement('set');
        $setNode->setAttribute('name', 'Magiccardmarket');
        $setNode->setAttribute('href', 'https://www.magiccardmarket.eu/');
        
        $nameList = array_map(strval(...), array_keys($stockList));
        if ($fragment = $this->createCardFragment($dataDoc, $nameList, $stockList)) {
            $setNode->appendChild($fragment);
        }
        /*
         * $cardList = [];
         * $tmpList = $idTable->getCardListByNameList($nameList);
         * foreach ($tmpList as $card) {
         * $cardList[$card['name']] = $card;
         * }
         * if ($fragment = $this->createCardListFragment($dataDoc, $cardList, $stockList)) {
         * $setNode->appendChild($fragment);
         * }
         * //
         */
        $retNode->appendChild($setNode);
        return $retNode;
    }
    
    protected function _sanitizeName(string $name): string {
        // $name = str_replace(' & ', ' // ', $name);
        return $name;
    }
    
    private function dom(): DOMHelper {
        return new DOMHelper();
    }
    
    public function __serialize(): array {
        return ['db' => $this->dbName];
    }
    
    /**
     * @param array{db: string} $data
     */
    public function __unserialize(array $data): void {
        $this->initialize($data['db']);
    }
    
    public function serialize(): string {
        return $this->dbName;
    }
    
    public function unserialize(string $data): void {
        $this->initialize($data);
    }
}
