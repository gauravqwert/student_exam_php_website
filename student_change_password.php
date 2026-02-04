<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Get student details
$query = "SELECT * FROM students WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['student_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if(empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif($new_password !== $confirm_password) {
        $error = "New password and confirm password do not match.";
    } elseif(strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long.";
    } else {
        // Verify current password (plain text comparison)
        if($current_password === $student['password']) {
            // Update password in database (store as plain text)
            $update_query = "UPDATE students SET password = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            
            if($update_stmt->execute([$new_password, $_SESSION['student_id']])) {
                $success = "Password changed successfully!";
                
                // Update student data after password change
                $stmt->execute([$_SESSION['student_id']]);
                $student = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = "Failed to update password. Please try again.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        .password-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.1);
        }
        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        .strength-weak { background: #dc3545; width: 25%; }
        .strength-medium { background: #ffc107; width: 50%; }
        .strength-strong { background: #28a745; width: 75%; }
        .strength-very-strong { background: #20c997; width: 100%; }
        .password-criteria {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .password-criteria .valid {
            color: #28a745;
        }
        .password-criteria .invalid {
            color: #dc3545;
        }
        .security-tips {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
       
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
                  <?php include 'student_sidebar.php'; ?>
            <!-- Main Content -->
            <div class="offset-md-3 col-md-9 col-lg-9 p-4 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="h3 mb-0">
                        <i class="fas fa-lock text-primary me-2"></i>
                        Change Password
                    </h2>
                    <a href="student_dashboard.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Success/Error Messages -->
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="password-container">
                    <div class="text-center mb-4">
                        <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-lock text-white fa-2x"></i>
                        </div>
                        <h4>Update Your Password</h4>
                        <p class="text-muted">Ensure your account security with a strong password</p>
                    </div>

                    <form method="POST" id="passwordForm">
                        <!-- Current Password -->
                        <div class="mb-4">
                            <label for="current_password" class="form-label">
                                <i class="fas fa-key me-2 text-primary"></i>Current Password
                            </label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- New Password -->
                        <div class="mb-4">
                            <label for="new_password" class="form-label">
                                <i class="fas fa-lock me-2 text-success"></i>New Password
                            </label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="new_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <div class="password-criteria mt-2">
                                <div id="length" class="invalid">At least 6 characters</div>
                                <div id="uppercase" class="invalid">One uppercase letter</div>
                                <div id="lowercase" class="invalid">One lowercase letter</div>
                                <div id="number" class="invalid">One number</div>
                                <div id="special" class="invalid">One special character</div>
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock me-2 text-info"></i>Confirm New Password
                            </label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text" id="confirmMessage"></div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="change_password" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Update Password
                            </button>
                        </div>
                    </form>

                    <!-- Security Tips -->
                    <div class="security-tips">
                        <h6 class="mb-3">
                            <i class="fas fa-shield-alt me-2 text-warning"></i>Password Security Tips
                        </h6>
                        <ul class="list-unstyled small mb-0">
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Use at least 8 characters with a mix of letters, numbers, and symbols
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Avoid using personal information like your name or birthdate
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Don't reuse passwords from other accounts
                            </li>
                            <li class="mb-0">
                                <i class="fas fa-check text-success me-2"></i>
                                Consider using a password manager to generate and store strong passwords
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Last Password Change Info -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="card-title">
                                    <i class="fas fa-info-circle me-2 text-info"></i>Account Information
                                </h6>
                                <p class="mb-1"><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
                                <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                                <p class="mb-0"><strong>Last Updated:</strong> <?php echo date('d M Y, h:i A', strtotime($student['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="alert alert-warning mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    For security reasons, please log out after changing your password.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const target = this.getAttribute('data-target');
                const input = document.getElementById(target);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.className = 'fas fa-eye-slash';
                } else {
                    input.type = 'password';
                    icon.className = 'fas fa-eye';
                }
            });
        });

        // Password strength checker
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const criteria = {
                length: document.getElementById('length'),
                uppercase: document.getElementById('uppercase'),
                lowercase: document.getElementById('lowercase'),
                number: document.getElementById('number'),
                special: document.getElementById('special')
            };

            let strength = 0;
            let messages = [];

            // Check length
            if (password.length >= 6) {
                strength += 1;
                criteria.length.className = 'valid';
            } else {
                criteria.length.className = 'invalid';
            }

            // Check uppercase
            if (/[A-Z]/.test(password)) {
                strength += 1;
                criteria.uppercase.className = 'valid';
            } else {
                criteria.uppercase.className = 'invalid';
            }

            // Check lowercase
            if (/[a-z]/.test(password)) {
                strength += 1;
                criteria.lowercase.className = 'valid';
            } else {
                criteria.lowercase.className = 'invalid';
            }

            // Check numbers
            if (/[0-9]/.test(password)) {
                strength += 1;
                criteria.number.className = 'valid';
            } else {
                criteria.number.className = 'invalid';
            }

            // Check special characters
            if (/[^A-Za-z0-9]/.test(password)) {
                strength += 1;
                criteria.special.className = 'valid';
            } else {
                criteria.special.className = 'invalid';
            }

            // Update strength bar
            strengthBar.className = 'password-strength ';
            if (strength <= 1) {
                strengthBar.className += 'strength-weak';
            } else if (strength <= 2) {
                strengthBar.className += 'strength-medium';
            } else if (strength <= 4) {
                strengthBar.className += 'strength-strong';
            } else {
                strengthBar.className += 'strength-very-strong';
            }
        });

        // Confirm password validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            const message = document.getElementById('confirmMessage');

            if (confirmPassword === '') {
                message.textContent = '';
                message.className = 'form-text';
            } else if (newPassword === confirmPassword) {
                message.textContent = '✓ Passwords match';
                message.className = 'form-text text-success';
            } else {
                message.textContent = '✗ Passwords do not match';
                message.className = 'form-text text-danger';
            }
        });

        // Form validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Please make sure your passwords match.');
                return false;
            }

            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long.');
                return false;
            }
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>