<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

/** @internal */
class PrepareCustom extends AbstractOracleWork {
    
    protected function work(): void {
        $this->thenDo(FetchCustom::class);
    }
}

