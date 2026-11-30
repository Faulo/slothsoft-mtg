<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\OracleImageCache;

/** @internal */
class FetchImages extends AbstractOracleWork {
    
    protected function work(): void {
        $set = $this->getOption('set');
        $this->log('Warming images for ' . $set . '.');
        $cache = new OracleImageCache();
        $table = $this->getOracle()->getIdTable();
        $hasGathererImages = $table->hasGathererImages($set);
        $cards = [];
        $rarities = [];
        $available = 0;
        $lastProgress = time();
        foreach ($table->getCardsForImageWarmup($set) as $card) {
            $name = mb_strtolower($card['name'], 'UTF-8');
            if (! isset($cards[$name])) {
                $available += (int) ($cache->card($card) !== null);
                $cards[$name] = true;
            }
            $rarity = $card['rarity'];
            if ($hasGathererImages && ! isset($rarities[$rarity])) {
                $available += (int) ($cache->rarity($set, $rarity, GathererCatalog::rarityImageSource($set, $rarity)) !== null);
                $rarities[$rarity] = true;
            }
            $now = time();
            if ($now - $lastProgress >= 5) {
                $this->log(sprintf('%s: %d/%d images available so far.', $set, $available, count($cards) + count($rarities)));
                $lastProgress = $now;
            }
        }
        $total = count($cards) + count($rarities);
        $this->log(sprintf('%s: %d/%d images available.', $set, $available, $total), $available < $total);
    }
}

