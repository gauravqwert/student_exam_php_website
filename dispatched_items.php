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

// Add dispatched item
if($_POST && isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'];
    $student_id = $_POST['student_id'];
    $dispatch_date = $_POST['dispatch_date'];
    $tracking_number = $_POST['tracking_number'];
    $status = $_POST['status'];
    
    $query = "INSERT INTO dispatched_items (item_name, student_id, dispatch_date, tracking_number, status) 
              VALUES (:item_name, :student_id, :dispatch_date, :tracking_number, :status)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':item_name' => $item_name,
        ':student_id' => $student_id,
        ':dispatch_date' => $dispatch_date,
        ':tracking_number' => $tracking_number,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "Item dispatched successfully!";
    } else {
        $_SESSION['error'] = "Failed to dispatch item!";
    }
    header("Location: dispatched_items.php");
    exit();
}

// Update dispatched item
if($_POST && isset($_POST['update_item'])) {
    $id = $_POST['id'];
    $item_name = $_POST['item_name'];
    $dispatch_date = $_POST['dispatch_date'];
    $tracking_number = $_POST['tracking_number'];
    $status = $_POST['status'];
    
    $query = "UPDATE dispatched_items SET item_name = :item_name, dispatch_date = :dispatch_date, 
              tracking_number = :tracking_number, status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':item_name' => $item_name,
        ':dispatch_date' => $dispatch_date,
        ':tracking_number' => $tracking_number,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "Item updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update item!";
    }
    header("Location: dispatched_items.php");
    exit();
}

// Delete dispatched item
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM dispatched_items WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Item deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete item!";
    }
    header("Location: dispatched_items.php");
    exit();
}

// Get dispatched items
$query = "SELECT di.*, s.full_name, s.student_id 
          FROM dispatched_items di 
          JOIN students s ON di.student_id = s.id 
          ORDER BY di.dispatch_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$dispatched_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students for dropdown
$students = $db->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispatched Items - NSVT®-AEC</title>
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Dispatched Items</h3>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                        <i class="fas fa-plus"></i> Add New Item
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
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Dispatched Items List</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($dispatched_items) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Item Name</th>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Dispatch Date</th>
                                            <th>Tracking Number</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($dispatched_items as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                            <td><?php echo htmlspecialchars($item['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($item['full_name']); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($item['dispatch_date'])); ?></td>
                                            <td>
                                                <?php if($item['tracking_number']): ?>
                                                    <span class="tracking-number"><?php echo htmlspecialchars($item['tracking_number']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge status-badge bg-<?php 
                                                    echo $item['status'] == 'delivered' ? 'success' : 
                                                        ($item['status'] == 'in_transit' ? 'warning' : 'info'); 
                                                ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editItemModal" 
                                                        onclick="editItem(
                                                            '<?php echo $item['id']; ?>',
                                                            '<?php echo htmlspecialchars($item['item_name'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($item['student_id'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($item['full_name'], ENT_QUOTES); ?>',
                                                            '<?php echo date('Y-m-d', strtotime($item['dispatch_date'])); ?>',
                                                            '<?php echo htmlspecialchars($item['tracking_number'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($item['status'], ENT_QUOTES); ?>'
                                                        )" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteItemModal" 
                                                        onclick="setDeleteId(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['full_name'], ENT_QUOTES); ?>')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-shipping-fast fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Items Dispatched Yet</h5>
                                <p class="text-muted">Add your first dispatched item using the button above.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Dispatch New Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Item Name</label>
                            <input type="text" name="item_name" class="form-control" placeholder="e.g., Study Material, Certificate, etc." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Student</label>
                            <select name="student_id" class="form-select" required>
                                <option value="">Choose Student...</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dispatch Date</label>
                            <input type="date" name="dispatch_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tracking Number (Optional)</label>
                            <input type="text" name="tracking_number" class="form-control" placeholder="Enter tracking number">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="dispatched">Dispatched</option>
                                <option value="in_transit">In Transit</option>
                                <option value="delivered">Delivered</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_item" class="btn btn-primary">Dispatch Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Item Modal -->
    <div class="modal fade" id="editItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Dispatched Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Student</label>
                            <input type="text" class="form-control" id="edit_student_info" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Item Name</label>
                            <input type="text" name="item_name" id="edit_item_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dispatch Date</label>
                            <input type="date" name="dispatch_date" id="edit_dispatch_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tracking Number (Optional)</label>
                            <input type="text" name="tracking_number" id="edit_tracking_number" class="form-control" placeholder="Enter tracking number">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="dispatched">Dispatched</option>
                                <option value="in_transit">In Transit</option>
                                <option value="delivered">Delivered</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_item" class="btn btn-warning">Update Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete dispatched item: <strong id="deleteItemName"></strong> for student: <strong id="deleteStudentName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Item</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
 <script>
        // Function to populate edit modal with item data
        function editItem(id, itemName, studentId, studentName, dispatchDate, trackingNumber, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_student_info').value = studentId + ' - ' + studentName;
            document.getElementById('edit_item_name').value = itemName;
            document.getElementById('edit_dispatch_date').value = dispatchDate;
            document.getElementById('edit_tracking_number').value = trackingNumber || '';
            document.getElementById('edit_status').value = status;
        }

        // Function to set delete confirmation
        function setDeleteId(id, itemName, studentName) {
            document.getElementById('deleteItemName').textContent = itemName;
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteConfirmBtn').href = 'dispatched_items.php?delete_id=' + id;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['add_item'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('addItemModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_item'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>