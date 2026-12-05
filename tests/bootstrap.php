<?php
declare(strict_types = 1);

use Slothsoft\Farah\Module\Module;

Module::registerWithXmlManifestAndDefaultAssets('slothsoft@mtg-test-files', dirname(__DIR__) . '/test-files');
