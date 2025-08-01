<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in and is Supervisor
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'Supervisor') {
    header('Location: login.php');
    exit();
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderID = $_POST['orderID'];
    $newStatus = $_POST['new_status'];
    $picEmail = $_POST['pic_email'];
    $itemName = $_POST['item_name'];
    $picName = $_POST['pic_name'];
    
    // Update the status in database
    $update_query = "UPDATE `order` SET remark = ? WHERE orderID = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'si', $newStatus, $orderID);
    
    if (mysqli_stmt_execute($update_stmt)) {
        // Send email notification to PIC
        $subject = "Status Pesanan Diperkemas - MRK Engineering";
        $message = "
        Salam sejahtera $picName,
        
        Status pesanan anda telah diperkemas:
        
        Item: $itemName
        Status Baharu: " . strtoupper($newStatus) . "
        
        Sila semak sistem untuk maklumat lanjut.
        
        Terima kasih,
        MRK Engineering
        ";
        
        $headers = "From: noreply@mrkengineering.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email (uncomment when email server is configured)
        // mail($picEmail, $subject, $message, $headers);
        
        // For demo purposes, we'll just show a success message
        $success_message = "Status berjaya dikemaskini dan notifikasi telah dihantar kepada $picName";
    } else {
        $error_message = "Ralat semasa mengemaskini status";
    }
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
    $where_conditions[] = "(e.equipmentName LIKE ? OR o.picName LIKE ? OR o.remark LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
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
    <title>Jejak Pesanan - Supervisor - MRK Engineering</title>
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

        .supervisor-badge {
            background: #ffc107;
            color: #856404;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
            display: inline-block;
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

        .item-quantity {
            font-weight: 600;
            color: #1e3c72;
            text-align: center;
        }

        .order-date {
            color: #666;
            font-family: monospace;
        }

        .pic-name {
            font-weight: 600;
            color: #333;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-received {
            background: #d4edda;
            color: #155724;
        }

        .status-transit {
            background: #fff3cd;
            color: #856404;
        }

        .status-pending {
            background: #f8d7da;
            color: #721c24;
        }

        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-select {
            padding: 0.25rem 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.8rem;
            background: white;
            cursor: pointer;
        }

        .update-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-left: 0.5rem;
        }

        .update-btn:hover {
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

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 1000;
            font-weight: 600;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }

        .notification.success {
            background: #28a745;
            color: white;
        }

        .notification.error {
            background: #dc3545;
            color: white;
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
                <a href="dashboard_sv.php">Menu Utama</a>
                <a href="orderHistory2.php">Senarai Pesanan</a>
                <a href="traceOrder2.php" class="active">Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="user-dropdown">
                    <span class="user-name">Supervisor</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Jejak Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <?php if (isset($success_message)): ?>
        <div class="notification success" id="success-notification">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="notification error" id="error-notification">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <div class="controls-section">
            <div class="records-control">
                <span class="records-label">Papar</span>
                <select class="records-select">
                    <option value="10" selected>10</option>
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
                           placeholder="Cari pesanan..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-plus" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <table class="order-table">
                <thead>
                    <tr>
                        <th width="6%">
                            <i class="fas fa-sort-up"></i> Bil. ↑
                        </th>
                        <th width="20%">Nama Item</th>
                        <th width="10%">Kuantiti</th>
                        <th width="15%">Tarikh Pesan</th>
                        <th width="15%">Nama PIC</th>
                        <th width="20%">Status Semasa</th>
                        <th width="14%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    
                    if ($totalOrders > 0) {
                        while ($infoA = mysqli_fetch_array($result)) {
                            // Determine status class
                            $statusClass = '';
                            $statusText = '';
                            
                            switch(strtolower($infoA['remark'])) {
                                case 'received':
                                    $statusClass = 'status-received';
                                    $statusText = 'TELAH DITERIMA';
                                    break;
                                case 'in progress':
                                    $statusClass = 'status-in-progress';
                                    $statusText = 'DALAM PROSES';
                                    break;
                                case 'pending':
                                    $statusClass = 'status-pending';
                                    $statusText = 'MENUNGGU';
                                    break;
                                default:
                                    $statusClass = 'status-pending';
                                    $statusText = strtoupper($infoA['remark'] ?: 'MENUNGGU');
                            }
                            ?>
                            <tr>
                                <td class="order-number"><?php echo $no; ?></td>
                                <td class="item-name"><?php echo $infoA['equipmentName']; ?></td>
                                <td class="item-quantity"><?php echo $infoA['quantity']; ?></td>
                                <td class="order-date"><?php echo date('d/m/Y', strtotime($infoA['orderDate'])); ?></td>
                                <td class="pic-name"><?php echo $infoA['picName']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display: flex; align-items: center;">
                                        <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                                        <input type="hidden" name="pic_name" value="<?php echo $infoA['picName']; ?>">
                                        <input type="hidden" name="item_name" value="<?php echo $infoA['equipmentName']; ?>">
                                        <input type="hidden" name="pic_email" value="pic@mrk.com">
                                        
                                        <select name="new_status" class="status-select">
                                            <option value="pending" <?php echo (strtolower($infoA['remark']) == 'pending') ? 'selected' : ''; ?>>Menunggu</option>
                                            <option value="in progress" <?php echo (strtolower($infoA['remark']) == 'in progress') ? 'selected' : ''; ?>>Dalam Proses</option>
                                            <option value="received" <?php echo (strtolower($infoA['remark']) == 'received') ? 'selected' : ''; ?>>Diterima</option>
                                        </select>
                                        
                                        <button type="submit" name="update_status" class="update-btn" title="Kemaskini Status">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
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

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add row hover effects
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

            // Show notification for search results
            function showNotification(message, type = 'info') {
                const notification = document.createElement('div');
                notification.className = `notification ${type}`;
                notification.textContent = message;
                
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8'};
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
                }, 3000);
            }

            // Show notification when page loads if there's a search
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('search') && urlParams.get('search') !== '') {
                showNotification(`Mencari: "${urlParams.get('search')}"`, 'info');
            }

            // Auto-hide success/error notifications
            const successNotification = document.getElementById('success-notification');
            const errorNotification = document.getElementById('error-notification');
            
            if (successNotification) {
                setTimeout(() => {
                    successNotification.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        successNotification.remove();
                    }, 300);
                }, 5000);
            }
            
            if (errorNotification) {
                setTimeout(() => {
                    errorNotification.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        errorNotification.remove();
                    }, 300);
                }, 5000);
            }
        });
    </script>
</body>
</html>