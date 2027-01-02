<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\FileInfoResultBuilder;
use Slothsoft\MTG\Oracle;
use Slothsoft\MTG\Oracle\OracleImageCache;
use SplFileInfo;

/** @internal */
class CardImageBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        assert($typedArgs instanceof CardImageArguments);
        $id = $typedArgs->oracleId;
        $name = $typedArgs->name;
        $set = $typedArgs->expansionAbbr;
        $card = null;
        if ($id !== '' || $name !== '') {
            $table = (new Oracle('mtg'))->getIdTable();
            if ($id !== '') {
                $card = $table->getCardByOracleId($id);
            } else {
                $card = $set === ''
                    ? $table->getCardByName($name)
                    : $table->getCardByNameInSet($name, strtolower($set));
            }
        }
        $path = $card === null
            ? null
            : (new OracleImageCache())->card($card);
        if ($path === null || ! is_file($path)) {
            throw new HttpStatusException('Card image unavailable.', StatusCode::STATUS_NOT_FOUND);
        }
        return new ExecutableStrategies(new FileInfoResultBuilder(new SplFileInfo($path)));
    }
}

