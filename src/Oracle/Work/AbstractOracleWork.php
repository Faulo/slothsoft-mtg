<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\Core\DBMS\Authority;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Cron\Work\AbstractWorkThread;
use Slothsoft\MTG\Oracle;

/** @internal */
abstract class AbstractOracleWork extends AbstractWorkThread {

    protected function getOracle(): Oracle {
        $authority = $this->getOption('authority');
        if ($authority instanceof Authority) {
            Client::setDefaultAuthority($authority);
        }
        return new Oracle($this->getOption('database'));
    }

    /**
     * @param class-string<AbstractWorkThread> $className
     * @param array<string, mixed> $options
     */
    protected function thenDo(string $className, array $options = []): void {
        parent::thenDo($className, [
            'database' => $this->getOption('database'),
            'authority' => $this->getOption('authority')
        ] + $options);
    }
}
