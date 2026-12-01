<?php
/* validation.php — server-side validation. Every function returns '' (valid) or an error message.
   The same rules exist in js/validation.js for instant feedback, but the server never trusts the browser. */

function v_required(string $v, string $label): string
{
    return trim($v) === '' ? "$label is required." : '';
}

function v_name(string $v, string $label): string
{
    $v = trim($v);
    if ($v === '') return "$label is required.";
    if (mb_strlen($v) < 2) return "$label must have at least 2 characters.";
    if (mb_strlen($v) > 50) return "$label must have 50 characters or fewer.";
    if (!preg_match("/^[\p{L}'’\- ]+$/u", $v)) return "$label can contain only letters.";
    return '';
}

function v_email(string $v): string
{
    $v = trim($v);
    if ($v === '') return 'Email is required.';
    if (mb_strlen($v) > 120 || !filter_var($v, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email (for example student@email.com).';
    return '';
}

/** Password policy: at least 8 characters (72 max — bcrypt limit), no spaces, at least one uppercase letter, one lowercase letter, one digit and one special symbol. */
function v_password(string $v): string
{
    if ($v === '') return 'Password is required.';
    if (mb_strlen($v) < 8) return 'Password is too short — use at least 8 characters.';
    if (strlen($v) > 72) return 'Password is too long (maximum 72 bytes: about 72 Latin or 36 Cyrillic characters).';   // bcrypt limit
    if (preg_match('/\s/u', $v)) return 'Password must not contain spaces.';
    $missing = [];
    if (!preg_match('/\p{Lu}/u', $v)) $missing[] = 'an uppercase letter';
    if (!preg_match('/\p{Ll}/u', $v)) $missing[] = 'a lowercase letter';
    if (!preg_match('/\d/', $v)) $missing[] = 'a digit';
    if (!preg_match('/[^\p{L}\p{N}\s]/u', $v)) $missing[] = 'a special symbol (e.g. ! @ # $ %)';
    return $missing ? 'Password must contain ' . implode(', ', $missing) . '.' : '';
}

function v_confirm(string $v, string $original): string
{
    if ($v === '') return 'Please confirm your password.';
    return $v !== $original ? 'Passwords do not match.' : '';
}

function v_phone(string $v): string
{
    $v = trim($v);
    if ($v === '') return '';
    if (mb_strlen($v) > 25) return 'Phone number is too long (25 characters maximum).';
    $digits = preg_replace('/\D/', '', $v);
    if (!preg_match('/^\+?[0-9\s\-()]+$/', $v) || strlen($digits) < 10 || strlen($digits) > 15) return 'Please enter a valid phone number (10–15 digits).';
    return '';
}

function v_dob(string $v): string
{
    if ($v === '') return '';
    if (!is_valid_date($v)) return 'Please enter a valid date.';
    if ($v > today()) return 'Date of birth cannot be in the future.';
    if ($v < '1900-01-01') return 'Please enter a valid date of birth.';
    return '';
}

function v_int($v, string $label, int $min, int $max): string
{
    $v = trim((string)$v);
    if ($v === '') return "$label is required.";
    if (!preg_match('/^-?\d+$/', $v)) return "$label must be a whole number.";
    if ((int)$v < $min || (int)$v > $max) return "$label must be between $min and $max.";
    return '';
}

/** Reads a string from $_POST/$_GET safely (arrays and missing keys become ''). */
function input(string $key, string $source = 'POST'): string
{
    $arr = $source === 'POST' ? $_POST : $_GET;
    $v = $arr[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Renders the error paragraph below a field (server-side version of the JS messages). */
function field_error(array $errors, string $name, string $id = ''): string
{
    $id = $id ?: $name;
    $msg = $errors[$name] ?? '';
    return '<p class="error" id="' . e($id) . '-error" role="alert">' . e($msg) . '</p>';
}

function field_class(array $errors, string $name): string
{
    return isset($errors[$name]) && $errors[$name] !== '' ? 'field has-error' : 'field';
}
