<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in and is PIC
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'PIC') {
    header('Location: login.php');
    exit();
}

// Get PIC details from database
$pic_email = $_SESSION['email'];
$pic_query = "SELECT * FROM login WHERE email = ?";
$pic_stmt = mysqli_prepare($con, $pic_query);
mysqli_stmt_bind_param($pic_stmt, 's', $pic_email);
mysqli_stmt_execute($pic_stmt);
$pic_result = mysqli_stmt_get_result($pic_stmt);
$pic_data = mysqli_fetch_assoc($pic_result);

// Get PIC's order statistics
$order_stats_query = "SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN remark = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                        SUM(CASE WHEN remark = 'in progress' THEN 1 ELSE 0 END) as in_progress_orders,
                        SUM(CASE WHEN remark = 'received' THEN 1 ELSE 0 END) as received_orders
                     FROM `order` 
                     WHERE picName = ?";

$pic_name = 'Ismail'; // Default PIC name, you can modify this based on your data
$stats_stmt = mysqli_prepare($con, $order_stats_query);
mysqli_stmt_bind_param($stats_stmt, 's', $pic_name);
mysqli_stmt_execute($stats_stmt);
$stats_result = mysqli_stmt_get_result($stats_stmt);
$stats_data = mysqli_fetch_assoc($stats_result);

// Get recent orders for this PIC
$recent_orders_query = "SELECT o.orderID, o.equipmentID, e.equipmentName, o.quantity, o.orderDate, o.remark 
                        FROM `order` o 
                        LEFT JOIN equipment e ON o.equipmentID = e.equipmentID 
                        WHERE o.picName = ?
                        ORDER BY o.orderDate DESC 
                        LIMIT 5";

$recent_stmt = mysqli_prepare($con, $recent_orders_query);
mysqli_stmt_bind_param($recent_stmt, 's', $pic_name);
mysqli_stmt_execute($recent_stmt);
$recent_orders_result = mysqli_stmt_get_result($recent_stmt);

// Mock PIC details (you can replace this with actual database data)
$pic_details = [
    'name' => 'Ismail bin Ahmad',
    'phone' => '+60 12-345 6789',
    'company' => 'MRK Engineering Sdn Bhd',
    'department' => 'Technical Support',
    'position' => 'Person In Charge (PIC)',
    'employee_id' => 'EMP-2024-001',
    'address' => 'No. 123, Jalan Teknologi, Taman Industri, 43000 Kajang, Selangor',
    'email' => $pic_email,
    'join_date' => '2020-03-15',
    'supervisor' => 'Encik Ahmad bin Mohamed',
    'emergency_contact' => '+60 19-876 5432'
];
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

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e8f4fd;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: 700;
        }

        .profile-info h2 {
            color: #1e3c72;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .profile-info p {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .profile-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .detail-item:hover {
            background: #e8f4fd;
            transform: translateY(-1px);
        }

        .detail-icon {
            width: 40px;
            height: 40px;
            background: #1e3c72;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }

        .detail-content h4 {
            color: #1e3c72;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .detail-content p {
            color: #333;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stats-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .stats-header {
            margin-bottom: 2rem;
        }

        .stats-header h3 {
            color: #1e3c72;
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }

        .stats-header p {
            color: #666;
            font-size: 0.9rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .stat-item:hover {
            background: #e8f4fd;
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
            
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .profile-details {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
                <a href="productList.php">Senarai Produk</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
                <a href="productList.php">Senarai Produk</a>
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
            <h1 class="page-title">Menu Utama</h1>
            <p class="page-subtitle">Selamat Datang, <?php echo $pic_details['name']; ?></p>
        </div>

        <div class="dashboard-grid">
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo substr($pic_details['name'], 0, 1); ?>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo $pic_details['name']; ?></h2>
                        <p><?php echo $pic_details['position']; ?></p>
                        <p><?php echo $pic_details['department']; ?></p>
                    </div>
                </div>
                
                <div class="profile-details">
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div class="detail-content">
                            <h4>ID Pekerja</h4>
                            <p><?php echo $pic_details['employee_id']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Telefon</h4>
                            <p><?php echo $pic_details['phone']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Syarikat</h4>
                            <p><?php echo $pic_details['company']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Emel</h4>
                            <p><?php echo $pic_details['email']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Alamat</h4>
                            <p><?php echo $pic_details['address']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Penyelia</h4>
                            <p><?php echo $pic_details['supervisor']; ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Tarikh Sertai</h4>
                            <p><?php echo date('d/m/Y', strtotime($pic_details['join_date'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="detail-content">
                            <h4>Kontak Kecemasan</h4>
                            <p><?php echo $pic_details['emergency_contact']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            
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
            // Add card hover effects
            const cards = document.querySelectorAll('.profile-card, .stats-card, .recent-orders');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add detail item hover effects
            const detailItems = document.querySelectorAll('.detail-item');
            detailItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-1px) scale(1.02)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add stat item hover effects
            const statItems = document.querySelectorAll('.stat-item');
            statItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px) scale(1.05)';
                });
                
                item.addEventListener('mouseleave', function() {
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
        });
    </script>
</body>
</html>