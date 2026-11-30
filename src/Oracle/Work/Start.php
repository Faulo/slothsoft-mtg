<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\Core\DBMS\Authority;

/** @internal */
class Start extends AbstractOracleWork {
    
    protected function work(): void {
        $this->log('Initializing...');
        if ($this->getOption('authority') instanceof Authority) {
            $oracle = $this->getOracle();
            $oracle->getIdTable()->prepareGathererImport();
            $oracle->getXMLTable();
        }
    }
}

