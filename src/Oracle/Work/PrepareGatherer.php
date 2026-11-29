<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use RuntimeException;

class PrepareGatherer extends AbstractOracleWork {
    
    protected function work(): void {
        $setList = $this->getOracle()->getOracleSetList()
            ?? throw new RuntimeException('Could not load the Oracle set list.');
        $this->log(sprintf('Preparing %d set downloads!', count($setList)));
        foreach ($setList as $setName) {
            $this->thenDo(FetchGatherer::class, ['setName' => $setName]);
        }
    }
}
