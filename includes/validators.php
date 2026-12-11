<?php
// Shared server-side validation helpers (easy to explain in viva)

/**
 * Check if a blood group is one of the 8 valid ABO/Rh groups.
 */
function is_valid_blood_group($bg) {
    $allowed = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    return in_array($bg, $allowed, true);
}

/**
 * Check if a phone number has exactly 10 digits (0-9).
 */
function is_valid_phone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone) === 1;
}

/**
 * Safe HTML output helper to prevent XSS.
 */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
