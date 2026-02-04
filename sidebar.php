<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="col-md-3 col-lg-2 sidebar p-3">
    <div class="text-center mb-4">
        <h4>NSVT®-AEC</h4>
        <p class="mb-0">Admin Panel</p>
    </div>
    
    <nav class="nav flex-column">
        <a href="admin_dashboard.php" class="<?php echo $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="registered_students.php" class="<?php echo $current_page == 'registered_students.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Registered Students
        </a>
        <a href="internal_marks.php" class="<?php echo $current_page == 'internal_marks.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> Internal Marks
        </a>
        <a href="send_exam_request.php" class="<?php echo $current_page == 'send_exam_request.php' ? 'active' : ''; ?>">
            <i class="fas fa-paper-plane"></i> Send Exam Request
        </a>
        <a href="dispatched_items.php" class="<?php echo $current_page == 'dispatched_items.php' ? 'active' : ''; ?>">
            <i class="fas fa-shipping-fast"></i> Dispatched Items
        </a>
        <a href="online_payments.php" class="<?php echo $current_page == 'online_payments.php' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i> Online Payments
        </a>
        <a href="ledger.php" class="<?php echo $current_page == 'ledger.php' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i> Ledger
        </a>
        <a href="id_card.php" class="<?php echo $current_page == 'id_card.php' ? 'active' : ''; ?>">
            <i class="fas fa-id-card"></i> ID-Card
        </a>
        <a href="course_details.php" class="<?php echo $current_page == 'course_details.php' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i> Course Details
        </a>
        <a href="notice.php" class="<?php echo $current_page == 'notice.php' ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn"></i> Notice
        </a>
        <a href="news_events.php" class="<?php echo $current_page == 'news_events.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> News & Events
        </a>
        <a href="attendance_sheet.php" class="<?php echo $current_page == 'attendance_sheet.php' ? 'active' : ''; ?>">
            <i class="fas fa-clipboard-list"></i> Attendance Sheet
        </a>
        <a href="download_admit_card.php" class="<?php echo $current_page == 'download_admit_card.php' ? 'active' : ''; ?>">
            <i class="fas fa-download"></i> Download Admit Card
        </a>
        <a href="change_password.php" class="<?php echo $current_page == 'change_password.php' ? 'active' : ''; ?>">
            <i class="fas fa-key"></i> Change Password
        </a>
        <a href="logout.php" class="mt-4">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>