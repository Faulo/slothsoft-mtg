<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Exception;
use Slothsoft\MTG\Oracle\GathererDownloader;

class FetchGatherer extends AbstractOracleWork {
    
    /** @throws Exception */
    protected function work(): void {
        $downloader = new GathererDownloader();
        $setName = $this->getOption('setName');
        
        $this->log(sprintf('Fetching "%s"...', $setName));
        
        $cardList = [];
        foreach ($downloader->getCardIdsBySetName($setName) as $cardId) {
            try {
                $card = $downloader->getCardById($cardId);
                
                $type = $card->getTypeName();
                if (in_array($type, [
                    'Token',
                    'Emblem',
                    'Plane',
                    'Scheme',
                    'Vanguard',
                    'Phenomenon'
                ])) {
                    continue;
                }
                if ($type === 'Other') {
                    $this->log(sprintf('Will not import non-card #%s: %s (%s)', $cardId, $card->getName(), $card->getType()), true);
                    continue;
                }
                
                $number = $card->getSetName() . '-' . $card->getSetNumber();
                
                if (isset($cardList[$number])) {
                    continue;
                }
                
                $cardList[$number] = $card->getData();
            } catch (Exception $e) {
                $this->log($e->getMessage(), true);
            }
        }
        ksort($cardList, SORT_NATURAL);
        
        $this->log(sprintf('Prepared to update %d cards from "%s"!', count($cardList), $setName));
        $this->thenDo(UpdateIdTable::class, ['batch' => $this->writeBatch($cardList)]);
    }
}

