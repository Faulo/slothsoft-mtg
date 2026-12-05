<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use RuntimeException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/** @internal */
class PrepareCustom extends AbstractOracleWork {
    
    protected function work(): void {
        $source = FarahUrl::createFromReference($this->getOption('source'));
        $assets = [];
        foreach (Module::resolveToAsset($source)->getAssetChildren() as $asset) {
            $assets[$asset->getFileInfo()->getFilename()] = $asset;
        }
        $sets = [];
        foreach ($assets as $name => $html) {
            if (! str_ends_with($name, '.html')) {
                continue;
            }
            $key = substr($name, 0, -5);
            $files = $assets[$key . '-files'] ?? null;
            if ($files === null || ! $files->getFileInfo()->isDir()) {
                throw new RuntimeException('Missing asset directory: ' . $source . '/' . rawurlencode($key . '-files'));
            }
            $sets[] = ['html' => (string) $html->createUrl(), 'files' => (string) $files->createUrl(), 'key' => $key];
        }
        foreach (array_keys($assets) as $name) {
            if (str_ends_with($name, '-files') && ! isset($assets[substr($name, 0, -6) . '.html'])) {
                throw new RuntimeException('Missing set export: ' . $source . '/' . rawurlencode(substr($name, 0, -6) . '.html'));
            }
        }
        $this->log(sprintf('Preparing %d custom sets from %s.', count($sets), $source));
        foreach ($sets as $set) {
            $this->thenDo(FetchCustom::class, $set);
        }
    }
}

