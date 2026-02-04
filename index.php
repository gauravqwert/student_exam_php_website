<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NSVT®-AEC - Examination Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e54c8;
            --secondary: #8f94fb;
            --student-primary: #00b09b;
            --student-secondary: #96c93d;
            --dark: #2c3e50;
            --light: #ecf0f1;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .landing-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .welcome-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 50px;
            text-align: center;
            max-width: 800px;
            width: 100%;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .logo-container {
            margin-bottom: 30px;
        }
        
        .logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2.5rem;
        }
        
        .brand-name {
            color: var(--dark);
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .brand-tagline {
            color: #7f8c8d;
            font-size: 1.2rem;
            margin-bottom: 40px;
        }
        
        .portal-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .portal-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }
        
        .portal-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .portal-card.admin {
            border-color: var(--primary);
        }
        
        .portal-card.student {
            border-color: var(--student-primary);
        }
        
        .portal-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: white;
        }
        
        .admin .portal-icon {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        .student .portal-icon {
            background: linear-gradient(135deg, var(--student-primary), var(--student-secondary));
        }
        
        .portal-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .portal-description {
            color: #7f8c8d;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .btn-portal {
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            border: none;
            width: 100%;
        }
        
        .btn-admin {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(78, 84, 200, 0.3);
            color: white;
        }
        
        .btn-student {
            background: linear-gradient(135deg, var(--student-primary), var(--student-secondary));
            color: white;
        }
        
        .btn-student:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 176, 155, 0.3);
            color: white;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .feature-item {
            text-align: center;
            padding: 20px;
        }
        
        .feature-icon {
            color: var(--primary);
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .feature-text {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .welcome-card {
                padding: 30px 20px;
            }
            
            .brand-name {
                font-size: 2rem;
            }
            
            .portal-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="welcome-card">
            <div class="logo-container">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h1 class="brand-name">NSVT®-AEC</h1>
                <p class="brand-tagline">Examination Management System</p>
            </div>
            
            <div class="portal-cards">
                <div class="portal-card admin">
                    <div class="portal-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3 class="portal-title">Admin Portal</h3>
                    <p class="portal-description">
                        Access the administrative dashboard to manage students, courses, exams, and system settings.
                    </p>
                    <a href="admin_login.php" class="btn-portal btn-admin">
                        <i class="fas fa-sign-in-alt"></i> Admin Login
                    </a>
                </div>
                
                <div class="portal-card student">
                    <div class="portal-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3 class="portal-title">Student Portal</h3>
                    <p class="portal-description">
                        Access your student dashboard to view courses, attend exams, check results, and manage your profile.
                    </p>
                    <a href="admin_login.php?type=student" class="btn-portal btn-student">
                        <i class="fas fa-sign-in-alt"></i> Student Login
                    </a>
                </div>
            </div>
            
            <div class="features">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <div class="feature-text">Online Examination</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="feature-text">Result Management</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="feature-text">Student Management</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div class="feature-text">Fee Management</div>
                </div>
            </div>
            
            <div class="footer">
                <p>&copy; 2025 NSVT®-AEC. All rights reserved. | Portal Developed & Managed by NY Enterprise</p>
                <p class="mt-2">
                    <small>
                        <i class="fas fa-shield-alt"></i> Secure Login | 
                        <i class="fas fa-mobile-alt"></i> Responsive Design | 
                        <i class="fas fa-bolt"></i> Fast & Reliable
                    </small>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.portal-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>