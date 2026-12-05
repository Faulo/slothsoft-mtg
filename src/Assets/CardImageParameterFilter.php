<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/** @internal */
class CardImageParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return [
            'oracle_id' => new StringSanitizer(),
            'name' => new StringSanitizer(),
            'expansion_abbr' => new StringSanitizer()
        ];
    }
}

