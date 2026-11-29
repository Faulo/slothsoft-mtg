<?php
declare(strict_types = 1);

use Psr\Http\Message\ResponseInterface;
use Slothsoft\Farah\Http\MessageFactory;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\Farah\ResponseStrategy\ResponseStrategyInterface;
use Slothsoft\Farah\ResponseStrategy\SendHeaderAndBodyStrategy;

require dirname(__DIR__) . '/vendor/autoload.php';

$request = MessageFactory::createServerRequest();
$requestStrategy = new LookupAssetStrategy();
$responseStrategy = new class implements ResponseStrategyInterface {
    public function process(ResponseInterface $response): void {
        if ($response->getHeaderLine('X-Accel-Buffering') === 'no') {
            $response = $response->withHeader('X-Content-Type-Options', 'nosniff');
        }
        (new SendHeaderAndBodyStrategy())->process($response);
    }
};

$kernel = Kernel::getInstance();
$kernel->handle($requestStrategy, $responseStrategy, $request);
