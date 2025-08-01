<?php
// Sambung ke pangkalan data
require('config.php');

// Get cart items from session
session_start();
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pic_name = $_POST['pic_name'] ?? '';
    $department = $_POST['department'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($pic_name) || empty($department) || empty($cart_items)) {
        $error_message = "Sila lengkapkan semua maklumat yang diperlukan dan pastikan troli tidak kosong.";
    } else {
        // Generate order ID
        $order_id = 'ORD' . date('Ymd') . rand(1000, 9999);
        
        // Insert order header
        $insert_order = "INSERT INTO orders (orderID, picName, department, priority, notes, orderDate, status) 
                        VALUES (?, ?, ?, ?, ?, NOW(), 'PENDING')";
        $stmt = mysqli_prepare($con, $insert_order);
        mysqli_stmt_bind_param($stmt, "sssss", $order_id, $pic_name, $department, $priority, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            // Insert order items
            $success = true;
            foreach ($cart_items as $item) {
                $insert_item = "INSERT INTO order_items (orderID, itemID, itemName, quantity, unitPrice, totalPrice) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                $item_stmt = mysqli_prepare($con, $insert_item);
                $total_price = $item['quantity'] * $item['price'];
                mysqli_stmt_bind_param($item_stmt, "sssddd", $order_id, $item['id'], $item['name'], $item['quantity'], $item['price'], $total_price);
                
                if (!mysqli_stmt_execute($item_stmt)) {
                    $success = false;
                    break;
                }
            }
            
            if ($success) {
                // Send email notification
                sendOrderNotification($order_id, $pic_name, $department, $priority, $cart_items);
                
                // Clear cart
                unset($_SESSION['cart']);
                
                header('Location: order_success.php?order_id=' . $order_id);
                exit;
            } else {
                $error_message = "Gagal menyimpan item pesanan.";
            }
        } else {
            $error_message = "Gagal membuat pesanan.";
        }
    }
}

// Function to send email notification
function sendOrderNotification($order_id, $pic_name, $department, $priority, $cart_items) {
    $to = "supervisor@company.com"; // Change to actual supervisor email
    $subject = "Pesanan Baru - $order_id";
    
    $message = "
    <html>
    <head>
        <title>Pesanan Baru</title>
    </head>
    <body>
        <h2>Pesanan Baru Diterima</h2>
        <p><strong>Order ID:</strong> $order_id</p>
        <p><strong>PIC:</strong> $pic_name</p>
        <p><strong>Jabatan:</strong> $department</p>
        <p><strong>Keutamaan:</strong> $priority</p>
        <p><strong>Tarikh Pesan:</strong> " . date('d/m/Y H:i:s') . "</p>
        
        <h3>Senarai Item:</h3>
        <table border='1' style='border-collapse: collapse; width: 100%;'>
            <tr style='background-color: #f2f2f2;'>
                <th style='padding: 8px;'>Item</th>
                <th style='padding: 8px;'>Kuantiti</th>
                <th style='padding: 8px;'>Harga Unit (RM)</th>
                <th style='padding: 8px;'>Jumlah (RM)</th>
            </tr>";
    
    $total_amount = 0;
    foreach ($cart_items as $item) {
        $item_total = $item['quantity'] * $item['price'];
        $total_amount += $item_total;
        $message .= "
            <tr>
                <td style='padding: 8px;'>" . htmlspecialchars($item['name']) . "</td>
                <td style='padding: 8px; text-align: center;'>" . $item['quantity'] . "</td>
                <td style='padding: 8px; text-align: right;'>" . number_format($item['price'], 2) . "</td>
                <td style='padding: 8px; text-align: right;'>" . number_format($item_total, 2) . "</td>
            </tr>";
    }
    
    $message .= "
            <tr style='background-color: #f2f2f2; font-weight: bold;'>
                <td colspan='3' style='padding: 8px; text-align: right;'>Jumlah Keseluruhan:</td>
                <td style='padding: 8px; text-align: right;'>RM " . number_format($total_amount, 2) . "</td>
            </tr>
        </table>
        
        <p><a href='http://yourdomain.com/orderlist.php'>Klik di sini untuk melihat pesanan</a></p>
    </body>
    </html>";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: system@company.com" . "\r\n";
    
    mail($to, $subject, $message, $headers);
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hantar Pesanan</title>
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
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
        }

        .order-section {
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

        .cart-items {
            margin-bottom: 2rem;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .cart-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        .cart-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .cart-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .cart-total {
            text-align: right;
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 8px;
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

        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            cursor: pointer;
        }

        .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            min-height: 100px;
            resize: vertical;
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

        .btn-submit {
            background-color: #28a745;
            color: white;
        }

        .btn-submit:hover {
            background-color: #218838;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .cart-table {
                font-size: 0.9rem;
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
        <h1 class="page-title">Hantar Pesanan</h1>

        <?php if (empty($cart_items)): ?>
            <div class="order-section">
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Troli Kosong</h3>
                    <p>Tidak ada item dalam troli. Sila pilih barang terlebih dahulu.</p>
                    <a href="orderList.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali ke Senarai Barang
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Cart Items Section -->
            <div class="order-section">
                <div class="section-title">
                    <i class="fas fa-shopping-cart"></i>
                    Item dalam Troli
                </div>

                <div class="cart-items">
                    <table class="cart-table">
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
                            foreach ($cart_items as $item):
                                $item_total = $item['quantity'] * $item['price'];
                                $total_amount += $item_total;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo number_format($item_total, 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="cart-total">
                        Jumlah Keseluruhan: RM <?php echo number_format($total_amount, 2); ?>
                    </div>
                </div>
            </div>

            <!-- Order Form Section -->
            <div class="order-section">
                <div class="section-title">
                    <i class="fas fa-user"></i>
                    Maklumat Pesanan
                </div>

                <?php if (isset($error_message)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Nama PIC *
                            </label>
                            <input type="text" name="pic_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($_POST['pic_name'] ?? ''); ?>" 
                                   placeholder="Masukkan nama PIC" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-building"></i> Jabatan *
                            </label>
                            <select name="department" class="form-select" required>
                                <option value="">Pilih Jabatan</option>
                                <option value="IT" <?php echo ($_POST['department'] ?? '') === 'IT' ? 'selected' : ''; ?>>IT</option>
                                <option value="HR" <?php echo ($_POST['department'] ?? '') === 'HR' ? 'selected' : ''; ?>>HR</option>
                                <option value="Finance" <?php echo ($_POST['department'] ?? '') === 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Operations" <?php echo ($_POST['department'] ?? '') === 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                <option value="Marketing" <?php echo ($_POST['department'] ?? '') === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-exclamation-triangle"></i> Keutamaan *
                            </label>
                            <select name="priority" class="form-select" required>
                                <option value="">Pilih Keutamaan</option>
                                <option value="LOW" <?php echo ($_POST['priority'] ?? '') === 'LOW' ? 'selected' : ''; ?>>Rendah</option>
                                <option value="MEDIUM" <?php echo ($_POST['priority'] ?? '') === 'MEDIUM' ? 'selected' : ''; ?>>Sederhana</option>
                                <option value="HIGH" <?php echo ($_POST['priority'] ?? '') === 'HIGH' ? 'selected' : ''; ?>>Tinggi</option>
                                <option value="URGENT" <?php echo ($_POST['priority'] ?? '') === 'URGENT' ? 'selected' : ''; ?>>Mendesak</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-comment"></i> Nota Tambahan
                            </label>
                            <textarea name="notes" class="form-textarea" 
                                      placeholder="Masukkan nota tambahan (pilihan)"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <a href="senarai_barang.php" class="btn btn-back">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-submit">
                            <i class="fas fa-paper-plane"></i> Hantar Pesanan
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>