<?php

declare(strict_types=1);

namespace Core;

/**
 * Input validator supporting rule strings/arrays and localized messages.
 */
final class Validator
{
    /** @var array<string, list<string>> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $validated = [];

    /** @var callable(string, array<string, mixed>): string|null */
    private static $translator = null;

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|list<string>> $rules
     */
    private function __construct(
        private readonly array $data,
        private readonly array $rules,
    ) {
        $this->validate();
    }

    /**
     * @param callable(string, array<string, mixed>): string|null $translator
     */
    public static function setTranslator(?callable $translator): void
    {
        self::$translator = $translator;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|list<string>> $rules
     */
    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        return $this->validated;
    }

    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleSpec) {
            $ruleList = is_array($ruleSpec)
                ? $ruleSpec
                : array_values(array_filter(explode('|', $ruleSpec), static fn (string $r): bool => $r !== ''));

            $exists = array_key_exists($field, $this->data);
            $value = $this->data[$field] ?? null;
            $isNullable = in_array('nullable', $ruleList, true);
            $isRequired = in_array('required', $ruleList, true);
            $isEmpty = $this->isEmptyValue($value);

            if ($isRequired && $isEmpty) {
                $this->addError($field, 'required');
                continue;
            }

            if ($isEmpty && ($isNullable || !$isRequired)) {
                if ($exists) {
                    $this->validated[$field] = $value;
                }
                continue;
            }

            $hasStringRule = in_array('string', $ruleList, true);
            $fieldFailed = false;
            foreach ($ruleList as $rule) {
                if ($rule === 'required' || $rule === 'nullable') {
                    continue;
                }

                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                if (!$this->checkRule($field, $value, $name, $param, $hasStringRule)) {
                    $fieldFailed = true;
                }
            }

            if (!$fieldFailed) {
                $this->validated[$field] = is_string($value) ? trim($value) : $value;
            }
        }
    }

    private function isEmptyValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value) && trim($value) === '') {
            return true;
        }
        if (is_array($value) && $value === []) {
            return true;
        }
        return false;
    }

    private function checkRule(string $field, mixed $value, string $rule, ?string $param, bool $hasStringRule = false): bool
    {
        return match ($rule) {
            'string' => is_string($value) ?: $this->fail($field, 'string'),
            'integer' => (filter_var($value, FILTER_VALIDATE_INT) !== false) ?: $this->fail($field, 'integer'),
            'numeric' => is_numeric($value) ?: $this->fail($field, 'numeric'),
            'decimal' => $this->checkDecimal($field, $value, $param),
            'boolean' => (in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) ?: $this->fail($field, 'boolean'),
            'email' => (is_string($value) && filter_var(trim($value), FILTER_VALIDATE_EMAIL) !== false) ?: $this->fail($field, 'email'),
            'min' => $this->checkMin($field, $value, (float) ($param ?? 0), $hasStringRule),
            'max' => $this->checkMax($field, $value, (float) ($param ?? 0), $hasStringRule),
            'in' => $this->checkIn($field, $value, $param ?? ''),
            'same' => ($value === ($this->data[$param ?? ''] ?? null)) ?: $this->fail($field, 'same', ['other' => $param]),
            'uuid' => (is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', trim($value)) === 1) ?: $this->fail($field, 'uuid'),
            'date' => (is_string($value) && strtotime($value) !== false) ?: $this->fail($field, 'date'),
            'regex' => (is_string($value) && $param !== null && @preg_match($param, $value) === 1) ?: $this->fail($field, 'regex'),
            default => true,
        };
    }

    private function checkDecimal(string $field, mixed $value, ?string $scale): bool
    {
        $str = is_int($value) || is_float($value) ? (string) $value : (is_string($value) ? trim($value) : '');
        $maxScale = $scale !== null && is_numeric($scale) ? (int) $scale : 4;
        $pattern = '/^-?\d+(\.\d{1,' . max(1, $maxScale) . '})?$/';
        if (preg_match($pattern, $str) !== 1) {
            return $this->fail($field, 'decimal', ['scale' => $maxScale]);
        }
        return true;
    }

    private function checkMin(string $field, mixed $value, float $min, bool $forceString = false): bool
    {
        if (is_string($value) && ($forceString || !is_numeric($value))) {
            $len = mb_strlen(trim($value));
            return ($len >= (int) $min) ?: $this->fail($field, 'min_string', ['min' => (int) $min]);
        }
        if (is_numeric($value)) {
            return ((float) $value >= $min) ?: $this->fail($field, 'min_numeric', ['min' => $min]);
        }
        if (is_array($value)) {
            return (count($value) >= (int) $min) ?: $this->fail($field, 'min_array', ['min' => (int) $min]);
        }
        return $this->fail($field, 'min_string', ['min' => (int) $min]);
    }

    private function checkMax(string $field, mixed $value, float $max, bool $forceString = false): bool
    {
        if (is_string($value) && ($forceString || !is_numeric($value))) {
            $len = mb_strlen(trim($value));
            return ($len <= (int) $max) ?: $this->fail($field, 'max_string', ['max' => (int) $max]);
        }
        if (is_numeric($value)) {
            return ((float) $value <= $max) ?: $this->fail($field, 'max_numeric', ['max' => $max]);
        }
        if (is_array($value)) {
            return (count($value) <= (int) $max) ?: $this->fail($field, 'max_array', ['max' => (int) $max]);
        }
        return $this->fail($field, 'max_string', ['max' => (int) $max]);
    }

    private function checkIn(string $field, mixed $value, string $allowedCsv): bool
    {
        $allowed = array_map('trim', explode(',', $allowedCsv));
        if (!in_array((string) $value, $allowed, true)) {
            return $this->fail($field, 'in', ['values' => implode(', ', $allowed)]);
        }
        return true;
    }

    /**
     * @param array<string, mixed> $replace
     */
    private function fail(string $field, string $rule, array $replace = []): bool
    {
        $this->addError($field, $rule, $replace);
        return false;
    }

    /**
     * @param array<string, mixed> $replace
     */
    private function addError(string $field, string $rule, array $replace = []): void
    {
        $key = 'validation.' . $rule;
        $params = array_merge(['field' => $field], $replace);

        if (self::$translator !== null) {
            $translated = (self::$translator)($key, $params);
            if ($translated !== null && $translated !== $key) {
                $this->errors[$field][] = $translated;
                return;
            }
        }

        $this->errors[$field][] = match ($rule) {
            'required' => "The {$field} field is required.",
            'string' => "The {$field} field must be a string.",
            'integer' => "The {$field} field must be an integer.",
            'numeric' => "The {$field} field must be numeric.",
            'decimal' => "The {$field} field must be a valid decimal.",
            'boolean' => "The {$field} field must be a boolean.",
            'email' => "The {$field} field must be a valid email address.",
            'min_string' => 'The ' . $field . ' field must be at least ' . ($replace['min'] ?? 0) . ' characters.',
            'min_numeric' => 'The ' . $field . ' field must be at least ' . ($replace['min'] ?? 0) . '.',
            'min_array' => 'The ' . $field . ' field must contain at least ' . ($replace['min'] ?? 0) . ' items.',
            'max_string' => 'The ' . $field . ' field may not exceed ' . ($replace['max'] ?? 0) . ' characters.',
            'max_numeric' => 'The ' . $field . ' field may not exceed ' . ($replace['max'] ?? 0) . '.',
            'max_array' => 'The ' . $field . ' field may not contain more than ' . ($replace['max'] ?? 0) . ' items.',
            'in' => "The selected {$field} is invalid.",
            'same' => 'The ' . $field . ' field must match ' . ($replace['other'] ?? '') . '.',
            'uuid' => "The {$field} field must be a valid UUID.",
            'date' => "The {$field} field must be a valid date.",
            'regex' => "The {$field} format is invalid.",
            default => "The {$field} field is invalid.",
        };
    }
}
