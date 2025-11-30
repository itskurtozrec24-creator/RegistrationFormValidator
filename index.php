<?php
session_start();

const SESSION_DATA_KEY = 'reg_temp_data';
const DEFAULT_STEP = 1;
const FINAL_STEP = 2;
const ERROR_DATA_KEY = 'reg_error_data';

function calculateAge($dobString) {
    try {
        $dob = new DateTime($dobString);
        $now = new DateTime();
        return $now->diff($dob)->y;
    } catch (Exception $e) {
        return null;
    }
}

$step = DEFAULT_STEP;
$message = '';
$registration_complete = false;

$reg_data = $_SESSION[SESSION_DATA_KEY] ?? [];
$input_errors = $_SESSION[ERROR_DATA_KEY] ?? [];

unset($_SESSION[ERROR_DATA_KEY]);

function is_error($fieldName, $errors) {
    return isset($errors[$fieldName]) ? ' input-error' : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_data = $_POST;
    $step_indicator = $post_data['step_indicator'] ?? DEFAULT_STEP;

    if ($step_indicator == 1) {
        $errors_found = false;
        $temp_errors = [];

        if (empty($post_data['name'])) { $temp_errors['name'] = true; $errors_found = true; }
        if (empty($post_data['email'])) { $temp_errors['email'] = true; $errors_found = true; }
        if (empty($post_data['gender'])) { $temp_errors['gender'] = true; $errors_found = true; } 
        if (empty($post_data['dob'])) { $temp_errors['dob'] = true; $errors_found = true; }

        if (!$errors_found && !filter_var($post_data['email'], FILTER_VALIDATE_EMAIL)) {
            $temp_errors['email'] = true;
            $message = "<div class='error'>Error: Please provide a valid email address.</div>";
            $errors_found = true;
        }

        if (!$errors_found) {
            $_SESSION[SESSION_DATA_KEY] = [
                'name'=> htmlspecialchars($post_data['name']),
                'email'=> filter_var($post_data['email'], FILTER_SANITIZE_EMAIL),
                'gender' => htmlspecialchars($post_data['gender']),
                'dob'=> htmlspecialchars($post_data['dob'])
            ];

            header('Location: ' . basename(__FILE__) . '?step=2');
            exit;
        } else {
            $step = DEFAULT_STEP;
            $_SESSION[ERROR_DATA_KEY] = $temp_errors;
            $reg_data = $post_data;
            
            if ($message === '') {
                $message = "<div class='error'>Error: Please fill in all required fields for Step 1.</div>";
            }
        }

    } elseif ($step_indicator == FINAL_STEP) {
        $temp_errors = [];
        $errors_found = false;
        
        if (empty($post_data['username'])) { $temp_errors['username'] = true; $errors_found = true; }
        if (empty($post_data['password'])) { $temp_errors['password'] = true; $errors_found = true; }

        if (isset($_SESSION[SESSION_DATA_KEY]) && !$errors_found) {
            $data = $_SESSION[SESSION_DATA_KEY];

            $final_data = array_merge($data, [
                'username'=> htmlspecialchars($post_data['username']),
                'age'=> calculateAge($data['dob']),
                'hashed_password'=> password_hash($post_data['password'], PASSWORD_DEFAULT)
            ]);

            $registration_complete = true;
            $name = $final_data['name'];

            session_unset();
            session_destroy();

        } else {
            $step = FINAL_STEP;
            
            if ($errors_found) {
                $_SESSION[ERROR_DATA_KEY] = $temp_errors;
                $reg_data = array_merge($_SESSION[SESSION_DATA_KEY] ?? [], $post_data);
                $message = "<div class='error'>Error: Please fill in all required fields for Step 2.</div>";
            }

            if (!isset($_SESSION[SESSION_DATA_KEY])) {
                $message = "<div class='error'>Error: Session data missing. Please restart registration.</div>";
                $step = DEFAULT_STEP;
            }
        }
    }
} else {
    if (isset($_SESSION[SESSION_DATA_KEY]) && (isset($_GET['step']) && $_GET['step'] == FINAL_STEP)) {
        $step = FINAL_STEP;
    } else {
        $step = DEFAULT_STEP;
    }
}

$input_errors = $_SESSION[ERROR_DATA_KEY] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Form Validator</title> 

    <style>

        body {
            font-family: 'Inter', Arial, sans-serif;
            background-color: #07175fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 380px;
            border: 1px solid #755de0ff;
            text-align: center;
        }
        h3 {
            color: #00a023ff;
            margin-bottom: 25px;
            font-size: 1.5rem;
            font-weight: 600;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #333;
            font-size: 0.95rem;
            text-align: left;
        }
        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input.input-error {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.2) !important;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="date"]:focus,
        input[type="password"]:focus {
            border-color: #6366f1;
            outline: none;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        }
        .radio-group {
            display: flex;
            gap: 25px;
            margin-top: 10px;
            margin-bottom: 20px;
            text-align: left;
        }
        .radio-group.input-error {
            border: 1px solid #dc3545;
            padding: 10px;
            border-radius: 8px;
            margin-left: -10px;
            margin-right: -10px;
        }
        .radio-group label {
            font-weight: normal;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            gap: 5px;
        }
        input[type="submit"] {
            background-color: #6366f1;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.3s, transform 0.1s;
        }
        input[type="submit"]:hover {
            background-color: #4f46e5;
        }
        input[type="submit"]:active {
            transform: scale(0.99);
        }
        .error {
            color: #ad0011ff;
            background-color: #f8d7da;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            font-weight: 500;
            text-align: center;
        }
        .summary {
            background-color: #eff3ff;
            color: #333;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 5px solid #6366f1;
            font-size: 0.9rem;
            text-align: left;
        }
        .summary strong {
            font-weight: 600;
        }
        .success-box {
            padding: 40px 30px;
            border-radius: 16px;
            background-color: #ffffffff;
            border: 2px solid #38b2ac;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        .success-box h1 {
            color: #10b981;
            margin-bottom: 15px;
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .success-box h1::before {
            content: '✓';
            margin-right: 10px;
            font-size: 1.2em;
        }
        .success-box a {
            background-color: #10b981;
            padding: 10px 15px;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        .success-box a:hover {
            background-color: #0c9e77;
            text-decoration: none;
        }

    </style>
    <script>
        function validateForm(step) {
            let isValid = true;
            const container = document.querySelector('.container');

            const prevErrorDiv = document.getElementById('client-error-message') || container.querySelector('.error');
            if (prevErrorDiv) {
                prevErrorDiv.remove();
            }

            container.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

            function checkField(id, required = true, isEmail = false) {
                const input = container.querySelector('#' + id);
                if (!input) return;

                if (required && !input.value.trim()) {
                    input.classList.add('input-error');
                    isValid = false;
                }

                let formatError = false;
                if (isEmail && input.value.trim()) {
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailPattern.test(input.value.trim())) {
                        formatError = true;
                    }
                }

                if (formatError) {
                    input.classList.add('input-error');
                    isValid = false;
                } else if (!required || input.value.trim()) {
                    input.classList.remove('input-error');
                }
            }

            if (step === 1) {
                checkField('name');
                checkField('email', true, true);
                checkField('dob');

                const radioGroup = container.querySelector('.radio-group');
                const genderInputs = radioGroup.querySelectorAll('input[name="gender"]');
                const isGenderChecked = Array.from(genderInputs).some(radio => radio.checked);

                if (!isGenderChecked) {
                    radioGroup.classList.add('input-error');
                    isValid = false;
                } else {
                    radioGroup.classList.remove('input-error');
                }

            } else if (step === 2) {
                checkField('username');
                checkField('password');
            }

            if (!isValid) {
                let errorDiv = document.createElement('div');
                errorDiv.id = 'client-error-message';
                errorDiv.className = 'error';
                errorDiv.textContent = 'Please fill out all required fields correctly (check for blanks and proper formatting).';

                const title = container.querySelector('h3');
                if (title) {
                    title.insertAdjacentElement('afterend', errorDiv);
                } else {
                    container.prepend(errorDiv);
                }
                return false;
            }

            return true;
        }
    </script>
</head>
<body>
    <div class="container">
        <?php echo $message; ?>

        <?php if ($registration_complete): ?>
            <div class="success-box">
                <h1>Successfully Registered!</h1>
                <p>Welcome, <strong><?php echo htmlspecialchars($name); ?></strong>! Your account has been created.</p>
                <p>You can now log in using your chosen username and password.</p>
                <a href="<?php echo basename(__FILE__); ?>">Start New Registration</a>
            </div>

        <?php elseif ($step == FINAL_STEP && isset($_SESSION[SESSION_DATA_KEY])): ?>
            <h3>Step 2 of 2: Account Details</h3>
            <div class="summary">
                <p>You are completing registration for:</p>
                <p><strong><?php echo htmlspecialchars($reg_data['name'] ?? 'N/A'); ?></strong> (<?php echo htmlspecialchars($reg_data['email'] ?? 'N/A'); ?>)</p>
            </div>

            <form action="<?php echo basename(__FILE__); ?>" method="POST" onsubmit="return validateForm(2)">
                <input type="hidden" name="step_indicator" value="<?php echo FINAL_STEP; ?>">

                <label for="username">Choose Username</label>
                <input type="text" id="username" name="username" required class="<?php echo is_error('username', $input_errors); ?>" value="<?php echo htmlspecialchars($reg_data['username'] ?? ''); ?>">

                <label for="password">Choose Password</label>
                <input type="password" id="password" name="password" required class="<?php echo is_error('password', $input_errors); ?>">

                <input type="submit" value="Complete Registration">
            </form>

        <?php else: ?>
            <h3>Step 1 of 2: Basic Information</h3>
            <form action="<?php echo basename(__FILE__); ?>" method="POST" onsubmit="return validateForm(1)">
                <input type="hidden" name="step_indicator" value="<?php echo DEFAULT_STEP; ?>">

                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required class="<?php echo is_error('name', $input_errors); ?>" value="<?php echo htmlspecialchars($reg_data['name'] ?? ''); ?>">

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required class="<?php echo is_error('email', $input_errors); ?>" value="<?php echo htmlspecialchars($reg_data['email'] ?? ''); ?>">

                <label>Gender</label>
                <div class="radio-group<?php echo is_error('gender', $input_errors); ?>">
                    <input type="radio" id="male" name="gender" value="Male" required <?php echo ($reg_data['gender'] ?? '') == 'Male' ? 'checked' : ''; ?>>
                    <label for="male">Male</label>

                    <input type="radio" id="female" name="gender" value="Female" <?php echo ($reg_data['gender'] ?? '') == 'Female' ? 'checked' : ''; ?>>
                    <label for="female">Female</label>
                </div>

                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" required class="<?php echo is_error('dob', $input_errors); ?>" value="<?php echo htmlspecialchars($reg_data['dob'] ?? ''); ?>">

                <input type="submit" value="Continue to Step 2">
            </form>
        <?php endif; ?>
    </div>
</body>
</html>