<?php

// Database connection
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "nsvt_aec";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Include QR Code library
require_once 'phpqrcode/qrlib.php'; // You'll need to download this library

$certificateData = null;
$error = null;
$studentId = "";
$qrCodePath = "";

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $studentId = trim($_POST["student_id"]);
    
    if (!empty($studentId)) {
        // Query to get certificate data
        $sql = "SELECT c.*, s.full_name, s.course, s.email, s.phone, 
                       er.exam_date, cr.course_name, cr.duration
                FROM certificates c
                JOIN students s ON c.student_id = s.id
                JOIN exam_requests er ON c.exam_id = er.id
                JOIN courses cr ON s.course = cr.course_name
                WHERE s.student_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $certificateData = $result->fetch_assoc();
            
            // Generate QR Code
            $qrData = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . "?verify=" . urlencode($studentId);
            $qrCodeDir = "qrcodes/";
            
            // Create directory if it doesn't exist
            if (!is_dir($qrCodeDir)) {
                mkdir($qrCodeDir, 0755, true);
            }
            
            $qrCodeFile = $qrCodeDir . 'certificate_' . $studentId . '.png';
            QRcode::png($qrData, $qrCodeFile, 'L', 8, 2);
            $qrCodePath = $qrCodeFile;
            
        } else {
            $error = "No certificate found for the provided Student ID.";
        }
        $stmt->close();
    } else {
        $error = "Please enter a Student ID.";
    }
}

// Also handle direct verification via QR code URL
if (isset($_GET['verify'])) {
    $studentId = trim($_GET['verify']);
    
    if (!empty($studentId)) {
        // Query to get certificate data
        $sql = "SELECT c.*, s.full_name, s.course, s.email, s.phone, 
                       er.exam_date, cr.course_name, cr.duration
                FROM certificates c
                JOIN students s ON c.student_id = s.id
                JOIN exam_requests er ON c.exam_id = er.id
                JOIN courses cr ON s.course = cr.course_name
                WHERE s.student_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $certificateData = $result->fetch_assoc();
            
            // Generate QR Code if not already generated
            $qrData = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . "?verify=" . urlencode($studentId);
            $qrCodeDir = "qrcodes/";
            
            if (!is_dir($qrCodeDir)) {
                mkdir($qrCodeDir, 0755, true);
            }
            
            $qrCodeFile = $qrCodeDir . 'certificate_' . $studentId . '.png';
            
            if (!file_exists($qrCodeFile)) {
                QRcode::png($qrData, $qrCodeFile, 'L', 8, 2);
            }
            
            $qrCodePath = $qrCodeFile;
        } else {
            $error = "No certificate found for the provided Student ID.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Certificate - NSVT AEC</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 30px 0;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .verification-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2a5298;
        }
        
        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5ee;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus {
            border-color: #2a5298;
            outline: none;
        }
        
        button {
            background: #2a5298;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #1e3c72;
        }
        
        .error {
            background: #ffe6e6;
            color: #d63031;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #d63031;
        }
        
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
        }
        
        .certificate-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .certificate-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #e1e5ee;
            padding-bottom: 20px;
        }
        
        .certificate-header h2 {
            color: #2a5298;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .certificate-body {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
        }
        
        .certificate-info {
            flex: 1;
            min-width: 300px;
        }
        
        .certificate-qr {
            flex: 0 0 200px;
            text-align: center;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f1f3f9;
        }
        
        .info-label {
            flex: 0 0 150px;
            font-weight: 600;
            color: #2a5298;
        }
        
        .info-value {
            flex: 1;
        }
        
        .qr-code {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            display: inline-block;
            border: 1px solid #e1e5ee;
        }
        
        .qr-code img {
            max-width: 100%;
            height: auto;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-generated {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-downloaded {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        footer {
            text-align: center;
            padding: 20px 0;
            color: #6c757d;
            font-size: 0.9rem;
            border-top: 1px solid #e1e5ee;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .certificate-body {
                flex-direction: column;
            }
            
            .certificate-qr {
                order: -1;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>NSVT AEC Certificate Verification</h1>
            <p>Verify the authenticity of certificates issued by NSVT AEC</p>
        </header>
        
        <div class="verification-form">
            <h2>Verify Certificate</h2>
            <p>Enter your Student ID to verify and view your certificate details.</p>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['verify']) && $certificateData): ?>
                <div class="success">Certificate verified successfully via QR code!</div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" value="<?php echo htmlspecialchars($studentId); ?>" placeholder="Enter your Student ID" required>
                </div>
                <button type="submit">Verify Certificate</button>
            </form>
        </div>
        
        <?php if ($certificateData): ?>
        <div class="certificate-container">
            <div class="certificate-header">
                <h2>Certificate of Completion</h2>
                <p>This certificate is proudly presented to</p>
            </div>
            
            <div class="certificate-body">
                <div class="certificate-info">
                    <div class="info-row">
                        <div class="info-label">Student Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['full_name']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Student ID:</div>
                        <div class="info-value"><?php echo htmlspecialchars($studentId); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Course:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['course_name']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Duration:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['duration']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Grade:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['grade']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Percentage:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['percentage']); ?>%</div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Marks Obtained:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['marks_obtained']); ?> / <?php echo htmlspecialchars($certificateData['total_marks']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Exam Date:</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($certificateData['exam_date'])); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Issue Date:</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($certificateData['issue_date'])); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Center Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($certificateData['center_name']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Certificate Status:</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $certificateData['status'] == 'generated' ? 'status-generated' : 'status-downloaded'; ?>">
                                <?php echo ucfirst($certificateData['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="certificate-qr">
                    <div class="qr-code">
                        <?php if ($qrCodePath && file_exists($qrCodePath)): ?>
                            <img src="<?php echo $qrCodePath; ?>" alt="QR Code for Certificate Verification">
                        <?php else: ?>
                            <div style="width: 150px; height: 150px; background: #e9ecef; display: flex; align-items: center; justify-content: center; border-radius: 8px; color: #6c757d; font-weight: 600;">
                                QR Code<br>Not Generated
                            </div>
                        <?php endif; ?>
                    </div>
                    <p style="margin-top: 10px; font-size: 0.9rem;">Scan to verify certificate</p>
                    <p style="font-size: 0.8rem; color: #6c757d; margin-top: 5px;">Contains verification link</p>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <p><strong>Certificate ID:</strong> <?php echo htmlspecialchars($certificateData['id']); ?></p>
                <p style="font-size: 0.9rem; color: #6c757d; margin-top: 10px;">
                    This certificate has been digitally verified by NSVT AEC
                </p>
            </div>
        </div>
        <?php endif; ?>
        
        <footer>
            <p>&copy; <?php echo date('Y'); ?> NSVT AEC. All rights reserved.</p>
            <p>For any queries, please contact: admin@nsvt.com</p>
        </footer>
    </div>
</body>
</html>

<?php
// Close database connection
$conn->close();
?>