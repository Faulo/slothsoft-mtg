<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use Slothsoft\Core\Configuration\ConfigurationRequiredException;
use Slothsoft\Core\DBMS\Authority;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Cron\Work\AbstractWorkThread;
use Slothsoft\Cron\Work\WorkManager;

/** @internal */
class OracleWorkManager extends WorkManager {

    private readonly ?Authority $authority;

    public function __construct(int $workerCount, private readonly string $database) {
        parent::__construct($workerCount);
        try {
            $authority = Client::getDefaultAuthority();
        } catch (ConfigurationRequiredException) {
            $authority = null;
        }
        $this->authority = $authority;
    }

    /**
     * @param class-string<AbstractWorkThread> $className
     * @param array<string, mixed> $options
     */
    public function thenDo(string $className, array $options = []): self {
        parent::thenDo($className, ['database' => $this->database, 'authority' => $this->authority] + $options);
        return $this;
    }
}
