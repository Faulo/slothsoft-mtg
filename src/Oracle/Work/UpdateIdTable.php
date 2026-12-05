<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

/** @internal */
class UpdateIdTable extends AbstractOracleWork {
    
    protected function work(): void {
        $batch = $this->getOption('batch');
        $idTable = null;
        $lastCard = '';
        $successCount = 0;
        $totalCount = 0;
        
        try {
            foreach ($this->readBatch($batch) as $index => $data) {
                $totalCount++;
                $data['expansion_index'] = $index;
                $idTable ??= $this->getOracle()->getIdTable();
                $updated = $idTable->createRow($data);
                if ($updated === null) {
                    $this->log(sprintf('ERROR in %s, row %d: %s!', $data['expansion_name'], $index + 1, $data['name']), true);
                    continue;
                }
                $lastCard = sprintf(' Last card: %s', $data['name']);
                $successCount++;
            }
        } finally {
            $this->deleteBatch($batch);
        }
        
        $this->log(sprintf('Updated %3d/%3d cards!%s', $successCount, $totalCount, $lastCard), $successCount > 0);
    }
}
