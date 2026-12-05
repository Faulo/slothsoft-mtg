<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use DOMException;
use RuntimeException;
use Slothsoft\MTG\Oracle\OracleCardXml;

/** @internal */
class FetchXml extends AbstractOracleWork {
    
    /** @throws DOMException */
    protected function work(): void {
        $oracle = $this->getOracle();
        $xmlTable = $oracle->getXMLTable();
        $count = 0;
        foreach ($oracle->getIdTable()->getPreferredCardsByNames($this->getOption('names')) as $card) {
            $name = $card['name'];
            if ($xmlTable->createCard($name, OracleCardXml::create($card)) === null) {
                throw new RuntimeException('Could not save Oracle XML for ' . $name);
            }
            $count++;
        }
        $this->log(sprintf('Wrote XML for %d cards!', $count));
    }
}

