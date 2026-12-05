<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\MTG\Oracle\OracleImageCache;

/** @internal */
final class FetchCardImage extends AbstractOracleWork {
    
    protected function work(): void {
        $id = $this->getOption('oracle_id');
        $card = $this->getOracle()->getIdTable()->getCardByOracleId($id);
        if ($card === null || (new OracleImageCache())->card($card) === null) {
            $this->log('Card image unavailable for ' . $id, true);
        }
    }
}
