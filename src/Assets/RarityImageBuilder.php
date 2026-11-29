<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\FileInfoResultBuilder;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\Oracle\OracleImageCache;
use SplFileInfo;

class RarityImageBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args): ExecutableStrategies {
        $name = $args->get('expansion_name', '');
        $set = $args->get('expansion_abbr', '');
        if ($name !== '') {
            $set = array_search($name, (new Oracle('mtg'))->getIdTable()->getSetList(), true);
        }
        $path = $set === false ? null : (new OracleImageCache())->rarity((string) $set, $args->get('rarity', ''));
        if ($path === null) {
            throw new HttpStatusException('Rarity image unavailable.', StatusCode::STATUS_NOT_FOUND);
        }
        return new ExecutableStrategies(new FileInfoResultBuilder(new SplFileInfo($path)));
    }
}

