<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/** @internal */
final class CustomWorkParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return ['source' => new StringSanitizer()];
    }
    
    public function bindArguments(array $sanitized): CustomWorkArguments {
        return new CustomWorkArguments($sanitized['source']);
    }
}
