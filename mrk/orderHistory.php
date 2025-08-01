<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in and is PIC
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'PIC') {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$purchase_date = isset($_GET['purchase_date']) ? $_GET['purchase_date'] : '';
$receive_date = isset($_GET['receive_date']) ? $_GET['receive_date'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build the query with filters
$where_conditions = [];
$params = [];
$types = '';

if (!empty($category)) {
    $where_conditions[] = "e.equipmentType = ?";
    $params[] = $category;
    $types .= 's';
}

if (!empty($purchase_date)) {
    $where_conditions[] = "o.orderDate = ?";
    $params[] = $purchase_date;
    $types .= 's';
}

if (!empty($receive_date)) {
    $where_conditions[] = "o.orderReceive = ?";
    $params[] = $receive_date;
    $types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(e.equipmentName LIKE ? OR o.orderReceive LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $where_conditions);
}

$query = "SELECT o.*, e.equipmentName, e.equipmentType 
          FROM `order` o 
          JOIN equipment e ON o.equipmentID = e.equipmentID 
          $where_clause 
          ORDER BY o.orderDate DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($con, $query);
}

$totalOrders = mysqli_num_rows($result);

// Get unique categories for filter dropdown
$categories_query = "SELECT DISTINCT equipmentType FROM equipment WHERE equipmentType != '' ORDER BY equipmentType";
$categories_result = mysqli_query($con, $categories_query);
$categories = [];
while ($cat = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $cat['equipmentType'];
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sejarah Pesanan - MRK Engineering</title>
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

        .filter-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .filter-title {
            font-size: 1.1rem;
            color: #1e3c72;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }

        .filter-input {
            padding: 0.5rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            outline: none;
            transition: all 0.3s;
        }

        .filter-input:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }

        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            align-items: center;
        }

        .btn-pdf {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-pdf:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .btn-print {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-print:hover {
            background: #218838;
            transform: translateY(-1px);
        }

        .btn-filter {
            background: #1e3c72;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-filter:hover {
            background: #2a5298;
            transform: translateY(-1px);
        }

        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
        }

        .order-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }

        .order-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .order-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }

        .order-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }

        .order-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        .order-table tbody tr:last-child td {
            border-bottom: none;
        }

        .order-number {
            font-weight: 600;
            color: #1e3c72;
        }

        .item-name {
            font-weight: 600;
            color: #333;
        }

        .order-date {
            color: #666;
        }

        .receive-date {
            color: #666;
        }

        .quantity {
            font-weight: 600;
            color: #28a745;
            text-align: center;
        }

        .total-price {
            font-weight: 600;
            color: #dc3545;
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
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .order-table th,
            .order-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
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
                <a href="productList.php">Senarai Produk</a>
                <a href="orderHistory.php" class="active">Sejarah Pesanan</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon" id="cart-icon" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cart-count">0</span>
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
            <h1 class="page-title">Sejarah Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="filter-section">
            <h2 class="filter-title">Penapis Rekod</h2>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label class="filter-label">Kategori</label>
                        <select name="category" class="filter-input">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" 
                                        <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Tarikh Beli</label>
                        <input type="date" name="purchase_date" class="filter-input" 
                               value="<?php echo htmlspecialchars($purchase_date); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Tarikh Terima</label>
                        <input type="date" name="receive_date" class="filter-input" 
                               value="<?php echo htmlspecialchars($receive_date); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Cari</label>
                        <input type="text" name="search" class="filter-input" 
                               placeholder="Cari item..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <!--<button type="button" class="btn-pdf" onclick="exportPDF()">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button type="button" class="btn-print" onclick="printPage()">
                        <i class="fas fa-print"></i> Cetak
                    </button>-->
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-filter"></i> Tapis
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <table class="order-table">
                <thead>
                    <tr>
                        <th width="8%">
                            <i class="fas fa-sort-up"></i> Bil. ↑
                        </th>
                        <th width="25%">Nama Item</th>
                                            <th width="15%">Tarikh Beli</th>
                        <th width="15%">Tarikh Terima</th>
                        <th width="12%">Kuantiti</th>
                        <th width="15%">Jumlah Harga (RM)</th>
                        <th width="10%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    
                    if ($totalOrders > 0) {
                        while ($order = mysqli_fetch_assoc($result)) {
                            ?>
                            <tr>
                                <td class="order-number"><?php echo $no; ?></td>
                                <td class="item-name"><?php echo htmlspecialchars($order['equipmentName']); ?></td>
                                 
                                <td class="order-date"><?php echo date('d/m/Y', strtotime($order['orderDate'])); ?></td>
                                <td class="receive-date"><?php echo date('d/m/Y', strtotime($order['orderReceive'])); ?></td>
                                <td class="quantity"><?php echo $order['quantity']; ?></td>
                                <td class="total-price"><?php echo number_format($order['totalPrice'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php
                            $no++;
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="7" class="no-data">
                                <i class="fas fa-clipboard-list"></i>
                                <p>Tidak ada pesanan dijumpai</p>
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

    <!--<script>
        // Add row hover effects
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.order-table tbody tr');
            rows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.01)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });

       
    </script>-->
</body>
</html>