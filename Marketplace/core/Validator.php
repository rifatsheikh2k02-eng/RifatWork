<?php
/** Tiny server-side validator. Collects field => message errors. */
class Validator
{
    private array $errors = [];

    public function __construct(private array $data) {}

    public function value(string $key): string
    {
        $v = $this->data[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function required(string $key, string $label): self
    {
        if ($this->value($key) === '') {
            $this->add($key, "$label is required.");
        }
        return $this;
    }

    public function length(string $key, string $label, int $min, int $max): self
    {
        $len = mb_strlen($this->value($key));
        if ($len > 0 && ($len < $min || $len > $max)) {
            $this->add($key, "$label must be between $min and $max characters.");
        }
        return $this;
    }

    public function email(string $key): self
    {
        $v = $this->value($key);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->add($key, 'Enter a valid email address.');
        }
        return $this;
    }

    public function phone(string $key): self
    {
        $v = $this->value($key);
        if ($v !== '' && !preg_match('/^\+?[0-9\s\-]{7,20}$/', $v)) {
            $this->add($key, 'Enter a valid phone number (digits, spaces, + or -).');
        }
        return $this;
    }

    public function password(string $key): self
    {
        $v = $this->data[$key] ?? '';
        if (!is_string($v) || strlen($v) < 8 || !preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
            $this->add($key, 'Password must be at least 8 characters and contain letters and numbers.');
        }
        return $this;
    }

    public function matches(string $key, string $other, string $message): self
    {
        if (($this->data[$key] ?? '') !== ($this->data[$other] ?? null)) {
            $this->add($key, $message);
        }
        return $this;
    }

    public function in(string $key, array $allowed, string $message): self
    {
        if (!in_array($this->value($key), $allowed, true)) {
            $this->add($key, $message);
        }
        return $this;
    }

    public function number(string $key, string $label, float $min, float $max): self
    {
        $v = $this->value($key);
        if ($v === '' || !is_numeric($v) || (float)$v < $min || (float)$v > $max) {
            $this->add($key, "$label must be a number between $min and $max.");
        }
        return $this;
    }

    public function integer(string $key, string $label, int $min, int $max): self
    {
        $v = filter_var($this->value($key), FILTER_VALIDATE_INT);
        if ($v === false || $v < $min || $v > $max) {
            $this->add($key, "$label must be a whole number between $min and $max.");
        }
        return $this;
    }

    public function add(string $key, string $message): void
    {
        $this->errors[$key] ??= $message;
    }

    public function fails(): bool
    {
        return (bool)$this->errors;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** Store errors for the next page load and flash a summary. */
    public function flashErrors(): void
    {
        $_SESSION['errors'] = $this->errors;
        flash('error', 'Please fix the highlighted fields.');
    }
}
