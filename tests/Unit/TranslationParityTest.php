<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TranslationParityTest extends TestCase
{
    public function testArabicAndFrenchTranslationFilesAndKeysMatch(): void
    {
        $root = dirname(__DIR__, 2);
        $arFiles = array_map('basename', glob($root . '/lang/ar/*.php') ?: []);
        $frFiles = array_map('basename', glob($root . '/lang/fr/*.php') ?: []);

        sort($arFiles);
        sort($frFiles);

        $this->assertNotEmpty($arFiles, 'No translation files found.');
        $this->assertSame($arFiles, $frFiles, 'AR and FR translation file lists must match.');

        foreach ($arFiles as $file) {
            $arData = require $root . '/lang/ar/' . $file;
            $frData = require $root . '/lang/fr/' . $file;

            $this->assertIsArray($arData);
            $this->assertIsArray($frData);

            $arKeys = $this->flattenKeys($arData);
            $frKeys = $this->flattenKeys($frData);

            $this->assertSame($arKeys, $frKeys, "Key mismatch in {$file}");

            foreach ($arData as $k => $v) {
                $this->assertNotSame('', trim((string) $v), "Empty AR translation for {$file}:{$k}");
            }
            foreach ($frData as $k => $v) {
                $this->assertNotSame('', trim((string) $v), "Empty FR translation for {$file}:{$k}");
            }
        }
    }

    /**
     * @param array<string, mixed> $array
     * @return list<string>
     */
    private function flattenKeys(array $array, string $prefix = ''): array
    {
        $keys = [];
        foreach ($array as $k => $v) {
            $full = $prefix === '' ? (string) $k : $prefix . '.' . $k;
            if (is_array($v)) {
                array_push($keys, ...$this->flattenKeys($v, $full));
            } else {
                $keys[] = $full;
            }
        }
        sort($keys);
        return $keys;
    }
}
