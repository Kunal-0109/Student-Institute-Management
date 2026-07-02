<?php
/**
 * Validator
 * ------------------------------------------------------------
 * Centralized input sanitization + validation. Controllers pull
 * data through here instead of touching $_POST/$_GET directly,
 * which keeps untrusted input handling consistent and auditable.
 *
 * NOTE: This complements, but never replaces, prepared statements.
 * Sanitization here is about correctness/XSS, not SQL injection -
 * SQL injection is prevented exclusively via PDO bound parameters.
 */

declare(strict_types=1);

final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    /** Trim + strip tags for plain text fields. Use before storing/echoing. */
    public static function sanitizeString(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return trim(strip_tags($value));
    }

    /** For rich text fields (e.g. notice content) - strips dangerous tags but allows basic formatting. */
    public static function sanitizeRichText(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        $allowed = '<p><br><strong><em><ul><li><ol><b><i>';
        return trim(strip_tags($value, $allowed));
    }

    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = $this->data[$field] ?? '';
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} must be a valid email address.";
        }
        return $this;
    }

    public function min(string $field, int $length, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if (mb_strlen($value) < $length) {
            $this->errors[$field] = "{$label} must be at least {$length} characters.";
        }
        return $this;
    }

    public function max(string $field, int $length, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if (mb_strlen($value) > $length) {
            $this->errors[$field] = "{$label} must not exceed {$length} characters.";
        }
        return $this;
    }

    public function numeric(string $field, string $label): self
    {
        $value = $this->data[$field] ?? '';
        if ($value !== '' && !is_numeric($value)) {
            $this->errors[$field] = "{$label} must be a number.";
        }
        return $this;
    }

    public function date(string $field, string $label): self
    {
        $value = $this->data[$field] ?? '';
        if ($value !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->errors[$field] = "{$label} must be a valid date (YYYY-MM-DD).";
            }
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $value = $this->data[$field] ?? '';
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->errors[$field] = "{$label} is invalid.";
        }
        return $this;
    }

    /** Strong-ish password policy: min 8 chars, at least 1 letter and 1 number. */
    public function strongPassword(string $field, string $label = 'Password'): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $value)) {
            $this->errors[$field] = "{$label} must be at least 8 characters and include a letter and a number.";
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $label): self
    {
        if (($this->data[$field] ?? null) !== ($this->data[$otherField] ?? null)) {
            $this->errors[$field] = "{$label} does not match.";
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }
}
