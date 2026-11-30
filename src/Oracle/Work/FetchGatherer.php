<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\MTG\Oracle\GathererCatalog;

/** @internal */
class FetchGatherer extends AbstractOracleWork {
    
    protected function work(): void {
        $catalog = new GathererCatalog();
        $setCode = $this->getOption('setCode');
        $setName = $this->getOption('setName');
        
        $this->log(sprintf('Fetching "%s"...', $setName));
        
        $cardList = [];
        foreach ($catalog->getCards($setCode) as $card) {
            $cardList[(int) $card['resource_key']] ??= $card;
        }
        uasort($cardList, static fn(array $a, array $b): int => strnatcmp((string) $a['expansion_number'], (string) $b['expansion_number']));
        
        $this->log(sprintf('Prepared to update %d cards from "%s"!', count($cardList), $setName));
        $this->thenDo(UpdateIdTable::class, ['batch' => $this->writeBatch($cardList)]);
    }
}

