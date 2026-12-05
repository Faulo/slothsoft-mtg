<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\Core\DBMS\Authority;

/** @internal */
class PrepareXml extends AbstractOracleWork {
    
    protected function work(): void {
        if (! $this->getOption('authority') instanceof Authority) {
            $this->log('Skipping card XML without a database connection.');
            return;
        }
        $names = $this->getOracle()->getIdTable()->getSyncedCardNames($this->getOption('set'), (bool) $this->getOption('custom'));
        $this->log(sprintf('Preparing XML for %d cards!', count($names)));
        foreach (array_chunk($names, 250) as $batch) {
            $this->thenDo(FetchXml::class, ['names' => $batch]);
        }
    }
}

