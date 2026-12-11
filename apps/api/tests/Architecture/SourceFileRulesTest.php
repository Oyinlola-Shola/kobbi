<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class SourceFileRulesTest extends TestCase
{
    use CollectsApplicationFiles;

    private const array HANDWRITTEN_SOURCE_DIRECTORIES = ['app', 'bootstrap', 'config', 'database', 'routes', 'tests'];

    private const int MAXIMUM_LINES_PER_FILE = 250;

    public function test_source_files_contain_no_comments(): void
    {
        $filesWithComments = [];

        foreach ($this->getHandwrittenPhpFiles() as $phpFile) {
            foreach (\PhpToken::tokenize((string) file_get_contents($phpFile->getPathname())) as $token) {
                if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                    $filesWithComments[] = $phpFile->getPathname().':'.$token->line;

                    break;
                }
            }
        }

        $this->assertSame([], $filesWithComments);
    }

    public function test_no_source_file_exceeds_the_maximum_line_count(): void
    {
        $filesOverTheLimit = [];

        foreach ([...$this->getHandwrittenPhpFiles(), ...$this->getMarkdownFiles()] as $sourceFile) {
            $lineCount = count(file($sourceFile->getPathname()));

            if ($lineCount > self::MAXIMUM_LINES_PER_FILE) {
                $filesOverTheLimit[] = $sourceFile->getPathname().' has '.$lineCount.' lines';
            }
        }

        $this->assertSame([], $filesOverTheLimit);
    }

    private function getHandwrittenPhpFiles(): array
    {
        return array_merge(...array_map(
            fn (string $sourceDirectory): array => $this->getPhpFiles($this->getApplicationPath($sourceDirectory)),
            self::HANDWRITTEN_SOURCE_DIRECTORIES,
        ));
    }

    private function getMarkdownFiles(): array
    {
        $markdownPaths = [
            ...(glob($this->getApplicationPath('*.md')) ?: []),
            ...(glob($this->getApplicationPath('app/Services/*/README.md')) ?: []),
            ...(glob($this->getApplicationPath('tests/*.md')) ?: []),
        ];

        return array_map(static fn (string $markdownPath): \SplFileInfo => new \SplFileInfo($markdownPath), $markdownPaths);
    }
}
