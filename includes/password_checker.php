<?php
function check_password($password) {
    $score = 0;
    $feedback = [];

    // Length check
    if (strlen($password) < 8) {
        $feedback[] = "Password is too short. Use at least 8 characters.";
    } elseif (strlen($password) >= 8 && strlen($password) < 12) {
        $score += 1;
        $feedback[] = "Consider using 12+ characters for better security.";
    } elseif (strlen($password) >= 12 && strlen($password) < 16) {
        $score += 2;
    } else {
        $score += 3;
    }

    // Uppercase check
    if (preg_match('/[A-Z]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Add uppercase letters (A-Z).";
    }

    // Lowercase check
    if (preg_match('/[a-z]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Add lowercase letters (a-z).";
    }

    // Numbers check
    if (preg_match('/[0-9]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Add numbers (0-9).";
    }

    // Special characters check
    if (preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $score += 2;
    } else {
        $feedback[] = "Add special characters (!@#$%^&*).";
    }

    // Common passwords check
    $common_passwords = [
        'password', '123456', '123456789', 'qwerty',
        'abc123', 'password1', 'iloveyou', 'admin',
        '12345678', 'letmein', 'monkey', 'dragon'
    ];
    if (in_array(strtolower($password), $common_passwords)) {
        $score = 0;
        $feedback = ["This is a very common password. Please choose something unique."];
    }

    // Repeated characters check
    if (preg_match('/(.)\1{2,}/', $password)) {
        $score -= 1;
        $feedback[] = "Avoid repeating characters (e.g. aaa, 111).";
    }

    // Sequential characters check
    $sequences = ['abcdef', 'qwerty', '123456', 'abcde', '12345'];
    foreach ($sequences as $seq) {
        if (strpos(strtolower($password), $seq) !== false) {
            $score -= 1;
            $feedback[] = "Avoid sequential characters (e.g. abc, 123).";
            break;
        }
    }

    // Determine strength level
    if ($score <= 1) {
        $strength = "Weak";
    } elseif ($score <= 3) {
        $strength = "Medium";
    } elseif ($score <= 5) {
        $strength = "Strong";
    } else {
        $strength = "Very Strong";
    }

    // If no feedback issues found
    if (empty($feedback)) {
        $feedback[] = "Great password! Keep it safe and never share it.";
    }

    return [
        "score" => $score,
        "strength" => $strength,
        "feedback" => $feedback
    ];
}

?>