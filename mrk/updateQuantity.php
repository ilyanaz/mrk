<?php
// Sambung ke pangkalan data
require('config.php');

// Set header untuk JSON response
header('Content-Type: application/json');

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$equipmentID = isset($_POST['equipmentID']) ? $_POST['equipmentID'] : '';
$change = isset($_POST['change']) ? (int)$_POST['change'] : 0;

// Validate input
if (empty($equipmentID)) {
    echo json_encode(['success' => false, 'message' => 'Equipment ID is required']);
    exit;
}

if ($change === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid change value']);
    exit;
}

try {
    // Get current quantity
    $query = "SELECT quantity FROM equipment WHERE equipmentID = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "s", $equipmentID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result || mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Equipment not found']);
        exit;
    }
    
    $row = mysqli_fetch_assoc($result);
    $current_quantity = (int)$row['quantity'];
    $new_quantity = $current_quantity + $change;
    
    // Prevent negative quantity
    if ($new_quantity < 0) {
        echo json_encode(['success' => false, 'message' => 'Kuantiti tidak boleh kurang daripada 0']);
        exit;
    }
    
    // Update quantity in database
    $update_query = "UPDATE equipment SET quantity = ? WHERE equipmentID = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($update_stmt, "is", $new_quantity, $equipmentID);
    
    if (mysqli_stmt_execute($update_stmt)) {
        echo json_encode([
            'success' => true, 
            'new_quantity' => $new_quantity,
            'message' => 'Kuantiti berjaya dikemaskini'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengemaskini kuantiti']);
    }
    
    mysqli_stmt_close($update_stmt);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ralat sistem: ' . $e->getMessage()]);
}

mysqli_close($con);
?>