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

if($_POST) {
    $student_id = $_POST['student_id'];
    $transaction_type = $_POST['transaction_type'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];
    $transaction_date = $_POST['transaction_date'];
    
    $query = "INSERT INTO ledger (student_id, transaction_type, amount, description, transaction_date) 
              VALUES (:student_id, :transaction_type, :amount, :description, :transaction_date)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':student_id' => $student_id,
        ':transaction_type' => $transaction_type,
        ':amount' => $amount,
        ':description' => $description,
        ':transaction_date' => $transaction_date
    ])) {
        $_SESSION['success'] = "Ledger entry added successfully!";
    } else {
        $_SESSION['error'] = "Failed to add ledger entry!";
    }
    
    header("Location: ledger.php");
    exit();
}
?>