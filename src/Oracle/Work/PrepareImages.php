<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

class PrepareImages extends AbstractOracleWork {
    
    protected function work(): void {
        $set = $this->getOption('set');
        $sets = $set === null ? $this->getOracle()->getIdTable()->getGathererImageSets() : [$set];
        $this->log(sprintf('Preparing images for %d sets.', count($sets)));
        foreach ($sets as $code) {
            $this->thenDo(FetchImages::class, ['set' => $code]);
        }
    }
}

