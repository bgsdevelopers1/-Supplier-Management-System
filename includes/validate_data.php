<?php
declare(strict_types=1);

function validate_email(string $email): bool|string
{
    if (filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    return '* Invalid Email';
}

function validate_name(string $name): bool|string
{
    if (preg_match('/^[a-zA-Z0-9 .\-]{2,50}$/', trim($name))) {
        return true;
    }
    return '* Invalid Name';
}

function validate_password(string $password): bool|string
{
    $len = strlen($password);
    if ($len >= 5 && $len <= 64) {
        return true;
    }
    return '* Only 5-64 characters allowed';
}

function validate_phone(string $phone): bool|string
{
    if (preg_match('/^[0-9]{10}$/', trim($phone))) {
        return true;
    }
    return '* Invalid Phone Number (10 digits required)';
}

function validate_number(string $number): bool|string
{
    if (preg_match('/^[0-9]+$/', trim($number))) {
        return true;
    }
    return '* Invalid number';
}

function validate_price(string $price): bool|string
{
    $trimmed = trim($price);
    if ($trimmed !== '' && preg_match('/^\d+(\.\d{1,3})?$/', $trimmed) && (float) $trimmed >= 0) {
        return true;
    }
    return '* Invalid Price';
}

function validate_username(string $username): bool|string
{
    if (preg_match('/^[a-zA-Z0-9_]{4,20}$/', trim($username))) {
        return true;
    }
    return '* 4-20 characters, Only Letters, Numbers & Underscore allowed';
}
