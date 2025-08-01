<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in and is PIC
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'PIC') {
    header('Location: login.php');
    exit();
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $equipmentID = $_POST['equipmentID'];
        $action = $_POST['action'];
        
        if ($action === 'add') {
            // Check if item already exists in cart
            $check_query = "SELECT * FROM order_equipment WHERE equipmentID = ?";
            $check_stmt = mysqli_prepare($con, $check_query);
            mysqli_stmt_bind_param($check_stmt, 'i', $equipmentID);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                // Update quantity
                $update_query = "UPDATE order_equipment SET quantity = quantity + 1 WHERE equipmentID = ?";
                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'i', $equipmentID);
                mysqli_stmt_execute($update_stmt);
            } else {
                // Add new item
                $insert_query = "INSERT INTO order_equipment (equipmentID, equipmentName, equipmentType, price, quantity) 
                               SELECT equipmentID, equipmentName, equipmentType, price, 1 
                               FROM equipment WHERE equipmentID = ?";
                $insert_stmt = mysqli_prepare($con, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, 'i', $equipmentID);
                mysqli_stmt_execute($insert_stmt);
            }
        } elseif ($action === 'remove') {
            // Check if item exists and has quantity > 1
            $check_query = "SELECT quantity FROM order_equipment WHERE equipmentID = ?";
            $check_stmt = mysqli_prepare($con, $check_query);
            mysqli_stmt_bind_param($check_stmt, 'i', $equipmentID);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                $item = mysqli_fetch_assoc($check_result);
                if ($item['quantity'] > 1) {
                    // Decrease quantity
                    $update_query = "UPDATE order_equipment SET quantity = quantity - 1 WHERE equipmentID = ?";
                    $update_stmt = mysqli_prepare($con, $update_query);
                    mysqli_stmt_bind_param($update_stmt, 'i', $equipmentID);
                    mysqli_stmt_execute($update_stmt);
                } else {
                    // Remove item completely
                    $delete_query = "DELETE FROM order_equipment WHERE equipmentID = ?";
                    $delete_stmt = mysqli_prepare($con, $delete_query);
                    mysqli_stmt_bind_param($delete_stmt, 'i', $equipmentID);
                    mysqli_stmt_execute($delete_stmt);
                }
            }
        }
        
        // Redirect back to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING']);
        exit();
    }
}

// Get cart count for display
$cart_count_query = "SELECT SUM(quantity) as total FROM order_equipment";
$cart_count_result = mysqli_query($con, $cart_count_query);
$cart_count = 0;
if ($cart_count_result && $cart_count_row = mysqli_fetch_assoc($cart_count_result)) {
    $cart_count = $cart_count_row['total'] ?: 0;
}

// Get search parameter
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build the query
$where_clause = '';
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE equipmentName LIKE ? OR equipmentType LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query = "SELECT * FROM equipment $where_clause ORDER BY equipmentID ASC";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query);
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
} else {
    $dataA = mysqli_query($con, $query);
}

$totalProducts = mysqli_num_rows($dataA);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Produk - MRK Engineering</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #1e3c72 100%);
            min-height: 100vh;
            color: #333;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.03)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .navbar {
            background: #e8f4fd;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .nav-title {
            color: #1e3c72;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #666;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s;
            position: relative;
        }

        .nav-links a:hover {
            color: #1e3c72;
            background: white;
        }

        .nav-links a.active {
            color: #1e3c72;
            background: white;
            font-weight: 600;
        }

        .nav-icons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .nav-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e3c72;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .nav-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
        }

        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .user-dropdown:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .user-name {
            color: #1e3c72;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .main-content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
            position: relative;
            z-index: 1;
        }

        .page-header {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
        }

        .page-title {
            font-size: 2rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .page-subtitle {
            color: #666;
            font-size: 1rem;
        }

        .controls-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .records-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .records-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }

        .records-select {
            padding: 0.5rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            cursor: pointer;
        }

        .search-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }

        .search-input {
            padding: 0.5rem 1rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            outline: none;
            transition: all 0.3s;
        }

        .search-input:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
        }

        .product-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }

        .product-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }

        .product-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }

        .product-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        .product-table tbody tr:last-child td {
            border-bottom: none;
        }

        .product-number {
            font-weight: 600;
            color: #1e3c72;
        }

        .item-id {
            font-weight: 600;
            color: #1e3c72;
            font-family: monospace;
        }

        .item-name {
            font-weight: 600;
            color: #333;
        }

        .item-type {
            color: #666;
        }

        .item-price {
            font-weight: 600;
            color: #28a745;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-minus {
            width: 32px;
            height: 32px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-minus:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .btn-plus {
            width: 32px;
            height: 32px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-plus:hover {
            background: #218838;
            transform: translateY(-1px);
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: #666;
            font-style: italic;
        }

        .no-data i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .pagination-info {
            color: #666;
            font-weight: 500;
        }

        .pagination-controls {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            border: none;
            background: #ccc;
            color: #666;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination-btn:hover {
            background: #1e3c72;
            color: white;
        }

        .pagination-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .current-page {
            padding: 0.5rem 1rem;
            background: #1e3c72;
            color: white;
            border-radius: 4px;
            font-weight: 600;
        }

        .security-notice {
            background: #e8f4fd;
            border: 1px solid #b3d9f2;
            border-radius: 4px;
            padding: 0.75rem;
            margin-top: 1rem;
            font-size: 0.8rem;
            color: #1e3c72;
            text-align: center;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .main-content {
                padding: 0 1rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .controls-section {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            
            .product-table th,
            .product-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <div class="nav-logo">
                    <i class="fas fa-bars"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            
            <div class="nav-links">
                <a href="productList.php" class="active">Senarai Produk</a>
                <a href="orderHistory.php">Sejarah Pesanan</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon" id="cart-icon" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cart-count"><?php echo $cart_count; ?></span>
                </div>
                <div class="nav-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="user-dropdown">
                    <span class="user-name">PIC</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Senarai Produk</h1>
            <p class="page-subtitle">Sistem Pengurusan Produk MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="records-control">
                <span class="records-label">Papar</span>
                <select class="records-select">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span class="records-label">rekod setiap halaman</span>
            </div>
            
            <div class="search-control">
                <span class="search-label">Cari</span>
                <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Cari produk..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-plus" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <table class="product-table">
                <thead>
                    <tr>
                        <th width="8%">
                            <i class="fas fa-sort-up"></i> Bil. ↑
                        </th>
                        <th width="20%">ID Barang</th>
                        <th width="30%">Nama Barang</th>
                        <th width="25%">Jenis</th>
                        <th width="17%">Harga (RM)</th>
                        <th width="12%">Pesan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    
                    if ($totalProducts > 0) {
                        while ($infoA = mysqli_fetch_array($dataA)) {
                            ?>
                            <tr>
                                <td class="product-number"><?php echo $no; ?></td>
                                <td class="item-id"><?php echo $infoA['equipmentID']; ?></td>
                                <td class="item-name"><?php echo $infoA['equipmentName']; ?></td>
                                <td class="item-type"><?php echo $infoA['equipmentType'] ?: 'Tiada jenis'; ?></td>
                                <td class="item-price"><?php echo number_format($infoA['price'], 2); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="equipmentID" value="<?php echo $infoA['equipmentID']; ?>">
                                            <button type="submit" class="btn-minus" title="Kurangkan dari troli">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="equipmentID" value="<?php echo $infoA['equipmentID']; ?>">
                                            <button type="submit" class="btn-plus" title="Tambah ke troli">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            $no++;
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-box-open"></i>
                                <p>Tidak ada produk dijumpai</p>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <div class="pagination-info">
                Menunjukkan halaman 1 dari 1
            </div>
            <div class="pagination-controls">
                <button class="pagination-btn" disabled>Sebelumnya</button>
                <span class="current-page">1</span>
                <button class="pagination-btn" disabled>Seterusnya</button>
            </div>
        </div>

        <div class="security-notice">
            <i class="fas fa-shield-alt"></i>
            <strong>Amaran Keselamatan:</strong> Sistem ini adalah untuk kegunaan rasmi sahaja. 
            Akses tanpa kebenaran adalah dilarang.
        </div>
    </div>

    <script>
        // Shopping cart functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add row hover effects
            const rows = document.querySelectorAll('.product-table tbody tr');
            rows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.01)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Show notification for cart actions
            function showNotification(message, type = 'success') {
                const notification = document.createElement('div');
                notification.className = `notification ${type}`;
                notification.textContent = message;
                
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'success' ? '#28a745' : '#dc3545'};
                    color: white;
                    padding: 1rem 1.5rem;
                    border-radius: 4px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                    z-index: 1000;
                    font-weight: 600;
                    transform: translateX(100%);
                    transition: transform 0.3s ease;
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.transform = 'translateX(0)';
                }, 100);
                
                setTimeout(() => {
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        document.body.removeChild(notification);
                    }, 300);
                }, 2000);
            }

            // Show notification when page loads if there's a cart action
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('added')) {
                showNotification('Item berjaya ditambah ke troli');
            } else if (urlParams.has('removed')) {
                showNotification('Item berjaya dikurangkan dari troli');
            }
        });
    </script>
</body>
</html>