<?php
declare(strict_types = 1);

use Slothsoft\Core\ServerEnvironment;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Gallery links from the local Oracle database point to images imported under DDEV's document root.
ServerEnvironment::setDataDirectory(dirname(__DIR__) . '/test-files/.data');
