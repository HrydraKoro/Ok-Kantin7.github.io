<?php
/**
 * Aturan kekuatan password.
 * Minimal 8 karakter, wajib mengandung huruf besar, huruf kecil, dan angka.
 */

if (!function_exists('password_policy_min_length')) {
    function password_policy_min_length(): int
    {
        return 8;
    }
}

if (!function_exists('password_is_strong')) {
    function password_is_strong(string $password): bool
    {
        if (strlen($password) < password_policy_min_length()) {
            return false;
        }
        if (!preg_match('/[a-z]/', $password)) {
            return false;
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return false;
        }
        if (!preg_match('/[0-9]/', $password)) {
            return false;
        }
        return true;
    }
}

if (!function_exists('password_policy_message')) {
    function password_policy_message(): string
    {
        return 'Password minimal ' . password_policy_min_length()
            . ' karakter dan harus mengandung huruf besar, huruf kecil, serta angka.';
    }
}