import sys
import json
import re

def check_password(password):
    score = 0
    feedback = []

    # Length check
    if len(password) < 8:
        feedback.append("Password is too short. Use at least 8 characters.")
    elif len(password) >= 8 and len(password) < 12:
        score += 1
        feedback.append("Consider using 12+ characters for better security.")
    elif len(password) >= 12 and len(password) < 16:
        score += 2
    else:
        score += 3

    # Uppercase check
    if re.search(r'[A-Z]', password):
        score += 1
    else:
        feedback.append("Add uppercase letters (A-Z).")

    # Lowercase check
    if re.search(r'[a-z]', password):
        score += 1
    else:
        feedback.append("Add lowercase letters (a-z).")

    # Numbers check
    if re.search(r'[0-9]', password):
        score += 1
    else:
        feedback.append("Add numbers (0-9).")

    # Special characters check
    if re.search(r'[!@#$%^&*(),.?":{}|<>]', password):
        score += 2
    else:
        feedback.append("Add special characters (!@#$%^&*).")

    # Common passwords check
    common_passwords = [
        'password', '123456', '123456789', 'qwerty',
        'abc123', 'password1', 'iloveyou', 'admin',
        '12345678', 'letmein', 'monkey', 'dragon'
    ]
    if password.lower() in common_passwords:
        score = 0
        feedback = ["This is a very common password. Please choose something unique."]

    # Repeated characters check
    if re.search(r'(.)\1{2,}', password):
        score -= 1
        feedback.append("Avoid repeating characters (e.g. aaa, 111).")

    # Sequential characters check
    sequences = ['abcdef', 'qwerty', '123456', 'abcde', '12345']
    for seq in sequences:
        if seq in password.lower():
            score -= 1
            feedback.append("Avoid sequential characters (e.g. abc, 123).")
            break

    # Determine strength level
    if score <= 1:
        strength = "Weak"
    elif score <= 3:
        strength = "Medium"
    elif score <= 5:
        strength = "Strong"
    else:
        strength = "Very Strong"

    # If no feedback issues found
    if not feedback:
        feedback.append("Great password! Keep it safe and never share it.")

    return {
        "score": score,
        "strength": strength,
        "feedback": feedback
    }

if __name__ == "__main__":
    password = sys.argv[1]
    result = check_password(password)
    print(json.dumps(result))