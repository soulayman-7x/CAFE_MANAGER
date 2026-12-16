<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FrontendConventionsTest extends TestCase
{
    public function testCompiledTailwindCssAndSelfHostedAssetsExist(): void
    {
        $root = dirname(__DIR__, 2);
        $cssPath = $root . '/public/assets/css/app.css';
        $this->assertFileExists($cssPath);
        $css = (string) file_get_contents($cssPath);
        $this->assertNotSame('', trim($css));
        $this->assertStringContainsString('37 99 235', $css);

        foreach (['api.js', 'app.js', 'i18n.js', 'money.js', 'poll.js', 'kitchen.js'] as $js) {
            $this->assertFileExists($root . '/public/assets/js/' . $js);
        }

        foreach ([
            'cairo-arabic-400-normal.woff2',
            'cairo-arabic-600-normal.woff2',
            'cairo-arabic-700-normal.woff2',
            'cairo-latin-400-normal.woff2',
        ] as $font) {
            $this->assertFileExists($root . '/public/assets/fonts/' . $font);
        }
    }

    public function testViewsUseLogicalClassesAndNoCdnUrls(): void
    {
        $root = dirname(__DIR__, 2);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/app/Views')
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $content = (string) file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('#https?://#i', $content, 'CDN/external URL found in ' . $file->getFilename());
            $this->assertDoesNotMatchRegularExpression('/\b(ml|mr|pl|pr|left|right)-\d+\b/', $content, 'Physical direction utility found in ' . $file->getFilename());
            $this->assertDoesNotMatchRegularExpression('/\btext-(left|right)\b/', $content, 'Physical text alignment found in ' . $file->getFilename());
        }
    }
}
