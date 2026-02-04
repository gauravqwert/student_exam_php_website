<?php
// ALWAYS start with this
require_once 'config/session.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle download status update
if(isset($_GET['download_id'])) {
    $id = $_GET['download_id'];
    
    $query = "UPDATE admit_cards SET status = 'downloaded', download_date = NOW() WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        // Return JSON response for AJAX calls
        if(isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit();
        }
        $_SESSION['success'] = "Admit card downloaded successfully!";
    } else {
        if(isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
            exit();
        }
        $_SESSION['error'] = "Failed to update download status!";
    }
    header("Location: download_admit_card.php");
    exit();
}

// Get admit cards
$query = "SELECT ac.*, s.full_name, s.student_id, s.course, s.phone, er.exam_date 
          FROM admit_cards ac 
          JOIN students s ON ac.student_id = s.id 
          JOIN exam_requests er ON ac.exam_id = er.id 
          ORDER BY ac.issue_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$admit_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students with approved exam requests for dropdown
$students = $db->query("SELECT s.*, er.id as exam_request_id, er.exam_date 
                       FROM students s 
                       JOIN exam_requests er ON s.id = er.student_id 
                       WHERE er.status = 'approved'")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Admit Card - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        :root {
            --primary: #4e54c8;
            --secondary: #8f94fb;
            --accent: #ff6b6b;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        /* Sidebar Styles with Scroll */
        .sidebar {
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
            color: white;
            height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            z-index: 1000;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
        }

        .sidebar-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            background: rgba(0,0,0,0.1);
            flex-shrink: 0;
        }

        .sidebar-header h4 {
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 1.4rem;
        }

        .sidebar-header p {
            opacity: 0.9;
            margin-bottom: 0;
            font-size: 0.9rem;
        }

        .sidebar-menu {
            padding: 20px 0;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-menu a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 25px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
            border-left: 4px solid white;
            transform: translateX(5px);
        }

        .sidebar-menu i {
            width: 25px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .menu-text {
            flex: 1;
        }

        /* Custom scrollbar for sidebar */
        .sidebar-menu::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Firefox scrollbar */
        .sidebar-menu {
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.3) rgba(255,255,255,0.1);
        }

        /* Responsive design */
        @media (max-width: 991.98px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar .menu-text {
                display: none;
            }
            
            .sidebar-header h4,
            .sidebar-header p {
                display: none;
            }
            
            .sidebar-header {
                padding: 20px 10px;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px 10px;
                margin: 5px 10px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.2rem;
                width: auto;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 767.98px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            
            .sidebar-menu {
                overflow-y: visible;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar .menu-text {
                display: flex;
            }
            
            .sidebar-header h4,
            .sidebar-header p {
                display: block;
            }
        }

.action-buttons {
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .status-badge {
            min-width: 120px;
            display: inline-block;
            text-align: center;
        }

        /* Admit Card Styles */
        .admit-card {
            border: 2px solid #333;
            border-radius: 10px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            width: 400px;
            margin: 20px auto;
            font-family: Arial, sans-serif;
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
            color: #667eea;
            font-size: 2rem;
        }

        .admit-card-body {
            text-align: center;
        }

        .admit-card-footer {
            border-top: 1px solid rgba(255,255,255,0.3);
            padding-top: 10px;
            margin-top: 15px;
            font-size: 0.9rem;
        }

        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            #printable-admit-card,
            #printable-admit-card * {
                visibility: visible;
            }
            #printable-admit-card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none;
                box-shadow: none;
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
        }

        /* Hidden template for dynamic generation */
        #admit-card-template {
            display: none;
        }
     </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Download Admit Card</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateAdmitCardModal">
                        <i class="fas fa-plus"></i> Generate Admit Card
                    </button>
                </div>

                <!-- Display Messages -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Generated Admit Cards</h5>
                        <span class="badge bg-light text-dark">
                            Total: <?php echo count($admit_cards); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if(count($admit_cards) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Exam Date</th>
                                            <th>Issue Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($admit_cards as $card): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($card['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($card['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($card['course']); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($card['exam_date'])); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($card['issue_date'])); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php echo $card['status'] == 'downloaded' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($card['status']); ?>
                                                    <?php if($card['status'] == 'downloaded' && $card['download_date']): ?>
                                                        <br>
                                                        <small><?php echo date('d-M-Y', strtotime($card['download_date'])); ?></small>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-primary" onclick="downloadAdmitCard(<?php echo $card['id']; ?>)">
                                                    <i class="fas fa-download"></i> Download
                                                </button>
                                                <button class="btn btn-sm btn-info" onclick="printAdmitCard(<?php echo $card['id']; ?>)">
                                                    <i class="fas fa-print"></i> Print
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-id-card fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Admit Cards Generated</h4>
                                <p class="text-muted">Generate your first admit card to get started.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateAdmitCardModal">
                                    <i class="fas fa-plus"></i> Generate First Admit Card
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Admit Card Template -->
    <div id="admit-card-template" style="display: none;">
        <div class="admit-card">
            <div class="admit-card-header">
                <h3 class="mb-0">NSVT®-AEC</h3>
                <p class="mb-0">ADMIT CARD</p>
                <small>Exam Hall Ticket</small>
            </div>
            
            <div class="student-photo">
                <i class="fas fa-user"></i>
            </div>
            
            <div class="admit-card-body">
                <h4 id="card-student-name">Student Name</h4>
                <p><strong>Student ID:</strong> <span id="card-student-id">STU001</span></p>
                <p><strong>Course:</strong> <span id="card-course">Computer Science</span></p>
                <p><strong>Phone:</strong> <span id="card-phone">9876543210</span></p>
                
                <div class="mt-3">
                    <h5>Exam Details</h5>
                    <p><strong>Date:</strong> <span id="card-exam-date">01-Jan-2024</span></p>
                    <p><strong>Venue:</strong> <span id="card-venue">Main Campus</span></p>
                    <p><strong>Time:</strong> <span id="card-time">10:00 AM</span></p>
                </div>
            </div>
            
            <div class="admit-card-footer">
                <div class="row">
                    <div class="col-6">
                        <small>Card No: <span id="card-number">NSVT2024001</span></small>
                    </div>
                    <div class="col-6 text-end">
                        <small>Issued: <span id="card-issue-date">01-Jan-2024</span></small>
                    </div>
                </div>
                <div class="text-center mt-2">
                    <small><strong>Important:</strong> Bring this admit card and valid ID proof to the exam center.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Printable Area (hidden by default) -->
    <div id="printable-admit-card" style="display: none;"></div>

    <!-- Generate Admit Card Modal -->
    <div class="modal fade" id="generateAdmitCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Generate Admit Card</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="generate_admit_card.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Student</label>
                            <select name="student_id" class="form-select" required id="studentSelect">
                                <option value="">Choose Student...</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" data-exam-id="<?php echo $student['exam_request_id']; ?>">
                                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name'] . ' (Exam: ' . date('d-M-Y', strtotime($student['exam_date'])) . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Exam Venue</label>
                            <input type="text" name="exam_venue" class="form-control" placeholder="Enter exam venue" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Exam Time</label>
                            <input type="time" name="exam_time" class="form-control" required>
                        </div>
                        <input type="hidden" name="exam_id" id="exam_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Generate Admit Card</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        // Card data storage
        const admitCardsData = <?php echo json_encode($admit_cards); ?>;

        // Update exam_id when student is selected
        document.getElementById('studentSelect').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            var examId = selectedOption.getAttribute('data-exam-id');
            document.getElementById('exam_id').value = examId;
        });

        // Create admit card HTML for a specific card ID
        function createAdmitCardHTML(cardId) {
            const cardData = admitCardsData.find(card => card.id == cardId);
            if (!cardData) return '';

            return `
                <div class="admit-card">
                    <div class="admit-card-header">
                        <h3 class="mb-0">NSVT®-AEC</h3>
                        <p class="mb-0">ADMIT CARD</p>
                        <small>Exam Hall Ticket</small>
                    </div>
                    
                    <div class="student-photo">
                        <i class="fas fa-user"></i>
                    </div>
                    
                    <div class="admit-card-body">
                        <h4>${cardData.full_name}</h4>
                        <p><strong>Student ID:</strong> ${cardData.student_id}</p>
                        <p><strong>Course:</strong> ${cardData.course}</p>
                        ${cardData.phone ? `<p><strong>Phone:</strong> ${cardData.phone}</p>` : ''}
                        
                        <div class="mt-3">
                            <h5>Exam Details</h5>
                            <p><strong>Date:</strong> ${new Date(cardData.exam_date).toLocaleDateString('en-IN', {day: '2-digit', month: 'short', year: 'numeric'})}</p>
                            ${cardData.exam_venue ? `<p><strong>Venue:</strong> ${cardData.exam_venue}</p>` : ''}
                            ${cardData.exam_time ? `<p><strong>Time:</strong> ${formatTime(cardData.exam_time)}</p>` : ''}
                        </div>
                    </div>
                    
                    <div class="admit-card-footer">
                        <div class="row">
                            <div class="col-6">
                                <small>Card No: ${cardData.card_number || 'N/A'}</small>
                            </div>
                            <div class="col-6 text-end">
                                <small>Issued: ${new Date(cardData.issue_date).toLocaleDateString('en-IN', {day: '2-digit', month: 'short', year: 'numeric'})}</small>
                            </div>
                        </div>
                        <div class="text-center mt-2">
                            <small><strong>Important:</strong> Bring this admit card and valid ID proof to the exam center.</small>
                        </div>
                    </div>
                </div>
            `;
        }

        // Format time to 12-hour format
        function formatTime(timeString) {
            const [hours, minutes] = timeString.split(':');
            const hour = parseInt(hours);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const formattedHour = hour % 12 || 12;
            return `${formattedHour}:${minutes} ${ampm}`;
        }

        // Download Admit Card as PDF
        function downloadAdmitCard(cardId) {
            const cardHTML = createAdmitCardHTML(cardId);
            const printableArea = document.getElementById('printable-admit-card');
            printableArea.innerHTML = cardHTML;
            printableArea.style.display = 'block';

            html2canvas(printableArea, {
                scale: 3, // Higher scale for better quality
                useCORS: true,
                logging: false,
                backgroundColor: '#667eea'
            }).then(canvas => {
                printableArea.style.display = 'none';

                // Convert canvas to PDF
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('p', 'mm', 'a4');
                const imgData = canvas.toDataURL('image/png', 1.0);
                const imgWidth = 210; // A4 width in mm
                const imgHeight = canvas.height * imgWidth / canvas.width;

                // Add image to PDF
                doc.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                
                // Save PDF
                doc.save(`admit-card-${cardId}-${admitCardsData.find(card => card.id == cardId).student_id}.pdf`);
                
                // Update download status
                updateDownloadStatus(cardId);
            }).catch(error => {
                console.error('Error generating PDF:', error);
                alert('Error generating PDF. Please try again.');
                printableArea.style.display = 'none';
            });
        }

        // Print Admit Card
        function printAdmitCard(cardId) {
            const cardHTML = createAdmitCardHTML(cardId);
            const printableArea = document.getElementById('printable-admit-card');
            printableArea.innerHTML = cardHTML;
            printableArea.style.display = 'block';

            // Wait a moment for the content to render
            setTimeout(() => {
                window.print();
                
                // Hide the printable area after printing
                setTimeout(() => {
                    printableArea.style.display = 'none';
                    printableArea.innerHTML = '';
                }, 100);
                
                // Update download status
                updateDownloadStatus(cardId);
            }, 500);
        }

        // Update download status in database
        function updateDownloadStatus(cardId) {
            fetch(`download_admit_card.php?download_id=${cardId}&ajax=1`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        // Reload the page to update the status badge
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    }
                })
                .catch(error => console.error('Error updating download status:', error));
        }

        // Auto-show modal if there's an error
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('generateAdmitCardModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
    
</body>
</html>