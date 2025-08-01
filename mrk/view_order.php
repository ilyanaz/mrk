<?php
// Sambung ke pangkalan data
require('config.php');

// Get order ID from URL
$order_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($order_id)) {
    header('Location: traceOrder.php');
    exit;
}

// Get order details
$query = "SELECT * FROM equipment WHERE equipmentID = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "s", $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: traceOrder.php');
    exit;
}

$order = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Butiran Pesanan</title>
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

        .page-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
        }

        .order-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .order-id {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }

        .status-badge {
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            display: inline-block;
        }

        .status-received {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-transit {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-pending {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status-delivered {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .detail-group {
            margin-bottom: 1.5rem;
        }

        .detail-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 0.5rem;
            display: block;
        }

        .detail-value {
            font-size: 1.1rem;
            color: #333;
            padding: 0.75rem;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #f0f0f0;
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

        .btn-edit {
            background-color: #007bff;
            color: white;
        }

        .btn-edit:hover {
            background-color: #0056b3;
        }

        .btn-delete {
            background-color: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c82333;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .order-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .order-details {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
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
                    <a href="menu_petugas.php">Menu Utama</a>
                    <a href="senarai_jualan.php">Sejarah Pesanan</a>
                    <a href="jejak_pesanan.php" class="active">Jejak Pesanan</a>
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
        <h1 class="page-title">Lihat Butiran Pesanan</h1>

        <div class="order-card">
            <div class="order-header">
                <div class="order-id">
                    <i class="fas fa-box"></i>
                    Equipment ID: <?php echo htmlspecialchars($order['equipmentID']); ?>
                </div>
                <div>
                    <?php
                    $status_class = 'status-pending';
                    $status_text = 'PENDING';
                    
                    if (isset($order['status'])) {
                        switch(strtoupper($order['status'])) {
                            case 'RECEIVED':
                            case 'TELAH DITERIMA':
                                $status_class = 'status-received';
                                $status_text = 'TELAH DITERIMA';
                                break;
                            case 'IN TRANSIT':
                            case 'DALAM PERJALANAN':
                                $status_class = 'status-transit';
                                $status_text = 'DALAM PERJALANAN';
                                break;
                            case 'DELIVERED':
                            case 'DIHANTAR':
                                $status_class = 'status-delivered';
                                $status_text = 'DIHANTAR';
                                break;
                            default:
                                $status_class = 'status-pending';
                                $status_text = 'PENDING';
                        }
                    }
                    ?>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <?php echo $status_text; ?>
                    </span>
                </div>
            </div>

            <div class="order-details">
                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-tag"></i> Nama Equipment
                    </label>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($order['equipmentName']); ?>
                    </div>
                </div>

                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-cubes"></i> Kuantiti
                    </label>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($order['quantity'] ?? $order['kuantiti'] ?? 'N/A'); ?>
                    </div>
                </div>

                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-calendar"></i> Tarikh Pesan
                    </label>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($order['orderDate'] ?? $order['tarikhPesan'] ?? 'N/A'); ?>
                    </div>
                </div>

                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-user"></i> Nama PIC
                    </label>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($order['picName'] ?? $order['namaPIC'] ?? 'N/A'); ?>
                    </div>
                </div>

                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-info-circle"></i> Jenis Equipment
                    </label>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($order['equipmentType'] ?? 'N/A'); ?>
                    </div>
                </div>

                <div class="detail-group">
                    <label class="detail-label">
                        <i class="fas fa-dollar-sign"></i> Harga (RM)
                    </label>
                    <div class="detail-value">
                        <?php echo number_format($order['price'] ?? 0, 2); ?>
                    </div>
                </div>
            </div>

            <div class="action-buttons">
                <a href="traceOrder.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="edit_order.php?id=<?php echo $order['equipmentID']; ?>" class="btn btn-edit">
                    <i class="fas fa-edit"></i> Kemaskini
                </a>
                <a href="delete_order.php?id=<?php echo $order['equipmentID']; ?>" 
                   class="btn btn-delete" 
                   onclick="return confirm('Anda pasti mahu memadam pesanan ini?')">
                    <i class="fas fa-trash"></i> Padam
                </a>
            </div>
        </div>
    </div>
</body>
</html>