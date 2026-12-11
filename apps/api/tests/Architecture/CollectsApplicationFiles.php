<?php

declare(strict_types=1);

namespace Tests\Architecture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

trait CollectsApplicationFiles
{
    private function getApplicationPath(string $relativePath): string
    {
        return dirname(__DIR__, 2).'/'.$relativePath;
    }

    private function getDirectoriesRecursively(string $rootDirectory): array
    {
        $directories = [$rootDirectory];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootDirectory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isDir()) {
                $directories[] = $fileInfo->getPathname();
            }
        }

        return $directories;
    }

    private function getPhpFiles(string $rootDirectory): array
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootDirectory, FilesystemIterator::SKIP_DOTS),
        );

        return array_values(array_filter(
            iterator_to_array($iterator, false),
            static fn (SplFileInfo $fileInfo): bool => $fileInfo->isFile()
                && $fileInfo->getExtension() === 'php'
                && ! str_contains($fileInfo->getPathname(), '/bootstrap/cache/'),
        ));
    }
}
