<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/** @internal */
final readonly class OracleArguments implements AssetArgumentsInterface {
    
    /** @param array<string, string|array<array-key, string>> $query */
    public function __construct(public array $query, public string $mode) {
    }
}
