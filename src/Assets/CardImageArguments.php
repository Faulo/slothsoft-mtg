<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/** @internal */
final readonly class CardImageArguments implements AssetArgumentsInterface {
    
    public function __construct(public string $oracleId, public string $name, public string $expansionAbbr) {
    }
}
