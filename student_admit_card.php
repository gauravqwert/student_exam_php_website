<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student certificates
$query = "SELECT c.*, s.full_name, s.course, s.phone 
          FROM certificates c 
          JOIN students s ON c.student_id = s.id 
          WHERE c.student_id = :student_id 
          ORDER BY c.issue_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student details
$query = "SELECT s.*, ic.photo_path, ic.card_number 
          FROM students s 
          LEFT JOIN id_cards ic ON s.id = ic.student_id 
          WHERE s.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['student_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Helper function for grade colors
function getGradeColor($grade) {
    switch ($grade) {
        case 'A+': return 'success';
        case 'A': return 'primary';
        case 'B': return 'info';
        case 'C': return 'warning';
        case 'D': return 'secondary';
        default: return 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        /* Certificate Styles - Matching your uploaded design */
        .certificate {
            border: 3px solid #8B4513;
            border-radius: 15px;
            padding: 30px;
            background: linear-gradient(135deg, #f9f3e9, #e8dfca);
            color: #333;
            width: 800px;
            margin: 20px auto;
            font-family: 'Times New Roman', serif;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            min-height: 600px;
        }

        .certificate::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 2px solid #8B4513;
            border-radius: 10px;
            pointer-events: none;
        }

        .certificate-header {
            text-align: center;
            border-bottom: 3px double #8B4513;
            padding-bottom: 20px;
            margin-bottom: 30px;
            position: relative;
        }

        .certificate-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .certificate-header h2 {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .certificate-header .subtitle {
            font-size: 1rem;
            color: #7f8c8d;
            font-style: italic;
        }

        .certificate-body {
            text-align: center;
            padding: 30px 0;
        }

        .certificate-text {
            font-size: 1.3rem;
            line-height: 2;
            margin-bottom: 30px;
            text-align: center;
        }

        .student-name {
            font-size: 2rem;
            font-weight: bold;
            color: #8B4513;
            text-decoration: underline;
            margin: 20px 0;
            text-transform: uppercase;
        }

        .course-details {
            font-size: 1.4rem;
            margin: 25px 0;
            line-height: 1.6;
        }

        .marks-info {
            font-size: 1.2rem;
            margin: 20px 0;
            padding: 15px;
            background: rgba(139, 69, 19, 0.1);
            border-radius: 8px;
            border: 1px solid #8B4513;
        }

        .certificate-footer {
            border-top: 2px solid #8B4513;
            padding-top: 20px;
            margin-top: 30px;
            text-align: center;
        }

        .grade-legend {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 15px;
            font-style: italic;
        }

        .contact-info {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 10px;
        }

        .examiner-signature {
            margin-top: 40px;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 0 auto;
            padding-top: 5px;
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
        
        /* Print-specific styles */
        .print-certificate {
            border: 3px solid #000;
            border-radius: 15px;
            padding: 40px;
            background: white;
            color: black;
            font-family: 'Times New Roman', serif;
            max-width: 800px;
            margin: 20px auto;
            min-height: 700px;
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
            @page {
                margin: 0;
                size: landscape;
            }
        }

        /* Responsive design for certificate display */
        @media (max-width: 991px) {
            .certificate {
                width: 95%;
                padding: 20px;
                min-height: auto;
            }
            .certificate-header h1 {
                font-size: 2rem;
            }
            .certificate-header h2 {
                font-size: 1.5rem;
            }
            .student-name {
                font-size: 1.5rem;
            }
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            color: white;
            font-size: 1.2rem;
        }

        .btn-download {
            margin: 2px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>My Certificates</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <?php if(count($certificates) > 0): ?>
                    <div class="row">
                        <?php foreach($certificates as $cert): ?>
                        <div class="col-12 mb-4">
                            <!-- Main certificate display -->
                            <div class="certificate">
                                <div class="certificate-header">
                                    <h1>H & B</h1>
                                    <h2>COMPUTER EDUCATION</h2>
                                    <div class="subtitle">
                                        Joint Venture With NSVT. Govt. Of India, NCT - New Delhi Reg. No. 1990/4/311<br>
                                        Govt. of Gujarat Reg. No. GUJ/1755 & F/1703<br>
                                        An Autonomous Body for National Vocational Skill Development Mission
                                    </div>
                                </div>
                                
                                <div class="certificate-body">
                                    <h3 style="font-size: 2rem; margin-bottom: 30px; color: #8B4513;">Certificate</h3>
                                    
                                    <div class="certificate-text">
                                        This is to certify that Mr/Mrs/Miss <span class="student-name"><?php echo htmlspecialchars($cert['full_name']); ?></span><br>
                                        With his/her Roll No. <strong><?php echo htmlspecialchars($student['student_id']); ?></strong> having successfully passed the examination for<br>
                                        NSVT <strong><?php echo htmlspecialchars($cert['course']); ?></strong> at <strong><?php echo htmlspecialchars($cert['center_name'] ?? 'Main Center'); ?></strong> with duration of <strong><?php echo htmlspecialchars($cert['duration'] ?? '6 Months'); ?></strong>.<br>
                                        He/She has been awarded <strong><?php echo htmlspecialchars($cert['grade']); ?></strong> Grade.
                                    </div>

                                    <?php if(isset($cert['marks_obtained']) && isset($cert['total_marks'])): ?>
                                    <div class="marks-info">
                                        <strong>Marks Obtained: </strong><?php echo $cert['marks_obtained']; ?> / <?php echo $cert['total_marks']; ?><br>
                                        <strong>Percentage: </strong><?php echo number_format($cert['percentage'], 2); ?>%
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="examiner-signature">
                                        <div class="signature-line"></div>
                                        <strong>Examiner</strong>
                                    </div>
                                </div>
                                
                                <div class="certificate-footer">
                                    <div class="grade-legend">
                                        Grade LEGEND : A+ = Over 85%, A = 75% - 84%, B = 65% - 74%, C = 55% - 64%, D = 50% - 54%
                                    </div>
                                    <div class="contact-info">
                                        Visit Us at : www.lmbinfo.com | Email : hr@lnbinfo.com<br>
                                        H.O.: HRB Computer Education, 302, Kailash Sagar Complex, Above Shi Bank Nr. GII-5 17-22 ROAD Mob. 9737040893
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action buttons - SIMPLIFIED -->
                            <div class="text-center mt-3 no-print">
                                <button class="btn btn-sm btn-success btn-download" onclick="downloadCertificateImage(<?php echo $cert['id']; ?>)">
                                    <i class="fas fa-download"></i> Download Image
                                </button>
                                <button class="btn btn-sm btn-warning btn-download" onclick="downloadHighQualityImage(<?php echo $cert['id']; ?>)">
                                    <i class="fas fa-file-image"></i> High Quality
                                </button>
                                <button class="btn btn-sm btn-info btn-download" onclick="printCertificate(<?php echo $cert['id']; ?>)">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            </div>
                            
                            <!-- Certificate info -->
                            <div class="card mt-2 no-print">
                                <div class="card-body py-2">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <small><strong>Grade:</strong> 
                                                <span class="badge bg-<?php echo getGradeColor($cert['grade']); ?>">
                                                    <?php echo htmlspecialchars($cert['grade']); ?>
                                                </span>
                                            </small>
                                        </div>
                                        <div class="col-md-3">
                                            <small><strong>Percentage:</strong> <?php echo number_format($cert['percentage'], 2); ?>%</small>
                                        </div>
                                        <div class="col-md-3">
                                            <small><strong>Issued:</strong> <?php echo date('d M Y', strtotime($cert['issue_date'])); ?></small>
                                        </div>
                                        <div class="col-md-3">
                                            <small><strong>Status:</strong> 
                                                <span class="badge bg-<?php echo $cert['status'] == 'downloaded' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($cert['status']); ?>
                                                </span>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-certificate fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Certificates Available</h5>
                            <p class="text-muted">You don't have any generated certificates yet.</p>
                            <a href="student_exams.php" class="btn btn-success">
                                <i class="fas fa-calendar-check"></i> Check Exam Results
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Instructions -->
                <div class="card mt-4 no-print">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Important Information</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>This certificate is proof of your successful course completion</li>
                            <li>Keep this certificate safe for future reference</li>
                            <li>You can download multiple copies for backup</li>
                            <li>The certificate contains security features to prevent forgery</li>
                            <li>For any discrepancies, contact the administration immediately</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden printable content -->
    <div id="pdf-content" style="display: none;">
        <?php foreach($certificates as $cert): ?>
        <div id="printable-<?php echo $cert['id']; ?>" class="print-section">
            <div class="print-certificate">
                <div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 20px; margin-bottom: 30px;">
                    <h1 style="font-size: 2.5rem; font-weight: bold; color: #000; margin: 0; text-transform: uppercase;">H & B</h1>
                    <h2 style="font-size: 1.8rem; font-weight: bold; color: #333; margin: 5px 0;">COMPUTER EDUCATION</h2>
                    <div style="font-size: 1rem; color: #666; font-style: italic;">
                        Joint Venture With NSVT. Govt. Of India, NCT - New Delhi Reg. No. 1990/4/311<br>
                        Govt. of Gujarat Reg. No. GUJ/1755 & F/1703<br>
                        An Autonomous Body for National Vocational Skill Development Mission
                    </div>
                </div>
                
                <div style="text-align: center; padding: 30px 0;">
                    <h3 style="font-size: 2rem; margin-bottom: 30px; color: #000;">Certificate</h3>
                    
                    <div style="font-size: 1.3rem; line-height: 2; margin-bottom: 30px; text-align: center;">
                        This is to certify that Mr/Mrs/Miss <span style="font-size: 2rem; font-weight: bold; color: #000; text-decoration: underline; text-transform: uppercase;"><?php echo htmlspecialchars($cert['full_name']); ?></span><br>
                        With his/her Roll No. <strong><?php echo htmlspecialchars($student['student_id']); ?></strong> having successfully passed the examination for<br>
                        NSVT <strong><?php echo htmlspecialchars($cert['course']); ?></strong> at <strong><?php echo htmlspecialchars($cert['center_name'] ?? 'Main Center'); ?></strong> with duration of <strong><?php echo htmlspecialchars($cert['duration'] ?? '6 Months'); ?></strong>.<br>
                        He/She has been awarded <strong><?php echo htmlspecialchars($cert['grade']); ?></strong> Grade.
                    </div>

                    <?php if(isset($cert['marks_obtained']) && isset($cert['total_marks'])): ?>
                    <div style="font-size: 1.2rem; margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #000;">
                        <strong>Marks Obtained: </strong><?php echo $cert['marks_obtained']; ?> / <?php echo $cert['total_marks']; ?><br>
                        <strong>Percentage: </strong><?php echo number_format($cert['percentage'], 2); ?>%
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 40px; text-align: center;">
                        <div style="border-top: 1px solid #333; width: 200px; margin: 0 auto; padding-top: 5px;"></div>
                        <strong>Examiner</strong>
                    </div>
                </div>
                
                <div style="border-top: 2px solid #000; padding-top: 20px; margin-top: 30px; text-align: center;">
                    <div style="font-size: 0.9rem; color: #666; margin-top: 15px; font-style: italic;">
                        Grade LEGEND : A+ = Over 85%, A = 75% - 84%, B = 65% - 74%, C = 55% - 64%, D = 50% - 54%
                    </div>
                    <div style="font-size: 0.9rem; color: #666; margin-top: 10px;">
                         Visit Us at : www.hnbinfo.com | Email : hr@hnbinfo.com<br>
                            H.O.: H&B Computer Education, 302, Kailash Sagar Complex, Above Sbi Bank Nr. Gandhinagar sector 17-22 ROAD Mob. 9737040893
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Loading overlay -->
    <div id="loadingOverlay" class="loading-overlay" style="display: none;">
        <div class="text-center">
            <div class="spinner-border mb-3" role="status"></div>
            <div id="loadingText">Generating... Please wait</div>
        </div>
    </div>

    <!-- Include only html2canvas - REMOVED jsPDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        // Show/hide loading overlay
        function showLoading(text = 'Generating... Please wait') {
            document.getElementById('loadingText').textContent = text;
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        // Download as regular quality image
        async function downloadCertificateImage(certificateId) {
            const button = event.target;
            const originalText = button.innerHTML;
            
            showLoading('Generating certificate image...');
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;

            try {
                const certElement = document.querySelector(`.certificate`);
                
                if (!certElement) {
                    throw new Error('Certificate not found');
                }

                const canvas = await html2canvas(certElement, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#f9f3e9',
                    onclone: function(clonedDoc) {
                        // Ensure all styles are applied in the cloned document
                        const clonedCert = clonedDoc.querySelector('.certificate');
                        if (clonedCert) {
                            clonedCert.style.width = '800px';
                            clonedCert.style.margin = '0 auto';
                        }
                    }
                });

                const imageData = canvas.toDataURL('image/png', 1.0);
                const downloadLink = document.createElement('a');
                downloadLink.href = imageData;
                downloadLink.download = `certificate-${certificateId}.png`;
                
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);
                
                updateDownloadStatus(certificateId);
                showAlert('Certificate image downloaded successfully!', 'success');
                
            } catch (error) {
                console.error('Error generating image:', error);
                showAlert('Error generating certificate. Please try again.', 'error');
            } finally {
                hideLoading();
                button.innerHTML = '<i class="fas fa-download"></i> Download Image';
                button.disabled = false;
            }
        }

        // Download high-quality printable version as image
        async function downloadHighQualityImage(certificateId) {
            const button = event.target;
            const originalText = button.innerHTML;
            
            showLoading('Generating high-quality image...');
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;

            try {
                const printableElement = document.getElementById('printable-' + certificateId);
                
                if (!printableElement) {
                    throw new Error('Printable content not found');
                }

                const originalDisplay = printableElement.style.display;
                const originalPosition = printableElement.style.position;
                const originalTop = printableElement.style.top;
                const originalLeft = printableElement.style.left;
                const originalWidth = printableElement.style.width;
                
                // Prepare for capture
                printableElement.style.display = 'block';
                printableElement.style.position = 'relative';
                printableElement.style.top = 'auto';
                printableElement.style.left = 'auto';
                printableElement.style.width = '800px';

                const canvas = await html2canvas(printableElement, {
                    scale: 3,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff',
                    width: 800,
                    height: printableElement.scrollHeight,
                    scrollX: 0,
                    scrollY: 0,
                    windowWidth: 800,
                    windowHeight: printableElement.scrollHeight
                });

                // Restore original styles
                printableElement.style.display = originalDisplay;
                printableElement.style.position = originalPosition;
                printableElement.style.top = originalTop;
                printableElement.style.left = originalLeft;
                printableElement.style.width = originalWidth;

                const imageData = canvas.toDataURL('image/png', 1.0);
                const downloadLink = document.createElement('a');
                downloadLink.href = imageData;
                downloadLink.download = `certificate-${certificateId}-high-quality.png`;
                
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);
                
                updateDownloadStatus(certificateId);
                showAlert('High-quality certificate downloaded!', 'success');
                
            } catch (error) {
                console.error('Error generating HQ image:', error);
                showAlert('Error generating high-quality image. Trying regular quality...', 'warning');
                // Fallback to regular quality
                await downloadCertificateImage(certificateId);
            } finally {
                hideLoading();
                button.innerHTML = '<i class="fas fa-file-image"></i> High Quality';
                button.disabled = false;
            }
        }

        // Print function - RELIABLE
        function printCertificate(certificateId) {
            showLoading('Preparing for printing...');
            
            setTimeout(() => {
                const printableElement = document.getElementById('printable-' + certificateId);
                const printContent = printableElement.innerHTML;
                
                const printWindow = window.open('', '_blank', 'width=1000,height=800');
                
                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Certificate - NSVT®-AEC</title>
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
                                    size: landscape;
                                }
                                .print-certificate {
                                    margin: 0 !important;
                                    border: none !important;
                                    box-shadow: none !important;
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
                                }, 500);
                            };
                        <\/script>
                    </body>
                    </html>
                `);
                
                printWindow.document.close();
                hideLoading();
                updateDownloadStatus(certificateId);
                
            }, 1000);
        }

        // Update download status in database
        function updateDownloadStatus(certificateId) {
            // Simple fetch without error handling to avoid blocking the user
            fetch(`update_certificate_status.php?certificate_id=${certificateId}&ajax=1`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        console.log('Download status updated');
                    }
                })
                .catch(error => console.error('Error updating download status:', error));
        }

        // Show alert message
        function showAlert(message, type) {
            const existingAlerts = document.querySelectorAll('.custom-alert');
            existingAlerts.forEach(alert => alert.remove());
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `custom-alert alert alert-${type === 'success' ? 'success' : type === 'warning' ? 'warning' : 'danger'} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <strong>${type === 'success' ? 'Success!' : type === 'warning' ? 'Warning!' : 'Error!'}</strong> ${message}
                <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
            `;
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                if(alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 5000);
        }

        // Simple and reliable download function for all certificates
        async function downloadAllCertificates() {
            showLoading('Preparing all certificates for download...');
            
            try {
                for (const cert of <?php echo json_encode($certificates); ?>) {
                    await downloadHighQualityImage(cert.id);
                    // Wait a bit between downloads to avoid overwhelming the browser
                    await new Promise(resolve => setTimeout(resolve, 1000));
                }
                showAlert('All certificates downloaded successfully!', 'success');
            } catch (error) {
                showAlert('Error downloading some certificates. Please try individually.', 'warning');
            } finally {
                hideLoading();
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>