<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/** @internal */
final readonly class RarityImageArguments implements AssetArgumentsInterface {
    
    public function __construct(public string $expansionName, public string $expansionAbbr, public string $rarity) {
    }
}
