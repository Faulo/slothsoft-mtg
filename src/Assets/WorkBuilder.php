<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareGatherer;
use Slothsoft\MTG\Oracle\Work\PreparePrices;
use Slothsoft\MTG\Oracle\Work\PrepareXml;
use Slothsoft\MTG\Oracle\Work\Start;

/** @internal */
class WorkBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        assert($typedArgs instanceof WorkArguments);
        $set = $typedArgs->set;
        $options = ['set' => $set === null
            ? null
            : strtoupper($set)];
        $writer = (new OracleWorkManager(8, 'mtg'))
            ->thenDo(Start::class)
            ->thenWait()
            ->thenDo(PrepareGatherer::class, $options)
            ->thenWait()
            ->thenDo(PreparePrices::class)
            ->thenWait()
            ->thenDo(PrepareXml::class, $options)
            ->thenWait()
            ->thenDo(End::class);
        $resultBuilder = new ChunkWriterResultBuilder($writer, 'work.txt', isBufferable: false);
        return new ExecutableStrategies($resultBuilder);
    }
}

