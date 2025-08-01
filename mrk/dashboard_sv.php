<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in and is Supervisor
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'Supervisor') {
    header('Location: login.php');
    exit();
}

// Get search parameter
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Get order counts by status
$status_counts = [];

// Count orders by status
$status_query = "SELECT 
                    CASE 
                        WHEN o.remark = 'pending' THEN 'pending'
                        WHEN o.remark = 'in progress' THEN 'in progress'
                        WHEN o.remark = 'received' THEN 'received'
                        WHEN o.remark = 'rejected' THEN 'rejected'
                        ELSE 'pending'
                    END as status,
                    COUNT(*) as count
                 FROM `order` o 
                 GROUP BY status";

$status_result = mysqli_query($con, $status_query);

while ($row = mysqli_fetch_assoc($status_result)) {
    $status_counts[$row['status']] = $row['count'];
}

// Set default values if no data
$pending_count = isset($status_counts['pending']) ? $status_counts['pending'] : 0;
$in_progress_count = isset($status_counts['in progress']) ? $status_counts['in progress'] : 0;
$received_count = isset($status_counts['received']) ? $status_counts['received'] : 0;
$rejected_count = isset($status_counts['rejected']) ? $status_counts['rejected'] : 0;

// Get recent orders for display
$recent_orders_query = "SELECT o.orderID, o.equipmentID, e.equipmentName, o.quantity, o.orderDate, o.picName, o.remark 
                        FROM `order` o 
                        LEFT JOIN equipment e ON o.equipmentID = e.equipmentID 
                        ORDER BY o.orderDate DESC 
                        LIMIT 5";

$recent_orders_result = mysqli_query($con, $recent_orders_query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Utama - MRK Engineering</title>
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

        .search-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            width: 300px;
        }

        .search-input:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }

        .btn-search {
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            padding: 0.5rem 1rem;
        }

        .btn-search:hover {
            background: #2a5298;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .status-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .status-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .status-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .status-card.pending::before {
            background: #dc3545;
        }

        .status-card.in-progress::before {
            background: #ffc107;
        }

        .status-card.received::before {
            background: #28a745;
        }

        .status-card.rejected::before {
            background: #dc3545;
        }

        .status-label {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
        }

        .status-count {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .status-card.pending .status-label {
            color: #dc3545;
        }

        .status-card.pending .status-count {
            color: #dc3545;
        }

        .status-card.in-progress .status-label {
            color: #856404;
        }

        .status-card.in-progress .status-count {
            color: #856404;
        }

        .status-card.received .status-label {
            color: #155724;
        }

        .status-card.received .status-count {
            color: #155724;
        }

        .status-card.rejected .status-label {
            color: #721c24;
        }

        .status-card.rejected .status-count {
            color: #721c24;
        }

        .recent-orders {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }

        .orders-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .orders-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }

        .orders-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }

        .orders-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        .orders-table tbody tr:last-child td {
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

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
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
            
            .search-section {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            
            .search-input {
                width: 100%;
            }
            
            .status-cards {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .orders-table th,
            .orders-table td {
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
                <a href="dashboard_sv.php" class="active">Menu Utama</a>
                <a href="orderHistory2.php">Senarai Pesanan</a>
                <a href="traceOrder2.php" >Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                
                </div>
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
            <h1 class="page-title">Menu Utama</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="search-section">
            <div class="search-control">
                <span class="search-label">Cari</span>
                <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Cari pesanan..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-search">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="status-cards">
            <div class="status-card in-progress">
                <div class="status-label">SEDANG DIPROSES</div>
                <div class="status-count"><?php echo $in_progress_count; ?></div>
            </div>
            
            <div class="status-card received">
                <div class="status-label">TERIMA</div>
                <div class="status-count"><?php echo $received_count; ?></div>
            </div>
            
            <div class="status-card rejected">
                <div class="status-label">TOLAK</div>
                <div class="status-count"><?php echo $rejected_count; ?></div>
            </div>
        </div>

        <div class="recent-orders">
            <h2 class="section-title">Pesanan Terkini</h2>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th width="8%">Bil.</th>
                        <th width="25%">Nama Item</th>
                        <th width="12%">Kuantiti</th>
                        <th width="20%">Tarikh Pesan</th>
                        <th width="20%">Nama PIC</th>
                        <th width="15%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    
                    if (mysqli_num_rows($recent_orders_result) > 0) {
                        while ($infoA = mysqli_fetch_array($recent_orders_result)) {
                            // Determine status class
                            $statusClass = '';
                            $statusText = '';
                            
                            switch(strtolower($infoA['remark'])) {
                                case 'received':
                                case 'telah diterima':
                                    $statusClass = 'status-received';
                                    $statusText = 'TELAH DITERIMA';
                                    break;
                                case 'in progress':
                                case 'dalam proses':
                                    $statusClass = 'status-transit';
                                    $statusText = 'DALAM PROSES';
                                    break;
                                case 'rejected':
                                case 'ditolak':
                                    $statusClass = 'status-rejected';
                                    $statusText = 'DITOLAK';
                                    break;
                                case 'pending':
                                case 'menunggu':
                                    $statusClass = 'status-pending';
                                    $statusText = 'MENUNGGU';
                                    break;
                                default:
                                    $statusClass = 'status-pending';
                                    $statusText = strtoupper($infoA['remark']);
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
                            </tr>
                            <?php
                            $no++;
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="6" class="no-data">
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

        <div class="security-notice">
            <i class="fas fa-shield-alt"></i>
            <strong>Amaran Keselamatan:</strong> Sistem ini adalah untuk kegunaan rasmi sahaja. 
            Akses tanpa kebenaran adalah dilarang.
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add card hover effects
            const cards = document.querySelectorAll('.status-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add row hover effects
            const rows = document.querySelectorAll('.orders-table tbody tr');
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
        });
    </script>
</body>
</html>