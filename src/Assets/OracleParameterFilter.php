<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Core\IO\Sanitizer\ArraySanitizer;
use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/** @internal */
class OracleParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return [
            'search-query' => new ArraySanitizer(),
            'search-mode' => new StringSanitizer('names')
        ];
    }
    
    public function bindArguments(array $sanitized): OracleArguments {
        return new OracleArguments($sanitized['search-query'], $sanitized['search-mode']);
    }
}

