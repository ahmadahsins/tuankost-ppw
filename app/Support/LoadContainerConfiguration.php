<?php

namespace App\Support;

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

class LoadContainerConfiguration extends LoadConfiguration
{
    protected function getBaseConfiguration()
    {
        $bootstrapFile = (new ReflectionClass(LoadConfiguration::class))->getFileName();
        $frameworkConfig = dirname($bootstrapFile, 5).'/config';
        $configuration = [];

        foreach (glob($frameworkConfig.'/*.php') as $path) {
            $configuration[basename($path, '.php')] = require $path;
        }

        return $configuration;
    }

    protected function getConfigurationFiles($app)
    {
        $path = $app->configPath();
        $files = [];
        $directory = new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS);

        foreach (new RecursiveIteratorIterator($directory) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $relative = substr($file->getPathname(), strlen($path) + 1, -4);
                $files[str_replace(DIRECTORY_SEPARATOR, '.', $relative)] = $file->getPathname();
            }
        }

        ksort($files, SORT_NATURAL);

        return $files;
    }
}
