<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\OracleImageCache;

/** @internal */
final class FetchImages extends AbstractOracleWork {
    
    protected function work(): void {
        $set = $this->getOption('set');
        $table = $this->getOracle()->getIdTable();
        $ids = $table->getOracleIdsForSet($set);
        $this->log(sprintf('%s: Queuing %d card images.', $set, count($ids)));
        foreach ($ids as $id) {
            $this->thenDo(FetchCardImage::class, ['oracle_id' => $id]);
        }
        if ($table->hasGathererImages($set)) {
            $cache = new OracleImageCache();
            foreach ($table->getRaritiesForSet($set) as $rarity) {
                if ($cache->rarity($set, $rarity, GathererCatalog::rarityImageSource($set, $rarity)) === null) {
                    $this->log(sprintf('%s: Set symbol unavailable for %s.', $set, $rarity), true);
                }
            }
        }
    }
}
