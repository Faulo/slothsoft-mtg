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
use Slothsoft\MTG\OracleInfo;
use SplFileInfo;

class CardImageBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args): ExecutableStrategies {
        $name = $args->get('name', '');
        $set = $args->get('set', '');
        if ($name !== '') {
            $table = (new Oracle('mtg'))->getIdTable();
            $card = $set === '' ? $table->getCardByName($name) : $table->getCardByNameInSet($name, strtolower($set));
            $path = $card === null ? null : (new OracleImageCache())->card($card);
        } else {
            $legacySet = $args->get('expansion_abbr', '');
            $index = $args->get('expansion_index', '');
            $path = OracleImageCache::isSetCode($legacySet) && preg_match('/^\d+$/D', $index)
                ? OracleInfo::getImagePath(['expansion_abbr' => $legacySet, 'expansion_index' => $index]) : null;
        }
        if ($path === null || ! is_file($path)) {
            throw new HttpStatusException('Card image unavailable.', StatusCode::STATUS_NOT_FOUND);
        }
        return new ExecutableStrategies(new FileInfoResultBuilder(new SplFileInfo($path)));
    }
}

