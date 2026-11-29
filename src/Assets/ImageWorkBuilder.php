<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use InvalidArgumentException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use Slothsoft\MTG\Oracle\OracleImageCache;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareImages;

final class ImageWorkBuilder implements ExecutableBuilderStrategyInterface {
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args): ExecutableStrategies {
        $set = $args->get('set');
        if ($set !== null && (! is_string($set) || ! OracleImageCache::isSetCode($set))) {
            throw new InvalidArgumentException('Expected a Gatherer set code.');
        }
        $writer = (new OracleWorkManager(4, 'mtg'))
            ->thenDo(PrepareImages::class, ['set' => $set === null ? null : strtolower($set)])
            ->thenWait()
            ->thenDo(End::class);
        return new ExecutableStrategies(new ChunkWriterResultBuilder($writer, 'work.txt', isBufferable: false));
    }
}
