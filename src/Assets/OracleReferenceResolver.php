<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\ReferenceResolverStrategyInterface;

/** @internal */
final readonly class OracleReferenceResolver implements ReferenceResolverStrategyInterface {
    public function resolveReference(AssetInterface $context, FarahUrlArguments $args, ?FarahUrlStreamIdentifier $type): ?FarahUrl {
        $query = $args->get('search-query');
        if (is_array($query) && $query !== []) {
            return null;
        }
        return $context->createUrl(null, $type)->withPath('/static/oracle');
    }
}
