<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use InvalidArgumentException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use Slothsoft\MTG\Oracle\Work\End;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareCustom;
use Slothsoft\MTG\Oracle\Work\PrepareGatherer;
use Slothsoft\MTG\Oracle\Work\PrepareImages;
use Slothsoft\MTG\Oracle\Work\PreparePrices;
use Slothsoft\MTG\Oracle\Work\PrepareXml;
use Slothsoft\MTG\Oracle\Work\Start;

class WorkBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args): ExecutableStrategies {
        $set = $args->get('set');
        if ($set !== null && (! is_string($set) || ! preg_match('/^[a-z0-9_-]+$/iD', $set))) {
            throw new InvalidArgumentException('Expected a Gatherer set code.');
        }
        $options = ['set' => $set === null ? null : strtoupper($set)];
        $writer = (new OracleWorkManager(8, 'mtg'))
            ->thenDo(Start::class)
            ->thenWait()
            ->thenDo(PrepareCustom::class)
            ->thenDo(PrepareGatherer::class, $options)
            ->thenWait()
            ->thenDo(PreparePrices::class)
            ->thenWait()
            ->thenDo(PrepareXml::class, $options)
            ->thenDo(PrepareImages::class)
            ->thenWait()
            ->thenDo(End::class);
        $resultBuilder = new ChunkWriterResultBuilder($writer, 'work.txt', isBufferable: false);
        return new ExecutableStrategies($resultBuilder);
    }
}

