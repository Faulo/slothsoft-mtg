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
use Slothsoft\MTG\Oracle\GathererCatalog;
use Slothsoft\MTG\Oracle\OracleImageCache;
use Slothsoft\MTG\OracleInfo;
use SplFileInfo;

/** @internal */
class RarityImageBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        assert($typedArgs instanceof RarityImageArguments);
        $name = $typedArgs->expansionName;
        $set = $typedArgs->expansionAbbr;
        $table = null;
        if ($name !== '') {
            $table = (new Oracle('mtg'))->getIdTable();
            $set = array_search($name, $table->getSetList(), true);
        }
        $rarity = $typedArgs->rarity;
        $path = null;
        if ($set !== false && $set !== '' && $rarity !== '') {
            $set = (string) $set;
            $cache = new OracleImageCache();
            $path = $cache->rarity($set, $rarity);
            if ($path === null) {
                $source = GathererCatalog::rarityImageSource($set, $rarity);
                $path = OracleInfo::getRarityCachePath($set, $source['key']);
                if (! is_file($path)) {
                    $table ??= (new Oracle('mtg'))->getIdTable();
                    $path = $table->hasGathererImages(strtolower($set))
                        ? $cache->rarity($set, $rarity, $source)
                        : null;
                }
            }
        }
        if ($path === null) {
            throw new HttpStatusException('Rarity image unavailable.', StatusCode::STATUS_NOT_FOUND);
        }
        return new ExecutableStrategies(new FileInfoResultBuilder(new SplFileInfo($path)));
    }
}

