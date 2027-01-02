<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use Slothsoft\Farah\Module\Module;
use Slothsoft\MTG\Oracle\Work\OracleWorkManager;
use Slothsoft\MTG\Oracle\Work\PrepareCustom;
use Slothsoft\MTG\Oracle\Work\PrepareXml;
use Slothsoft\MTG\Oracle\Work\Start;

/** @internal */
final class CustomWorkBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        assert($typedArgs instanceof CustomWorkArguments);
        $source = $typedArgs->source;
        if ($source === '') {
            throw new HttpStatusException('Expected a custom set source.', StatusCode::STATUS_BAD_REQUEST);
        }
        $url = FarahUrl::createFromReference($source, Module::getBaseUrl());
        $writer = (new OracleWorkManager(4, 'mtg'))
            ->thenDo(Start::class)
            ->thenWait()
            ->thenDo(PrepareCustom::class, ['source' => (string) $url])
            ->thenWait()
            ->thenDo(PrepareXml::class, ['custom' => true]);
        return new ExecutableStrategies(new ChunkWriterResultBuilder($writer, 'work.txt', isBufferable: false));
    }
}
