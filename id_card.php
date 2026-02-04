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

// Handle file upload
function uploadImage($file) {
    $target_dir = "uploads/id_card_photos/";
    
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Check if image file is a actual image
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        return ["success" => false, "error" => "File is not an image."];
    }
    
    // Check file size (5MB max)
    if ($file["size"] > 5000000) {
        return ["success" => false, "error" => "File is too large. Maximum size is 5MB."];
    }
    
    // Allow certain file formats
    $allowed_extensions = ["jpg", "jpeg", "png", "gif"];
    if(!in_array($file_extension, $allowed_extensions)) {
        return ["success" => false, "error" => "Only JPG, JPEG, PNG & GIF files are allowed."];
    }
    
    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ["success" => true, "file_path" => $target_file];
    } else {
        return ["success" => false, "error" => "Sorry, there was an error uploading your file."];
    }
}

// Generate ID card
if($_POST && isset($_POST['generate_id_card'])) {
    $student_id = $_POST['student_id'];
    $issue_date = $_POST['issue_date'];
    $expiry_date = $_POST['expiry_date'];
    
    // Handle image upload
    $photo_path = null;
    if(isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] == 0) {
        $upload_result = uploadImage($_FILES['student_photo']);
        if($upload_result['success']) {
            $photo_path = $upload_result['file_path'];
        } else {
            $_SESSION['error'] = $upload_result['error'];
            header("Location: id_card.php");
            exit();
        }
    }
    
    // Generate card number
    $card_number = 'NSVT' . date('Ymd') . str_pad($student_id, 4, '0', STR_PAD_LEFT);
    
    $query = "INSERT INTO id_cards (student_id, card_number, issue_date, expiry_date, photo_path, status) 
              VALUES (:student_id, :card_number, :issue_date, :expiry_date, :photo_path, 'active')";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':student_id' => $student_id,
        ':card_number' => $card_number,
        ':issue_date' => $issue_date,
        ':expiry_date' => $expiry_date,
        ':photo_path' => $photo_path
    ])) {
        $_SESSION['success'] = "ID Card generated successfully! Card Number: " . $card_number;
    } else {
        $_SESSION['error'] = "Failed to generate ID card!";
    }
    header("Location: id_card.php");
    exit();
}

// Update ID card status (activate/deactivate)
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if($action == 'deactivate') {
        $status = 'inactive';
        $message = "ID Card deactivated successfully!";
    } elseif($action == 'activate') {
        $status = 'active';
        $message = "ID Card activated successfully!";
    }
    
    $query = "UPDATE id_cards SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':status' => $status, ':id' => $id])) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Failed to update ID card status!";
    }
    header("Location: id_card.php");
    exit();
}

// Delete ID card
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // Get photo path to delete file
    $query = "SELECT photo_path FROM id_cards WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id]);
    $card = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete photo file if exists
    if($card && $card['photo_path'] && file_exists($card['photo_path'])) {
        unlink($card['photo_path']);
    }
    
    $query = "DELETE FROM id_cards WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "ID Card deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete ID card!";
    }
    header("Location: id_card.php");
    exit();
}

// Get ID cards
$query = "SELECT ic.*, s.full_name, s.student_id, s.course, s.phone 
          FROM id_cards ic 
          JOIN students s ON ic.student_id = s.id 
          ORDER BY ic.issue_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$id_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students for dropdown
$students = $db->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        .id-card {
            border: 2px solid #333;
            border-radius: 10px;
            padding: 20px;
            margin: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            max-width: 400px;
        }
        .id-card-header {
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

         .id-card {
            border: 2px solid #333;
            border-radius: 15px;
            padding: 20px;
            margin: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            position: relative;
        }

        .id-card-header {
            text-align: center;
            border-bottom: 2px solid white;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .student-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-size: 3rem;
            border: 3px solid white;
            overflow: hidden;
        }

        .student-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .id-card-footer {
            border-top: 1px solid rgba(255,255,255,0.3);
            padding-top: 10px;
            margin-top: 15px;
        }

        .action-buttons {
            white-space: nowrap;
            margin-top: 10px;
        }

        .card-actions {
            text-align: center;
            margin-top: 15px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .preview-image {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            margin: 10px 0;
            border: 2px solid #dee2e6;
        }
    </style>
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>ID Card Management</h3>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateIdCardModal">
                        <i class="fas fa-plus"></i> Generate ID Card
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

                <?php if(count($id_cards) > 0): ?>
                    <div class="row">
                        <?php foreach($id_cards as $card): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="id-card" id="id-card-<?php echo $card['id']; ?>">
                                <div class="id-card-header">
                                    <h4 class="mb-0">NSVT®-AEC</h4>
                                    <small>Identity Card</small>
                                </div>
                                
                                <div class="student-photo">
                                    <?php if($card['photo_path'] && file_exists($card['photo_path'])): ?>
                                        <img src="<?php echo $card['photo_path']; ?>" alt="Student Photo">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="text-center mb-3">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($card['full_name']); ?></h5>
                                    <p class="mb-1"><?php echo htmlspecialchars($card['course']); ?></p>
                                    <p class="mb-1">ID: <?php echo htmlspecialchars($card['student_id']); ?></p>
                                    <?php if($card['phone']): ?>
                                        <p class="mb-1">Phone: <?php echo htmlspecialchars($card['phone']); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="id-card-footer">
                                    <div class="row">
                                        <div class="col-6">
                                            <small>Card No: <?php echo htmlspecialchars($card['card_number']); ?></small>
                                        </div>
                                        <div class="col-6 text-end">
                                            <small>Expires: <?php echo date('M Y', strtotime($card['expiry_date'])); ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <span class="badge bg-<?php echo $card['status'] == 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($card['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="card-actions">
                                <button class="btn btn-sm btn-primary" onclick="downloadIDCard(<?php echo $card['id']; ?>)">
                                    <i class="fas fa-download"></i> Download
                                </button>
                                <button class="btn btn-sm btn-info" onclick="printIDCard(<?php echo $card['id']; ?>)">
                                    <i class="fas fa-print"></i> Print
                                </button>
                                <?php if($card['status'] == 'active'): ?>
                                    <a href="id_card.php?action=deactivate&id=<?php echo $card['id']; ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-ban"></i> Deactivate
                                    </a>
                                <?php else: ?>
                                    <a href="id_card.php?action=activate&id=<?php echo $card['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-check"></i> Activate
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteCardModal" 
                                        onclick="setDeleteId(<?php echo $card['id']; ?>, '<?php echo htmlspecialchars($card['full_name'], ENT_QUOTES); ?>')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-id-card fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No ID Cards Generated</h4>
                        <p class="text-muted">Generate your first ID card to get started.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateIdCardModal">
                            <i class="fas fa-plus"></i> Generate First ID Card
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Generate ID Card Modal -->
    <div class="modal fade" id="generateIdCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Generate ID Card</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Student</label>
                            <select name="student_id" class="form-select" required id="studentSelect">
                                <option value="">Choose Student...</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Student Photo</label>
                            <input type="file" name="student_photo" class="form-control" accept="image/*" id="studentPhoto">
                            <small class="text-muted">Recommended: Square image, max 5MB (JPG, PNG, GIF)</small>
                            <div id="imagePreview" class="mt-2"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Issue Date</label>
                            <input type="date" name="issue_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control" required min="<?php echo date('Y-m-d', strtotime('+1 month')); ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="generate_id_card" class="btn btn-primary">Generate ID Card</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete ID card for: <strong id="deleteStudentName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone and will permanently delete the ID card.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete ID Card</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        // Image preview functionality
        document.getElementById('studentPhoto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="preview-image" alt="Preview">`;
                }
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        });

        // Download ID Card as PNG
        function downloadIDCard(cardId) {
            const element = document.getElementById('id-card-' + cardId);
            html2canvas(element).then(canvas => {
                const link = document.createElement('a');
                link.download = 'id-card-' + cardId + '.png';
                link.href = canvas.toDataURL();
                link.click();
            });
        }

        // Print ID Card
        function printIDCard(cardId) {
            const element = document.getElementById('id-card-' + cardId);
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Print ID Card</title>
                        <style>
                            body { margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
                            .id-card { transform: scale(1.2); }
                        </style>
                    </head>
                    <body>
                        ${element.outerHTML}
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
            printWindow.close();
        }

        // Set delete confirmation
        function setDeleteId(id, studentName) {
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteConfirmBtn').href = 'id_card.php?delete_id=' + id;
        }

        // Auto-show modal if there's an error
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('generateIdCardModal'));
                modal.show();
            });
        <?php endif; ?>

        // Set default expiry date to 1 year from now
        document.addEventListener('DOMContentLoaded', function() {
            const oneYearLater = new Date();
            oneYearLater.setFullYear(oneYearLater.getFullYear() + 1);
            document.querySelector('input[name="expiry_date"]').value = oneYearLater.toISOString().split('T')[0];
        });
    </script>
</body>
</html>