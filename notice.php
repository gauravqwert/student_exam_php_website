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

// Add notice
if($_POST && isset($_POST['add_notice'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $publish_date = $_POST['publish_date'];
    $expiry_date = $_POST['expiry_date'] ?: null;
    $status = $_POST['status'];
    
    $query = "INSERT INTO notices (title, content, publish_date, expiry_date, status) 
              VALUES (:title, :content, :publish_date, :expiry_date, :status)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':title' => $title,
        ':content' => $content,
        ':publish_date' => $publish_date,
        ':expiry_date' => $expiry_date,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "Notice added successfully!";
    } else {
        $_SESSION['error'] = "Failed to add notice!";
    }
    header("Location: notice.php");
    exit();
}

// Update notice
if($_POST && isset($_POST['update_notice'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $publish_date = $_POST['publish_date'];
    $expiry_date = $_POST['expiry_date'] ?: null;
    $status = $_POST['status'];
    
    $query = "UPDATE notices SET title = :title, content = :content, publish_date = :publish_date, 
              expiry_date = :expiry_date, status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':title' => $title,
        ':content' => $content,
        ':publish_date' => $publish_date,
        ':expiry_date' => $expiry_date,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "Notice updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update notice!";
    }
    header("Location: notice.php");
    exit();
}

// Delete notice
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM notices WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Notice deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete notice!";
    }
    header("Location: notice.php");
    exit();
}

// Publish/Unpublish notice
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if($action == 'publish') {
        $status = 'active';
        $message = "Notice published successfully!";
    } elseif($action == 'unpublish') {
        $status = 'inactive';
        $message = "Notice unpublished successfully!";
    }
    
    $query = "UPDATE notices SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':status' => $status, ':id' => $id])) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Failed to update notice status!";
    }
    header("Location: notice.php");
    exit();
}

// Get notices
$notices = $db->query("SELECT * FROM notices ORDER BY publish_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notice - NSVT®-AEC</title>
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
        .notice-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .notice-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .action-buttons {
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .status-badge {
            min-width: 80px;
            display: inline-block;
            text-align: center;
        }

        .urgent-notice {
            border-left: 4px solid #dc3545 !important;
        }

        .expired-notice {
            opacity: 0.7;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Notice Board</h3>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNoticeModal">
                        <i class="fas fa-plus"></i> Add Notice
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

                <?php if(count($notices) > 0): ?>
                    <div class="row">
                        <?php foreach($notices as $notice): 
                            $is_expired = $notice['expiry_date'] && strtotime($notice['expiry_date']) < time();
                            $is_urgent = strtotime($notice['publish_date']) >= strtotime('-3 days');
                        ?>
                        <div class="col-md-6 mb-4">
                            <div class="card h-100 notice-card <?php echo $is_expired ? 'expired-notice' : ''; ?> <?php echo $is_urgent ? 'urgent-notice' : ''; ?>">
                                <div class="card-header bg-<?php echo $notice['status'] == 'active' ? 'primary' : 'secondary'; ?> text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                    <?php if($is_urgent): ?>
                                        <span class="badge bg-danger">URGENT</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($notice['content'])); ?></p>
                                </div>
                                <div class="card-footer">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i>
                                                Published: <?php echo date('d-M-Y', strtotime($notice['publish_date'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-6 text-end">
                                            <span class="badge status-badge bg-<?php 
                                                echo $notice['status'] == 'active' ? 'success' : 
                                                    ($is_expired ? 'danger' : 'secondary'); 
                                            ?>">
                                                <?php echo $is_expired ? 'Expired' : ucfirst($notice['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if($notice['expiry_date']): ?>
                                        <div class="row mt-1">
                                            <div class="col-12">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i>
                                                    Expires: <?php echo date('d-M-Y', strtotime($notice['expiry_date'])); ?>
                                                    <?php if($is_expired): ?>
                                                        <span class="text-danger">(Expired)</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <div class="btn-group w-100 action-buttons">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editNoticeModal" 
                                                onclick="editNotice(
                                                    '<?php echo $notice['id']; ?>',
                                                    '<?php echo htmlspecialchars($notice['title'], ENT_QUOTES); ?>',
                                                    `<?php echo htmlspecialchars($notice['content'], ENT_QUOTES); ?>`,
                                                    '<?php echo date('Y-m-d', strtotime($notice['publish_date'])); ?>',
                                                    '<?php echo $notice['expiry_date'] ? date('Y-m-d', strtotime($notice['expiry_date'])) : ''; ?>',
                                                    '<?php echo htmlspecialchars($notice['status'], ENT_QUOTES); ?>'
                                                )">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if($notice['status'] == 'active'): ?>
                                            <a href="notice.php?action=unpublish&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-secondary">
                                                <i class="fas fa-eye-slash"></i> Unpublish
                                            </a>
                                        <?php else: ?>
                                            <a href="notice.php?action=publish&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-share"></i> Publish
                                            </a>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteNoticeModal" 
                                                onclick="setDeleteId(<?php echo $notice['id']; ?>, '<?php echo htmlspecialchars($notice['title'], ENT_QUOTES); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bullhorn fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No Notices Available</h4>
                        <p class="text-muted">Add your first notice to get started.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNoticeModal">
                            <i class="fas fa-plus"></i> Add First Notice
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Notice Modal -->
    <div class="modal fade" id="addNoticeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add Notice</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" placeholder="Enter notice title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content</label>
                            <textarea name="content" class="form-control" rows="4" placeholder="Enter notice content" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Publish Date</label>
                            <input type="date" name="publish_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expiry Date (Optional)</label>
                            <input type="date" name="expiry_date" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_notice" class="btn btn-primary">Add Notice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Notice Modal -->
    <div class="modal fade" id="editNoticeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Notice</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content</label>
                            <textarea name="content" id="edit_content" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Publish Date</label>
                            <input type="date" name="publish_date" id="edit_publish_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expiry Date (Optional)</label>
                            <input type="date" name="expiry_date" id="edit_expiry_date" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_notice" class="btn btn-warning">Update Notice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteNoticeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete notice: <strong id="deleteNoticeTitle"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Notice</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
        // Function to populate edit modal with notice data
        function editNotice(id, title, content, publishDate, expiryDate, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_content').value = content;
            document.getElementById('edit_publish_date').value = publishDate;
            document.getElementById('edit_expiry_date').value = expiryDate;
            document.getElementById('edit_status').value = status;
        }

        // Function to set delete confirmation
        function setDeleteId(id, noticeTitle) {
            document.getElementById('deleteNoticeTitle').textContent = noticeTitle;
            document.getElementById('deleteConfirmBtn').href = 'notice.php?delete_id=' + id;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['add_notice'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('addNoticeModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_notice'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editNoticeModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>

        // Set default expiry date to 30 days from now
        document.addEventListener('DOMContentLoaded', function() {
            const thirtyDaysLater = new Date();
            thirtyDaysLater.setDate(thirtyDaysLater.getDate() + 30);
            document.querySelector('input[name="expiry_date"]').value = thirtyDaysLater.toISOString().split('T')[0];
        });
    </script>
</body>
</html>