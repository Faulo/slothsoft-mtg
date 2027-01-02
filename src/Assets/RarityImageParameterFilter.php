<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/** @internal */
class RarityImageParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return [
            'expansion_name' => new StringSanitizer(),
            'expansion_abbr' => new StringSanitizer(),
            'rarity' => new StringSanitizer()
        ];
    }
    
    public function bindArguments(array $sanitized): RarityImageArguments {
        return new RarityImageArguments($sanitized['expansion_name'], $sanitized['expansion_abbr'], $sanitized['rarity']);
    }
}

