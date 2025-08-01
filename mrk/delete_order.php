<?php
// Sambung ke pangkalan data
require('config.php');

// Get order ID from URL
$order_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($order_id)) {
    header('Location: traceOrdern.php');
    exit;
}

// Check if order exists
$query = "SELECT * FROM equipment WHERE equipmentID = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "s", $orderID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: traceOrder.php');
    exit;
}

$order = mysqli_fetch_assoc($result);

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete_query = "DELETE FROM equipment WHERE equipmentID = ?";
    $delete_stmt = mysqli_prepare($con, $delete_query);
    mysqli_stmt_bind_param($delete_stmt, "s", $order_id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        header('Location: traceOrder.php?deleted=1');
        exit;
    } else {
        $error_message = "Gagal memadam pesanan";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Padam Pesanan</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .nav-left {
            display: flex;
            align-items: center;
        }

        .hamburger {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            margin-right: 1rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .nav-links a:hover {
            background-color: rgba(255,255,255,0.2);
        }

        .nav-links a.active {
            background-color: rgba(255,255,255,0.3);
            font-weight: bold;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: white;
            cursor: pointer;
        }

        .chat-icon {
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
        }

        .container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
        }

        .delete-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }

        .warning-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }

        .warning-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #dc3545;
            margin-bottom: 1rem;
        }

        .warning-message {
            color: #666;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .order-details {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e9ecef;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #666;
        }

        .detail-value {
            color: #333;
        }

        .error-message {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
        }

        .btn-back {
            background-color: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background-color: #5a6268;
        }

        .btn-delete {
            background-color: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c82333;
        }

        .btn-cancel {
            background-color: #17a2b8;
            color: white;
        }

        .btn-cancel:hover {
            background-color: #138496;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .detail-row {
                flex-direction: column;
                gap: 0.25rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-content">
            <div class="nav-left">
                <button class="hamburger">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="nav-links">
                    <a href="dashboar_sv.php">Menu Utama</a>
                    <a href="orderList.php">Senarai Pesanan</a>
                    <a href="traceOrder.php" class="active">Jejak Pesanan</a>
                </div>
            </div>
            <div class="nav-right">
                <i class="fas fa-comments chat-icon"></i>
                <div class="user-info">
                    <span>Ismail</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1 class="page-title">Padam Pesanan</h1>

        <div class="delete-card">
            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="warning-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>

            <div class="warning-title">
                Anda pasti mahu memadam pesanan ini?
            </div>

            <div class="warning-message">
                Tindakan ini tidak boleh dibatalkan. Semua maklumat pesanan akan dipadam secara kekal.
            </div>

            <div class="order-details">
                <div class="detail-row">
                    <span class="detail-label">Equipment ID:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['equipmentID']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nama Equipment:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['equipmentName']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Kuantiti:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['quantity'] ?? $order['kuantiti'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Tarikh Pesan:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['orderDate'] ?? $order['tarikhPesan'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nama PIC:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['picName'] ?? $order['namaPIC'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['status'] ?? 'N/A'); ?></span>
                </div>
            </div>

            <form method="POST">
                <div class="action-buttons">
                    <a href="view_order.php?id=<?php echo $order['equipmentID']; ?>" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-delete">
                        <i class="fas fa-trash"></i> Padam Pesanan
                    </button>
                    <a href="traceOrder.php" class="btn btn-cancel">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div
    </div>
</body>
</html>