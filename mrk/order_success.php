<?php
// Sambung ke pangkalan data
require('config.php');

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : '';

if (empty($order_id)) {
    header('Location: orderList.php');
    exit;
}

// Get order details
$query = "SELECT * FROM orders WHERE orderID = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "s", $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: senarai_barang.php');
    exit;
}

$order = mysqli_fetch_assoc($result);

// Get order items
$items_query = "SELECT * FROM order_items WHERE orderID = ?";
$items_stmt = mysqli_prepare($con, $items_query);
mysqli_stmt_bind_param($items_stmt, "s", $order_id);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berjaya</title>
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .success-card {
            background: white;
            border-radius: 15px;
            padding: 3rem;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 1rem;
        }

        .success-title {
            font-size: 2rem;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 1rem;
        }

        .success-message {
            color: #666;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .order-details {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            margin: 2rem 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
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
            font-weight: 500;
        }

        .items-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .items-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        .items-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .items-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .total-row {
            background-color: #f8f9fa !important;
            font-weight: 600;
        }

        .notification-info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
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

        .btn-primary {
            background-color: #007bff;
            color: white;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }

        .btn-success {
            background-color: #28a745;
            color: white;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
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
            
            .success-card {
                padding: 2rem 1rem;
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
                    <a href="displayItem.php" class="active">Senarai Barang</a>
                    <a href="traceOrder.php">Jejak Pesanan</a>
                    <a href="orderHistory.php">Senarai Pesanan</a>
                </div>
            </div>
            <div class="nav-right">
                <i class="fas fa-shopping-cart chat-icon"></i>
                <i class="fas fa-comments chat-icon"></i>
                <div class="user-info">
                    <span>M. Saiful</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>

            <div class="success-title">
                Pesanan Berjaya Dihantar!
            </div>

            <div class="success-message">
                Pesanan anda telah berjaya dihantar dan akan diproses oleh pihak yang berkenaan. 
                Notifikasi telah dihantar kepada supervisor melalui email.
            </div>

            <div class="notification-info">
                <i class="fas fa-info-circle"></i>
                <strong>Notifikasi Email:</strong> Supervisor telah menerima notifikasi pesanan baru melalui email dengan maklumat lengkap pesanan.
            </div>

            <div class="order-details">
                <div class="detail-row">
                    <span class="detail-label">Order ID:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['orderID']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nama PIC:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['picName']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Jabatan:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['department']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Keutamaan:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['priority']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Tarikh Pesan:</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i:s', strtotime($order['orderDate'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['status']); ?></span>
                </div>
                <?php if (!empty($order['notes'])): ?>
                <div class="detail-row">
                    <span class="detail-label">Nota:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['notes']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Items Section -->
        <div class="items-section">
            <div class="section-title">
                <i class="fas fa-list"></i>
                Senarai Item Pesanan
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Harga Unit (RM)</th>
                        <th>Kuantiti</th>
                        <th>Jumlah (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total_amount = 0;
                    while ($item = mysqli_fetch_assoc($items_result)):
                        $item_total = $item['quantity'] * $item['unitPrice'];
                        $total_amount += $item_total;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['itemName']); ?></td>
                        <td><?php echo number_format($item['unitPrice'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo number_format($item_total, 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr class="total-row">
                        <td colspan="3">Jumlah Keseluruhan:</td>
                        <td><strong>RM <?php echo number_format($total_amount, 2); ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="action-buttons">
            <a href="orderItem.php" class="btn btn-primary">
                <i class="fas fa-shopping-cart"></i> Pesan Lagi
            </a>
            <a href="orderList.php" class="btn btn-success">
                <i class="fas fa-list"></i> Lihat Senarai Pesanan
            </a>
            <a href="orderHistory.php" class="btn btn-secondary">
                <i class="fas fa-history"></i> Sejarah Pesanan
            </a>
        </div>
    </div>
</body>
</html>