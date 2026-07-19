<?php
declare(strict_types=1);

function v_trim(array $src, string $key): string
{
    return trim((string)($src[$key] ?? ''));
}

function v_required(string $value, string $label, array &$errors): void
{
    if ($value === '') {
        $errors[] = "{$label} is required.";
    }
}

function v_email(string $value, string $label, array &$errors): void
{
    if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid {$label}.";
    }
}

function v_in_array(string $value, array $allowed, string $label, array &$errors): void
{
    if (!in_array($value, $allowed, true)) {
        $errors[] = "Invalid {$label}.";
    }
}

function v_positive_float(string $value, string $label, array &$errors): ?float
{
    if (!is_numeric($value)) {
        $errors[] = "{$label} must be a number.";
        return null;
    }
    $num = (float)$value;
    if ($num < 0) {
        $errors[] = "{$label} cannot be negative.";
        return null;
    }
    return $num;
}

function v_date(string $value, string $label, array &$errors): void
{
    if ($value === '' || strtotime($value) === false) {
        $errors[] = "Enter a valid {$label}.";
    }
}

function v_password(string $value, array &$errors): void
{
    if (strlen($value) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
}
