<?php
session_start();
include 'config/database.php';

// Check if user is already logged in
if(isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}
if(isset($_SESSION['student_id'])) {
    header("Location: student_dashboard.php");
    exit();
}

$login_type = isset($_GET['type']) ? $_GET['type'] : 'admin';

if($_POST) {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    $user_type = $_POST['user_type'];
    
    if($user_type == 'admin') {
        $query = "SELECT * FROM admins WHERE email = :email AND password = :password";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_name'] = $admin['username'];
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password!";
        }
    } else {
        $query = "SELECT * FROM students WHERE email = :email AND password = :password";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_email'] = $student['email'];
            $_SESSION['student_name'] = $student['full_name'];
            $_SESSION['student_code'] = $student['student_id'];
            header("Location: student_dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NSVT®-AEC Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e54c8;
            --secondary: #8f94fb;
            --student-primary: #00b09b;
            --student-secondary: #96c93d;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            transition: background 0.5s ease;
        }
        
        body.student-login {
            background: linear-gradient(135deg, var(--student-primary) 0%, var(--student-secondary) 100%);
        }
        
        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 40px;
            transition: all 0.3s ease;
        }
        
        .brand-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .brand-logo h1 {
            color: var(--primary);
            font-weight: 700;
            transition: color 0.3s ease;
        }
        
        .student-login .brand-logo h1 {
            color: var(--student-primary);
        }
        
        .login-switcher {
            display: flex;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 5px;
            margin-bottom: 25px;
        }
        
        .login-switcher-btn {
            flex: 1;
            padding: 10px;
            text-align: center;
            border: none;
            background: transparent;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .login-switcher-btn.active {
            background: var(--primary);
            color: white;
        }
        
        .student-login .login-switcher-btn.active {
            background: var(--student-primary);
        }
        
        .btn-login {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 12px;
            width: 100%;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .student-login .btn-login {
            background: linear-gradient(to right, var(--student-primary), var(--student-secondary));
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .login-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--primary);
            transition: color 0.3s ease;
        }
        
        .student-login .login-icon {
            color: var(--student-primary);
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e1e5ee;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(78, 84, 200, 0.25);
        }
        
        .student-login .form-control:focus {
            border-color: var(--student-primary);
            box-shadow: 0 0 0 0.2rem rgba(0, 176, 155, 0.25);
        }
    </style>
</head>
<body class="<?php echo $login_type == 'student' ? 'student-login' : ''; ?>">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-container">
                    <div class="brand-logo">
                        <div class="login-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h1>NSVT®-AEC</h1>
                        <p class="text-muted" id="login-subtitle">
                            <?php echo $login_type == 'admin' ? 'Admin Login Panel' : 'Student Login Panel'; ?>
                        </p>
                    </div>
                    
                    <div class="login-switcher">
                        <button type="button" class="login-switcher-btn <?php echo $login_type == 'admin' ? 'active' : ''; ?>" data-type="admin">
                            <i class="fas fa-user-shield"></i> Admin
                        </button>
                        <button type="button" class="login-switcher-btn <?php echo $login_type == 'student' ? 'active' : ''; ?>" data-type="student">
                            <i class="fas fa-user-graduate"></i> Student
                        </button>
                    </div>
                    
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="loginForm">
                        <input type="hidden" name="user_type" id="user_type" value="<?php echo $login_type; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                        
                        <?php if($login_type == 'student'): ?>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="rememberMe">
                                <label class="form-check-label" for="rememberMe">Remember me</label>
                            </div>
                            <div class="mb-3 text-center">
                                <a href="#" class="text-decoration-none">Forgot Password?</a>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-login">
                            <i class="fas fa-sign-in-alt"></i> 
                            Log in as <?php echo $login_type == 'admin' ? 'Admin' : 'Student'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const switcherButtons = document.querySelectorAll('.login-switcher-btn');
            const body = document.body;
            const userTypeInput = document.getElementById('user_type');
            const loginSubtitle = document.getElementById('login-subtitle');
            const form = document.getElementById('loginForm');
            
            switcherButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const type = this.getAttribute('data-type');
                    
                    // Update active button
                    switcherButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update body class
                    if(type === 'student') {
                        body.classList.add('student-login');
                        loginSubtitle.textContent = 'Student Login Panel';
                    } else {
                        body.classList.remove('student-login');
                        loginSubtitle.textContent = 'Admin Login Panel';
                    }
                    
                    // Update hidden input
                    userTypeInput.value = type;
                    
                    // Update button text
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = `<i class="fas fa-sign-in-alt"></i> Log in as ${type.charAt(0).toUpperCase() + type.slice(1)}`;
                    
                    // Change URL without reload
                    const url = new URL(window.location);
                    url.searchParams.set('type', type);
                    window.history.replaceState({}, '', url);
                });
            });
        });
    </script>
</body>
</html>