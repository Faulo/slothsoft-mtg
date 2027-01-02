<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use DOMDocument;
use RuntimeException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\DOMWriterResultBuilder;
use Slothsoft\MTG\Oracle;

/** @internal */
class OracleBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        assert($typedArgs instanceof OracleArguments);
        $source = $context->createUrl()->withPath('/static/oracle');
        $url = $context->createUrl($args);
        $writer = new DOMWriterFromDocumentDelegate(static function () use ($source, $url, $typedArgs): DOMDocument {
            $document = DOMHelper::loadDocument((string) $source);
            $document->documentURI = (string) $url;
            $root = $document->documentElement ?? throw new RuntimeException('The Oracle document has no root element.');
            $oracle = new Oracle('mtg', $document);
            $root->appendChild($oracle->createSearchElement($document, $typedArgs->query, allPrintings: $typedArgs->mode === 'printings'));
            return $document;
        });
        return new ExecutableStrategies(new DOMWriterResultBuilder($writer, 'oracle.xml'));
    }
}

