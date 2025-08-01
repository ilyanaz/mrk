<?php
// Sambung ke pangkalan data
require('config.php');

// Get order ID from URL
$order_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($order_id)) {
    header('Location: traceOrder.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    
    // Update only status
    $update_query = "UPDATE equipment SET status = ? WHERE equipmentID = ?";
    
    $stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($stmt, "ss", $status, $order_id);
    
    if (mysqli_stmt_execute($stmt)) {
        header('Location: view_order.php?id=' . $order_id . '&success=1');
        exit;
    } else {
        $error_message = "Gagal mengemaskini pesanan";
    }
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
    <title>Kemaskini Pesanan</title>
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

        .form-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .form-header {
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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .form-input[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #e9ecef;
        }

        .form-input[readonly]:focus {
            border-color: #e9ecef;
            box-shadow: none;
        }

        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            cursor: pointer;
        }

        .form-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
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

        .btn-save {
            background-color: #28a745;
            color: white;
        }

        .btn-save:hover {
            background-color: #218838;
        }

        .btn-cancel {
            background-color: #dc3545;
            color: white;
        }

        .btn-cancel:hover {
            background-color: #c82333;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .form-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .form-grid {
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
        <h1 class="page-title">Kemaskini Status Pesanan</h1>

        <div class="form-card">
            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="form-header">
                <div class="order-id">
                    <i class="fas fa-edit"></i>
                    Equipment ID: <?php echo htmlspecialchars($order['equipmentID']); ?>
                </div>
            </div>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tag"></i> Nama Equipment
                        </label>
                        <input type="text" class="form-input" 
                               value="<?php echo htmlspecialchars($order['equipmentName']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-cubes"></i> Kuantiti
                        </label>
                        <input type="number" class="form-input" 
                               value="<?php echo htmlspecialchars($order['quantity'] ?? $order['kuantiti'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i> Tarikh Pesan
                        </label>
                        <input type="date" class="form-input" 
                               value="<?php echo htmlspecialchars($order['orderDate'] ?? $order['tarikhPesan'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i> Nama PIC
                        </label>
                        <input type="text" class="form-input" 
                               value="<?php echo htmlspecialchars($order['picName'] ?? $order['namaPIC'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-info-circle"></i> Jenis Equipment
                        </label>
                        <input type="text" class="form-input" 
                               value="<?php echo htmlspecialchars($order['equipmentType'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-dollar-sign"></i> Harga (RM)
                        </label>
                        <input type="number" step="0.01" class="form-input" 
                               value="<?php echo htmlspecialchars($order['price'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tasks"></i> Status
                        </label>
                        <select name="status" class="form-select" required>
                            <option value="">Pilih Status</option>
                            <option value="PENDING" <?php echo (strtoupper($order['status'] ?? '') === 'PENDING') ? 'selected' : ''; ?>>PENDING</option>
                            <option value="DALAM PERJALANAN" <?php echo (strtoupper($order['status'] ?? '') === 'DALAM PERJALANAN' || strtoupper($order['status'] ?? '') === 'IN TRANSIT') ? 'selected' : ''; ?>>DALAM PERJALANAN</option>
                            <option value="TELAH DITERIMA" <?php echo (strtoupper($order['status'] ?? '') === 'TELAH DITERIMA' || strtoupper($order['status'] ?? '') === 'RECEIVED') ? 'selected' : ''; ?>>TELAH DITERIMA</option>
                            <option value="DIHANTAR" <?php echo (strtoupper($order['status'] ?? '') === 'DIHANTAR' || strtoupper($order['status'] ?? '') === 'DELIVERED') ? 'selected' : ''; ?>>DIHANTAR</option>
                        </select>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="view_order.php?id=<?php echo $order['equipmentID']; ?>" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-save">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <a href="traceOrder.php" class="btn btn-cancel">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>