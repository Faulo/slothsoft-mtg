<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface;

/** @internal */
final class WorkParameterFilter implements ParameterFilterStrategyInterface {
    public function isAllowedName(string $name): bool {
        return $name === 'set';
    }
    
    public function getValueSanitizers(): iterable {
        return [];
    }
    
    public function bindArguments(array $sanitized): WorkArguments {
        $set = $sanitized['set'] ?? null;
        if ($set !== null && (! is_string($set) || $set === '')) {
            throw new \InvalidArgumentException('Expected a set code.');
        }
        return new WorkArguments($set);
    }
}
