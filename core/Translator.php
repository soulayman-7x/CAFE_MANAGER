<?php

declare(strict_types=1);

namespace Core;

/**
 * Bilingual AR (RTL) / FR (LTR) translation loader and formatter.
 */
final class Translator
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $catalog = [];

    private string $locale;

    /**
     * @param list<string> $supportedLocales
     */
    public function __construct(
        private readonly string $langPath,
        private readonly string $defaultLocale = 'ar',
        private readonly array $supportedLocales = ['ar', 'fr'],
    ) {
        $this->locale = in_array($defaultLocale, $supportedLocales, true) ? $defaultLocale : 'ar';
    }

    public function setLocale(string $locale): void
    {
        if (in_array($locale, $this->supportedLocales, true)) {
            $this->locale = $locale;
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function direction(?string $locale = null): string
    {
        $loc = $locale ?? $this->locale;
        return $loc === 'ar' ? 'rtl' : 'ltr';
    }

    /**
     * @return list<string>
     */
    public function supportedLocales(): array
    {
        return $this->supportedLocales;
    }

    /**
     * @param array<string, mixed> $replace
     */
    public function get(string $key, array $replace = [], ?string $locale = null): string
    {
        $loc = ($locale !== null && in_array($locale, $this->supportedLocales, true))
            ? $locale
            : $this->locale;

        $value = $this->lookup($key, $loc);
        if ($value === null && $loc !== $this->defaultLocale) {
            $value = $this->lookup($key, $this->defaultLocale);
        }

        if ($value === null) {
            return $key;
        }

        foreach ($replace as $k => $v) {
            $value = str_replace(':' . $k, (string) $v, $value);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function loadGroup(string $locale, string $group): array
    {
        if (isset($this->catalog[$locale][$group])) {
            return $this->catalog[$locale][$group];
        }

        $file = rtrim($this->langPath, '/\\') . DIRECTORY_SEPARATOR . $locale . DIRECTORY_SEPARATOR . $group . '.php';
        if (!is_file($file)) {
            $this->catalog[$locale][$group] = [];
            return [];
        }

        $loaded = require $file;
        $this->catalog[$locale][$group] = is_array($loaded) ? $loaded : [];

        return $this->catalog[$locale][$group];
    }

    private function lookup(string $key, string $locale): ?string
    {
        $parts = explode('.', $key);
        if (count($parts) < 2) {
            return null;
        }

        $group = array_shift($parts);
        $data = $this->loadGroup($locale, $group);

        $current = $data;
        foreach ($parts as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return is_scalar($current) ? (string) $current : null;
    }
}
