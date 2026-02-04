<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student admit cards - CORRECTED QUERY
$query = "SELECT ac.*, er.exam_date, c.course_name 
          FROM admit_cards ac 
          JOIN exam_requests er ON ac.exam_id = er.id 
          JOIN courses c ON er.course_id = c.id 
          WHERE ac.student_id = :student_id 
          ORDER BY ac.issue_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$admit_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student details with photo from id_cards table - FIXED TABLE NAME
$query = "SELECT s.*, ic.photo_path, ic.card_number 
          FROM students s 
          LEFT JOIN id_cards ic ON s.id = ic.student_id 
          WHERE s.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['student_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Function to check if file exists and return correct path
function getPhotoPath($photo_path) {
    if (empty($photo_path)) {
        return null;
    }
    
    // Remove any directory traversal attempts for security
    $photo_path = basename($photo_path);
    
    $possible_paths = [
        'uploads/id_card_photos/' . $photo_path,
        './uploads/id_card_photos/' . $photo_path,
        '../uploads/id_card_photos/' . $photo_path,
        'upload/id_card_photos/' . $photo_path,
        './upload/id_card_photos/' . $photo_path,
        '../upload/id_card_photos/' . $photo_path,
        $photo_path // In case it's already a full path
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path) && is_file($path)) {
            return $path;
        }
    }
    
    return null;
}

// Get the actual photo path
$actual_photo_path = getPhotoPath($student['photo_path'] ?? '');

// Debug information (you can remove this after testing)
if ($actual_photo_path) {
    error_log("Photo found: " . $actual_photo_path);
} else {
    error_log("Photo not found. Original path: " . ($student['photo_path'] ?? 'No path'));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admit Card - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        .admit-card {
            border: 2px solid #333;
            border-radius: 10px;
            padding: 20px;
            margin: 10px;
            background: linear-gradient(135deg, #00b09b, #96c93d);
            color: white;
            max-width: 400px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .admit-card-header {
            text-align: center;
            border-bottom: 2px solid white;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .student-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: white;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #00b09b;
            font-size: 2rem;
            border: 3px solid white;
            overflow: hidden;
        }
        .student-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .no-print {
            display: block;
        }
        .custom-alert {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body * {
                visibility: hidden;
            }
            .print-section, .print-section * {
                visibility: visible;
            }
            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
        
        /* Print-specific styles */
        .print-admit-card {
            border: 2px solid #000;
            border-radius: 10px;
            padding: 30px;
            max-width: 500px;
            margin: 20px auto;
            background: white;
            color: black;
            font-family: Arial, sans-serif;
        }
        .print-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #f8f9fa;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
            font-size: 2.5rem;
            border: 3px solid #000;
            overflow: hidden;
        }
        .print-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Admit Cards</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

         <?php if(count($admit_cards) > 0): ?>
                    <div class="row">
                        <?php foreach($admit_cards as $card): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <!-- Main admit card display -->
                            <div class="admit-card">
                                <div class="admit-card-header">
                                    <h4 class="mb-0">NSVT®-AEC</h4>
                                    <small>Examination Hall Ticket</small>
                                </div>
                                
                                <div class="student-photo">
                                    <?php if($actual_photo_path): ?>
                                        <img src="<?php echo htmlspecialchars($actual_photo_path); ?>" alt="Student Photo" 
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <i class="fas fa-user-graduate" style="display: none;"></i>
                                    <?php else: ?>
                                        <i class="fas fa-user-graduate"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="text-center mb-3">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($student['full_name']); ?></h5>
                                    <p class="mb-1"><?php echo htmlspecialchars($card['course_name']); ?></p>
                                    <p class="mb-1">ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                                    <?php if(!empty($student['card_number'])): ?>
                                        <p class="mb-1">Card: <?php echo htmlspecialchars($student['card_number']); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <p class="mb-1"><strong>Exam Date:</strong> <?php echo date('d M Y', strtotime($card['exam_date'])); ?></p>
                                    <p class="mb-1"><strong>Time:</strong> 
                                        <?php 
                                        if(isset($card['exam_time']) && !empty($card['exam_time'])) {
                                            echo date('h:i A', strtotime($card['exam_time']));
                                        } else {
                                            echo '10:00 AM';
                                        }
                                        ?>
                                    </p>
                                    <p class="mb-1"><strong>Venue:</strong> 
                                        <?php 
                                        if(isset($card['exam_venue']) && !empty($card['exam_venue'])) {
                                            echo htmlspecialchars($card['exam_venue']);
                                        } else {
                                            echo 'Main Campus';
                                        }
                                        ?>
                                    </p>
                                    <p class="mb-0"><strong>Admit Card ID:</strong> AC-<?php echo str_pad($card['id'], 6, '0', STR_PAD_LEFT); ?></p>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <span class="badge bg-<?php 
                                        echo (isset($card['status']) && $card['status'] == 'downloaded') ? 'success' : 'warning';
                                    ?>">
                                        <?php echo isset($card['status']) ? ucfirst($card['status']) : 'Generated'; ?>
                                    </span>
                                </div>
                            </div>
                            
                           <!-- Action buttons -->
                        <div class="text-center mt-2 no-print">
                            <button class="btn btn-sm btn-success" onclick="downloadAdmitCard(<?php echo $card['id']; ?>)">
                                <i class="fas fa-download"></i> Download Image
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="downloadHighQualityImage(<?php echo $card['id']; ?>)">
                                <i class="fas fa-file-image"></i> HQ Image
                            </button>
                            <button class="btn btn-sm btn-info" onclick="printAdmitCard(<?php echo $card['id']; ?>)">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-id-card fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Admit Cards Available</h5>
                            <p class="text-muted">You don't have any generated admit cards yet.</p>
                            <a href="student_exams.php" class="btn btn-success">
                                <i class="fas fa-calendar-check"></i> Check Exam Schedule
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Instructions -->
                <div class="card mt-4 no-print">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Important Instructions</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>Carry this admit card to the examination center</li>
                            <li>Bring a valid photo ID proof (Aadhar Card, Driving License, etc.)</li>
                            <li>Reach the examination center 30 minutes before the scheduled time</li>
                            <li>Without admit card, you will not be allowed to appear for the exam</li>
                            <li>Preserve this admit card until the completion of the course</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden printable content for PDF generation -->
    <div id="pdf-content" style="display: none;">
        <?php foreach($admit_cards as $card): ?>
        <div id="printable-<?php echo $card['id']; ?>" class="print-section">
            <div class="print-admit-card">
                <div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px;">
                    <h2 style="margin: 0; color: #000;">NSVT®-AEC</h2>
                    <h4 style="margin: 5px 0 0 0; color: #333;">Examination Hall Ticket</h4>
                </div>
                
                <div class="print-photo">
                    <?php if($actual_photo_path): ?>
                        <img src="<?php echo htmlspecialchars($actual_photo_path); ?>" alt="Student Photo" 
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <i class="fas fa-user-graduate" style="display: none;"></i>
                    <?php else: ?>
                        <i class="fas fa-user-graduate"></i>
                    <?php endif; ?>
                </div>
                
                <div style="text-align: center; margin-bottom: 20px;">
                    <h3 style="margin: 0 0 5px 0; color: #000;"><?php echo htmlspecialchars($student['full_name']); ?></h3>
                    <p style="margin: 2px 0; font-size: 16px;"><strong>Course:</strong> <?php echo htmlspecialchars($card['course_name']); ?></p>
                    <p style="margin: 2px 0; font-size: 16px;"><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
                    <?php if(!empty($student['card_number'])): ?>
                        <p style="margin: 2px 0; font-size: 16px;"><strong>Card No:</strong> <?php echo htmlspecialchars($student['card_number']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div style="margin-bottom: 20px; font-size: 16px;">
                    <p style="margin: 8px 0;"><strong>Exam Date:</strong> <?php echo date('d M Y', strtotime($card['exam_date'])); ?></p>
                    <p style="margin: 8px 0;"><strong>Time:</strong> 
                        <?php 
                        if(isset($card['exam_time']) && !empty($card['exam_time'])) {
                            echo date('h:i A', strtotime($card['exam_time']));
                        } else {
                            echo '10:00 AM';
                        }
                        ?>
                    </p>
                    <p style="margin: 8px 0;"><strong>Venue:</strong> 
                        <?php 
                        if(isset($card['exam_venue']) && !empty($card['exam_venue'])) {
                            echo htmlspecialchars($card['exam_venue']);
                        } else {
                            echo 'Main Campus';
                        }
                        ?>
                    </p>
                    <p style="margin: 8px 0;"><strong>Admit Card ID:</strong> AC-<?php echo str_pad($card['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>
                
                <div style="text-align: center; margin-top: 25px; padding-top: 15px; border-top: 1px solid #000;">
                    <p style="margin: 5px 0; font-size: 14px;"><strong>Authorized Signature:</strong></p>
                    <div style="border-bottom: 1px solid #000; width: 200px; margin: 0 auto 10px;"></div>
                    <p style="margin: 5px 0; font-size: 12px; font-style: italic;">This is an electronically generated admit card. No signature required.</p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Include html2canvas library for image capture -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        // Download as Image function - SIMPLE AND RELIABLE
        async function downloadAdmitCard(cardId) {
            const button = event.target;
            const originalText = button.innerHTML;
            
            // Show loading state
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating Image...';
            button.disabled = true;

            try {
                // Get the admit card element
                const cardElement = document.querySelector(`.admit-card`);
                
                if (!cardElement) {
                    throw new Error('Admit card not found');
                }

                // Use html2canvas to capture the admit card
                const canvas = await html2canvas(cardElement, {
                    scale: 2, // Higher quality
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff',
                    width: cardElement.offsetWidth,
                    height: cardElement.offsetHeight
                });

                // Convert canvas to image data URL
                const imageData = canvas.toDataURL('image/png', 1.0);
                
                // Create download link
                const downloadLink = document.createElement('a');
                downloadLink.href = imageData;
                downloadLink.download = `admit-card-${cardId}-${Date.now()}.png`;
                
                // Trigger download
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);
                
                // Show success message
                showAlert('Admit card image downloaded successfully!', 'success');
                
            } catch (error) {
                console.error('Error generating image:', error);
                showAlert('Error generating image. Please try again.', 'error');
            } finally {
                // Restore button
                button.innerHTML = '<i class="fas fa-download"></i> Download Image';
                button.disabled = false;
            }
        }

        // Alternative: Download high-quality printable version as image
        async function downloadHighQualityImage(cardId) {
            const button = event.target;
            const originalText = button.innerHTML;
            
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating HQ Image...';
            button.disabled = true;

            try {
                // Get the printable version for higher quality
                const printableElement = document.getElementById('printable-' + cardId);
                
                if (!printableElement) {
                    throw new Error('Printable content not found');
                }

                // Show the printable element temporarily
                const originalDisplay = printableElement.style.display;
                printableElement.style.display = 'block';

                // Capture with higher quality
                const canvas = await html2canvas(printableElement, {
                    scale: 3, // Very high quality
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff'
                });

                // Hide the printable element again
                printableElement.style.display = originalDisplay;

                // Convert to image and download
                const imageData = canvas.toDataURL('image/png', 1.0);
                const downloadLink = document.createElement('a');
                downloadLink.href = imageData;
                downloadLink.download = `admit-card-${cardId}-hq.png`;
                
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);
                
                showAlert('High-quality admit card downloaded!', 'success');
                
            } catch (error) {
                console.error('Error generating HQ image:', error);
                // Fallback to regular image download
                await downloadAdmitCard(cardId);
            } finally {
                button.innerHTML = '<i class="fas fa-download"></i> Download Image';
                button.disabled = false;
            }
        }

        // Print function - KEEP THIS AS IS
        function printAdmitCard(cardId) {
            const printableElement = document.getElementById('printable-' + cardId);
            const printContent = printableElement.innerHTML;
            
            // Create a new window for printing
            const printWindow = window.open('', '_blank', 'width=800,height=600');
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Admit Card - NSVT®-AEC</title>
                    <style>
                        body { 
                            margin: 0; 
                            padding: 20px; 
                            background: white;
                            font-family: Arial, sans-serif;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            min-height: 100vh;
                        }
                        @media print {
                            body { 
                                margin: 0; 
                                padding: 0;
                            }
                            @page {
                                margin: 0;
                            }
                        }
                    </style>
                </head>
                <body>
                    ${printContent}
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(() => {
                                window.close();
                            }, 1000);
                        };
                    <\/script>
                </body>
                </html>
            `);
            
            printWindow.document.close();
        }

        // Show alert message
        function showAlert(message, type) {
            // Remove any existing alerts
            const existingAlerts = document.querySelectorAll('.custom-alert');
            existingAlerts.forEach(alert => alert.remove());
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `custom-alert alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <strong>${type === 'success' ? 'Success!' : 'Error!'}</strong> ${message}
                <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
            `;
            document.body.appendChild(alertDiv);
            
            // Auto remove after 4 seconds
            setTimeout(() => {
                if(alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 4000);
        }

        // Add double download options - Optional: You can add this for better user experience
        function showDownloadOptions(cardId) {
            const optionDiv = document.createElement('div');
            optionDiv.className = 'custom-alert alert alert-info';
            optionDiv.innerHTML = `
                <h6>Choose Download Option:</h6>
                <button class="btn btn-sm btn-success me-2" onclick="downloadAdmitCard(${cardId}); this.parentElement.parentElement.remove()">
                    <i class="fas fa-image"></i> Regular Quality
                </button>
                <button class="btn btn-sm btn-warning" onclick="downloadHighQualityImage(${cardId}); this.parentElement.parentElement.remove()">
                    <i class="fas fa-file-image"></i> High Quality
                </button>
                <button class="btn btn-sm btn-secondary mt-2" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            `;
            document.body.appendChild(optionDiv);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>