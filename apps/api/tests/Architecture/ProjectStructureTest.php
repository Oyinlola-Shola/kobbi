<?php

declare(strict_types=1);

namespace Tests\Architecture;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ProjectStructureTest extends TestCase
{
    private const array REQUIRED_CENTRALIZED_LAYERS = [
        'Apis', 'Configs', 'Constants', 'Controllers', 'Controllers/Api', 'Controllers/Web', 'Databases', 'Dtos',
        'Enums', 'Errors', 'Events', 'Exceptions', 'Interfaces', 'Jobs', 'Listeners', 'Mappers', 'Middlewares',
        'Models', 'Notifications', 'Policies', 'Providers', 'Repositories', 'Resources', 'Rules', 'Services',
        'Types', 'Utils', 'Validators',
    ];

    private const array SOURCE_DIRECTORIES_WITHOUT_COMMENTS = ['app', 'bootstrap', 'config', 'database', 'routes', 'tests'];

    public function test_every_centralized_layer_exists(): void
    {
        foreach (self::REQUIRED_CENTRALIZED_LAYERS as $layerDirectory) {
            $this->assertDirectoryExists($this->getApplicationPath('app/'.$layerDirectory));
        }
    }

    public function test_every_application_directory_contains_an_index_marker(): void
    {
        $directoriesWithoutMarker = [];

        foreach ($this->getDirectoriesRecursively($this->getApplicationPath('app')) as $directoryPath) {
            if (! is_file($directoryPath.'/index.php')) {
                $directoriesWithoutMarker[] = $directoryPath;
            }
        }

        $this->assertSame([], $directoriesWithoutMarker);
    }

    public function test_every_service_has_command_and_query_directories_with_markers(): void
    {
        $serviceDirectories = glob($this->getApplicationPath('app/Services/*'), GLOB_ONLYDIR) ?: [];

        $this->assertNotEmpty($serviceDirectories);

        foreach ($serviceDirectories as $serviceDirectory) {
            $this->assertFileExists($serviceDirectory.'/index.php');
            $this->assertFileExists($serviceDirectory.'/commands/index.php');
            $this->assertFileExists($serviceDirectory.'/queries/index.php');
        }
    }

    public function test_index_markers_declare_no_symbols_and_include_no_files(): void
    {
        foreach ($this->getPhpFiles($this->getApplicationPath('app')) as $phpFile) {
            if ($phpFile->getFilename() !== 'index.php') {
                continue;
            }

            $markerTokenIds = array_map(
                static fn (\PhpToken $token): int => $token->id,
                \PhpToken::tokenize((string) file_get_contents($phpFile->getPathname())),
            );

            foreach ([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION, T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE] as $forbiddenTokenId) {
                $this->assertNotContains($forbiddenTokenId, $markerTokenIds, $phpFile->getPathname());
            }
        }
    }

    public function test_command_and_query_files_follow_the_naming_convention(): void
    {
        $expectedSuffixes = ['commands' => ['.command.php', 'Command'], 'queries' => ['.query.php', 'Query']];

        foreach ($this->getPhpFiles($this->getApplicationPath('app/Services')) as $phpFile) {
            $parentDirectoryName = basename($phpFile->getPath());

            if ($phpFile->getFilename() === 'index.php' || ! isset($expectedSuffixes[$parentDirectoryName])) {
                continue;
            }

            [$fileSuffix, $classSuffix] = $expectedSuffixes[$parentDirectoryName];
            $this->assertStringEndsWith($fileSuffix, $phpFile->getFilename());

            $expectedClassName = ucfirst(substr($phpFile->getFilename(), 0, -strlen($fileSuffix))).$classSuffix;
            $this->assertMatchesRegularExpression(
                '/\bclass\s+'.$expectedClassName.'\b/',
                (string) file_get_contents($phpFile->getPathname()),
            );
        }
    }

    public function test_business_domains_use_services_and_user_terminology(): void
    {
        $this->assertDirectoryDoesNotExist($this->getApplicationPath('app/Modules'));

        foreach (['app', 'database', 'routes'] as $sourceDirectory) {
            foreach ($this->getPhpFiles($this->getApplicationPath($sourceDirectory)) as $phpFile) {
                $this->assertDoesNotMatchRegularExpression(
                    '/student/i',
                    (string) file_get_contents($phpFile->getPathname()),
                    $phpFile->getPathname(),
                );
            }
        }
    }

    public function test_controllers_do_not_access_the_database_directly(): void
    {
        foreach ($this->getPhpFiles($this->getApplicationPath('app/Controllers')) as $phpFile) {
            $controllerSource = (string) file_get_contents($phpFile->getPathname());

            $this->assertDoesNotMatchRegularExpression(
                '/Facades\\\\DB\b|::query\(|->where\(|App\\\\Repositories\\\\/',
                $controllerSource,
                $phpFile->getPathname(),
            );
        }
    }

    public function test_source_files_contain_no_comments(): void
    {
        $filesWithComments = [];

        foreach (self::SOURCE_DIRECTORIES_WITHOUT_COMMENTS as $sourceDirectory) {
            foreach ($this->getPhpFiles($this->getApplicationPath($sourceDirectory)) as $phpFile) {
                foreach (\PhpToken::tokenize((string) file_get_contents($phpFile->getPathname())) as $token) {
                    if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                        $filesWithComments[] = $phpFile->getPathname().':'.$token->line;

                        break;
                    }
                }
            }
        }

        $this->assertSame([], $filesWithComments);
    }

    public function test_laravel_entry_points_remain_intact(): void
    {
        foreach (['public/index.php', 'artisan', 'bootstrap/app.php', 'bootstrap/providers.php'] as $entryPoint) {
            $this->assertFileExists($this->getApplicationPath($entryPoint));
        }

        $this->assertStringContainsString(
            'handleRequest(Request::capture())',
            (string) file_get_contents($this->getApplicationPath('public/index.php')),
        );
    }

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
            static fn (SplFileInfo $fileInfo): bool => $fileInfo->isFile() && $fileInfo->getExtension() === 'php',
        ));
    }
}
