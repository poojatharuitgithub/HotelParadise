<?php
session_start();
$pageTitle = "Register";
include 'header.php';
include '../Logical_Database/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } 
    // Name validation - alphabets only
    elseif (!preg_match('/^[a-zA-Z]+$/', $first_name) || !preg_match('/^[a-zA-Z]+$/', $last_name)) {
        $error = 'Name should contain only alphabets (letters) without spaces or special characters';
    }
    // Email validation - must be @gmail.com
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $email)) {
        $error = 'Email must be a valid Gmail address (example@gmail.com)';
    }
    // Phone validation - must start with 98 or 97, exactly 10 digits, not all zeros
    elseif (!preg_match('/^(98|97)\d{8}$/', $phone) || preg_match('/^(98|97)0+$/', $phone)) {
        $error = 'Phone number must start with 98 or 97, contain exactly 10 digits, and not be all zeros';
    }
    // Password validation - strong password requirements
    elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    }
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter';
    }
    elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter';
    }
    elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number';
    }
    elseif (!preg_match('/[!@#$%^&*()\-_=+{};:,<.>]/', $password)) {
        $error = 'Password must contain at least one special character (!@#$%^&*()\-_=+{};:,<.>)';
    }
    elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'Email already registered';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password) VALUES (?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$first_name, $last_name, $email, $phone, $hashed_password])) {
                $success = 'Registration successful! You can now login.';
                // Clear form
                $first_name = $last_name = $email = $phone = '';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<style>
.register-container {
    max-width: 500px;
    margin: 50px auto;
    padding: 30px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.register-container h2 {
    text-align: center;
    margin-bottom: 30px;
    color: #0077b6;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    box-sizing: border-box;
    transition: border-color 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: #0077b6;
    box-shadow: 0 0 5px rgba(0, 119, 182, 0.3);
}

.form-group input:invalid:not(:focus):not(:placeholder-shown) {
    border-color: #e74c3c;
}

.form-group input:valid:not(:focus):not(:placeholder-shown) {
    border-color: #27ae60;
}

.btn-primary {
    width: 100%;
    padding: 12px;
    background: #0077b6;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.1rem;
    cursor: pointer;
    transition: 0.3s;
}

.btn-primary:hover {
    background: #005885;
}

.btn-primary:disabled {
    background: #cccccc;
    cursor: not-allowed;
}

.alert {
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 20px;
    text-align: center;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.alert-success {
    background: #e8f5e8;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}

.login-link {
    text-align: center;
    margin-top: 20px;
}

.login-link a {
    color: #0077b6;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

.password-strength {
    margin-top: 5px;
    font-size: 0.9rem;
    height: 20px;
}

.strength-weak { color: #e74c3c; }
.strength-medium { color: #f39c12; }
.strength-strong { color: #27ae60; }

.password-match {
    margin-top: 5px;
    font-size: 0.9rem;
    height: 20px;
}

.requirement-list {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-top: 10px;
    font-size: 0.9rem;
}

.requirement-list ul {
    margin: 0;
    padding-left: 20px;
}

.requirement-list li {
    margin-bottom: 5px;
}

.requirement-met {
    color: #27ae60;
}

.requirement-not-met {
    color: #e74c3c;
}

.form-hint {
    font-size: 0.8rem;
    color: #666;
    margin-top: 5px;
}

.required-field::after {
    content: " *";
    color: #e74c3c;
}
</style>

<div class="register-container">
    <h2>Create Account</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="registerForm" novalidate>
        <div class="form-group">
            <label for="first_name" class="required-field">First Name</label>
            <input type="text" id="first_name" name="first_name" 
                   value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>" 
                   pattern="[a-zA-Z]+"
                   title="Only letters are allowed, no spaces or special characters"
                   required>
            <div class="form-hint">Only alphabets (letters) are allowed, no spaces or special characters</div>
        </div>
        
        <div class="form-group">
            <label for="last_name" class="required-field">Last Name</label>
            <input type="text" id="last_name" name="last_name" 
                   value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>" 
                   pattern="[a-zA-Z]+"
                   title="Only letters are allowed, no spaces or special characters"
                   required>
            <div class="form-hint">Only alphabets (letters) are allowed, no spaces or special characters</div>
        </div>
        
        <div class="form-group">
            <label for="email" class="required-field">Email</label>
            <input type="email" id="email" name="email" 
                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                   pattern="[a-zA-Z0-9._%+-]+@gmail\.com$"
                   title="Please enter a valid Gmail address"
                   required>
            <div class="form-hint">Must be a valid Gmail address (example@gmail.com)</div>
        </div>
        
        <div class="form-group">
            <label for="phone" class="required-field">Phone Number</label>
            <input type="tel" id="phone" name="phone" 
                   value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>"
                   pattern="(98|97)[0-9]{8}"
                   title="Phone must start with 98 or 97 and contain exactly 10 digits"
                   required>
            <div class="form-hint">Must start with 98 or 97 and contain exactly 10 digits (e.g., 9841234567)</div>
        </div>
        
        <div class="form-group">
            <label for="password" class="required-field">Password</label>
            <input type="password" id="password" name="password" 
                   minlength="8"
                   required>
            <div id="passwordStrength" class="password-strength"></div>
            <div class="requirement-list">
                <strong>Password Requirements:</strong>
                <ul>
                    <li id="req-length" class="requirement-not-met">At least 8 characters long</li>
                    <li id="req-uppercase" class="requirement-not-met">One uppercase letter (A-Z)</li>
                    <li id="req-lowercase" class="requirement-not-met">One lowercase letter (a-z)</li>
                    <li id="req-number" class="requirement-not-met">One number (0-9)</li>
                    <li id="req-special" class="requirement-not-met">One special character (!@#$%^&*()\-_=+{};:,<.>)</li>
                </ul>
            </div>
        </div>
        
        <div class="form-group">
            <label for="confirm_password" class="required-field">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
            <div id="passwordMatch" class="password-match"></div>
        </div>
        
        <button type="submit" class="btn-primary" id="submitBtn">Register</button>
    </form>
    
    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const submitBtn = document.getElementById('submitBtn');
    const passwordStrength = document.getElementById('passwordStrength');
    const passwordMatch = document.getElementById('passwordMatch');

    // Password strength checker
    password.addEventListener('input', function() {
        const value = this.value;
        checkPasswordStrength(value);
        validateForm();
    });

    // Password match checker
    confirmPassword.addEventListener('input', function() {
        checkPasswordMatch();
        validateForm();
    });

    // Real-time validation for all fields
    const inputs = document.querySelectorAll('input[required]');
    inputs.forEach(input => {
        input.addEventListener('input', validateForm);
        input.addEventListener('blur', validateForm);
    });

    function checkPasswordStrength(password) {
        let strength = 0;
        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[!@#$%^&*()\-_=+{};:,<.>]/.test(password)
        };

        // Update requirement indicators
        document.getElementById('req-length').className = requirements.length ? 'requirement-met' : 'requirement-not-met';
        document.getElementById('req-uppercase').className = requirements.uppercase ? 'requirement-met' : 'requirement-not-met';
        document.getElementById('req-lowercase').className = requirements.lowercase ? 'requirement-met' : 'requirement-not-met';
        document.getElementById('req-number').className = requirements.number ? 'requirement-met' : 'requirement-not-met';
        document.getElementById('req-special').className = requirements.special ? 'requirement-met' : 'requirement-not-met';

        // Calculate strength
        if (requirements.length) strength += 1;
        if (requirements.uppercase) strength += 1;
        if (requirements.lowercase) strength += 1;
        if (requirements.number) strength += 1;
        if (requirements.special) strength += 1;

        // Update strength indicator
        let message = '';
        let color = '';
        
        if (password.length === 0) {
            message = '';
        } else if (strength <= 2) {
            message = 'Weak Password';
            color = 'strength-weak';
        } else if (strength <= 4) {
            message = 'Medium Password';
            color = 'strength-medium';
        } else {
            message = 'Strong Password';
            color = 'strength-strong';
        }
        
        passwordStrength.textContent = message;
        passwordStrength.className = 'password-strength ' + color;
    }

    function checkPasswordMatch() {
        const passwordValue = password.value;
        const confirmValue = confirmPassword.value;
        
        if (confirmValue.length === 0) {
            passwordMatch.textContent = '';
        } else if (passwordValue !== confirmValue) {
            passwordMatch.textContent = 'Passwords do not match';
            passwordMatch.className = 'password-match strength-weak';
        } else {
            passwordMatch.textContent = 'Passwords match';
            passwordMatch.className = 'password-match strength-strong';
        }
    }

    function validateForm() {
        let isValid = true;
        
        // Check required fields
        inputs.forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
            }
        });

        // Check name pattern (alphabets only)
        const firstName = document.getElementById('first_name').value;
        const lastName = document.getElementById('last_name').value;
        if (!/^[a-zA-Z]+$/.test(firstName) || !/^[a-zA-Z]+$/.test(lastName)) {
            isValid = false;
        }

        // Check email pattern (gmail only)
        const email = document.getElementById('email').value;
        if (!/^[a-zA-Z0-9._%+-]+@gmail\.com$/.test(email)) {
            isValid = false;
        }

        // Check phone pattern (starts with 98 or 97, 10 digits, not all zeros)
        const phone = document.getElementById('phone').value;
        if (!/^(98|97)\d{8}$/.test(phone) || /^(98|97)0+$/.test(phone)) {
            isValid = false;
        }

        // Check password strength
        const passwordValue = document.getElementById('password').value;
        const hasUpperCase = /[A-Z]/.test(passwordValue);
        const hasLowerCase = /[a-z]/.test(passwordValue);
        const hasNumbers = /[0-9]/.test(passwordValue);
        const hasSpecialChar = /[!@#$%^&*()\-_=+{};:,<.>]/.test(passwordValue);
        const isLongEnough = passwordValue.length >= 8;

        if (!hasUpperCase || !hasLowerCase || !hasNumbers || !hasSpecialChar || !isLongEnough) {
            isValid = false;
        }

        // Check password match
        if (password.value !== confirmPassword.value) {
            isValid = false;
        }

        submitBtn.disabled = !isValid;
    }

    // Initial validation
    validateForm();
});

// Prevent form submission if validation fails
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn.disabled) {
        e.preventDefault();
        alert('Please fix all validation errors before submitting the form.');
    }
});

// Phone number formatting and validation
document.getElementById('phone').addEventListener('input', function(e) {
    // Remove any non-digit characters
    let value = e.target.value.replace(/\D/g, '');
    
    // Limit to 10 digits
    if (value.length > 10) {
        value = value.substring(0, 10);
    }
    
    // Update the input value
    e.target.value = value;
});
</script>

<?php include 'footer.php'; ?>