<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\MTG\Oracle\GathererCatalog;

/** @internal */
class PrepareGatherer extends AbstractOracleWork {
    
    protected function work(): void {
        $set = $this->getOption('set');
        $setList = $set === null ? iterator_to_array((new GathererCatalog())->getSets()) : [$set => $set];
        $this->log(sprintf('Preparing %d set downloads!', count($setList)));
        foreach ($setList as $setCode => $setName) {
            $this->thenDo(FetchGatherer::class, ['setCode' => (string) $setCode, 'setName' => $setName]);
        }
    }
}
