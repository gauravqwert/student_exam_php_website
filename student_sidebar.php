<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Student Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h4>NSVT®-AEC</h4>
        <p class="mb-0">Student Portal</p>
    </div>
    
    <nav class="nav flex-column">
        <a href="student_dashboard.php" class="<?php echo $current_page == 'student_dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i> <span class="menu-text">Dashboard</span>
        </a>
        <a href="student_profile.php" class="<?php echo $current_page == 'student_profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> <span class="menu-text">My Profile</span>
        </a>
        <a href="student_courses.php" class="<?php echo $current_page == 'student_courses.php' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i> <span class="menu-text">My Courses</span>
        </a>
        <a href="student_attendance.php" class="<?php echo $current_page == 'student_attendance.php' ? 'active' : ''; ?>">
            <i class="fas fa-clipboard-list"></i> <span class="menu-text">Attendance</span>
        </a>
        <a href="student_marks.php" class="<?php echo $current_page == 'student_marks.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> <span class="menu-text">Internal Marks</span>
        </a>
        <a href="student_exams.php" class="<?php echo $current_page == 'student_exams.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i> <span class="menu-text">Exams</span>
        </a>
        <a href="student_admit_card.php" class="<?php echo $current_page == 'student_admit_card.php' ? 'active' : ''; ?>">
            <i class="fas fa-id-card"></i> <span class="menu-text">Admit Card</span>
        </a>
        <a href="student_payments.php" class="<?php echo $current_page == 'student_payments.php' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i> <span class="menu-text">Payments</span>
        </a>
        <a href="student_notices.php" class="<?php echo $current_page == 'student_notices.php' ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn"></i> <span class="menu-text">Notices</span>
        </a>
        <a href="student_events.php" class="<?php echo $current_page == 'student_events.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> <span class="menu-text">Events</span>
        </a>
        <a href="student_messages.php" class="<?php echo $current_page == 'student_messages.php' ? 'active' : ''; ?>">
            <i class="fas fa-envelope"></i> <span class="menu-text">Messages</span>
        </a>
        <a href="student_change_password.php" class="<?php echo $current_page == 'student_change_password.php' ? 'active' : ''; ?>">
            <i class="fas fa-key"></i> <span class="menu-text">Change Password</span>
        </a>
        <a href="logout.php" class="mt-4">
            <i class="fas fa-sign-out-alt"></i> <span class="menu-text">Logout</span>
        </a>
    </nav>
</div>