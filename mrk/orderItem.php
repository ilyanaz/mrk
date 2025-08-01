<?php
// Sambung ke pangkalan data
require('config.php');

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$records_per_page = isset($_GET['records_per_page']) ? (int)$_GET['records_per_page'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build query with search
$where_clause = "";
if (!empty($search)) {
    $search = mysqli_real_escape_string($con, $search);
    $where_clause = "WHERE equipmentName LIKE '%$search%' OR equipmentID LIKE '%$search%'";
}

// Get total records for pagination
$total_query = "SELECT COUNT(*) as total FROM equipment $where_clause";
$total_result = mysqli_query($con, $total_query);
$total_records = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get data with pagination
$query = "SELECT * FROM equipment $where_clause ORDER BY equipmentID ASC LIMIT $offset, $records_per_page";
$dataA = mysqli_query($con, $query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Barang</title>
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

        .cart-icon {
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            position: relative;
        }

        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
        }

        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .records-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .records-control input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-box input {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 25px;
            width: 300px;
            outline: none;
        }

        .search-box input:focus {
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .table-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        .table th.sortable {
            cursor: pointer;
            position: relative;
        }

        .table th.sortable:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }

        .table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .table tr:hover {
            background-color: #f0f0f0;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            margin-bottom: 0.5rem;
        }

        .quantity-display {
            background-color: #f8f9fa;
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-width: 50px;
            text-align: center;
            font-weight: bold;
        }

        .btn-minus {
            background-color: #dc3545;
            color: white;
            width: 35px;
            height: 35px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-minus:hover {
            background-color: #c82333;
        }

        .btn-plus {
            background-color: #28a745;
            color: white;
            width: 35px;
            height: 35px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-plus:hover {
            background-color: #218838;
        }

        .edit-controls {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-accept {
            background-color: #28a745;
            color: white;
        }

        .btn-accept:hover {
            background-color: #218838;
        }

        .btn-reject {
            background-color: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background-color: #c82333;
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

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .pagination-info {
            color: #666;
        }

        .pagination-controls {
            display: flex;
            gap: 0.5rem;
        }

        .pagination-controls a {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }

        .pagination-controls a:hover {
            background-color: #f0f0f0;
        }

        .pagination-controls a.active {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination-controls a.disabled {
            color: #ccc;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .controls {
                flex-direction: column;
                gap: 1rem;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .table-container {
                overflow-x: auto;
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
                <i class="fas fa-comments chat-icon"></i>
                <div class="cart-icon" onclick="showCart()">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cartBadge">0</span>
                </div>
                <div class="user-info">
                    <span>Ismail</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1 class="page-title">Senarai Barang</h1>

        <!-- Controls -->
        <div class="controls">
            <div class="records-control">
                <span>Papar</span>
                <input type="number" value="<?php echo $records_per_page; ?>" min="5" max="50" 
                       onchange="updateRecordsPerPage(this.value)">
                <span>rekod setiap halaman</span>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <form method="GET" style="display: inline;">
                    <input type="text" name="search" placeholder="Cari..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="records_per_page" value="<?php echo $records_per_page; ?>">
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th class="sortable" onclick="sortTable(0)">Bil. ↑</th>
                        <th class="sortable" onclick="sortTable(1)">ID Barang</th>
                        <th class="sortable" onclick="sortTable(2)">Nama Barang</th>
                        <th class="sortable" onclick="sortTable(3)">Jenis</th>
                        <th class="sortable" onclick="sortTable(5)">Harga (RM)</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = $offset + 1;
                    while ($infoA = mysqli_fetch_array($dataA)) {
                    ?>
                    <tr>
                        <td><?php echo $no; ?></td>
                        <td><?php echo htmlspecialchars($infoA['equipmentID']); ?></td>
                        <td><?php echo htmlspecialchars($infoA['equipmentName']); ?></td>
                        <td><?php echo htmlspecialchars($infoA['equipmentType']); ?></td>
                        <td><?php echo number_format($infoA['price'], 2); ?></td>
                        <td>
                            <div class="action-buttons">
                                <div class="quantity-controls">
                                    <button class="btn btn-minus" onclick="updateQuantity(<?php echo $infoA['equipmentID']; ?>, -1, '<?php echo htmlspecialchars($infoA['equipmentName']); ?>')">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="quantity-display"><?php echo htmlspecialchars($infoA['quantity']); ?></span>
                                    <button class="btn btn-plus" onclick="updateQuantity(<?php echo $infoA['equipmentID']; ?>, 1, '<?php echo htmlspecialchars($infoA['equipmentName']); ?>')">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                              
                            </div>
                        </td>
                    </tr>
                    <?php
                        $no++;
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <div class="pagination-info">
                Menunjukkan halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
            </div>
            <div class="pagination-controls">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&records_per_page=<?php echo $records_per_page; ?>">
                        Sebelumnya
                    </a>
                <?php else: ?>
                    <a class="disabled">Sebelumnya</a>
                <?php endif; ?>

                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&records_per_page=<?php echo $records_per_page; ?>"
                       class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&records_per_page=<?php echo $records_per_page; ?>">
                        Seterusnya
                    </a>
                <?php else: ?>
                    <a class="disabled">Seterusnya</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Cart tracking
        let cartItems = {};
        let cartTotal = 0;

        function updateRecordsPerPage(value) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('records_per_page', value);
            urlParams.set('page', '1'); // Reset to first page
            window.location.search = urlParams.toString();
        }

        function sortTable(columnIndex) {
            // This is a placeholder for sorting functionality
            // You can implement actual sorting logic here
            console.log('Sorting column:', columnIndex);
        }

        // Auto-submit search form when user types
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });

        // Function to update quantity via AJAX
        function updateQuantity(equipmentID, change, equipmentName) {
            fetch('updateQuantity.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'equipment_id=' + equipmentID + '&change=' + change
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the quantity display
                    const quantityDisplay = event.target.closest('.quantity-controls').querySelector('.quantity-display');
                    quantityDisplay.textContent = data.new_quantity;
                    
                    // Update cart
                    updateCart(equipmentID, change, equipmentName);
                    
                    // Show success message
                    showNotification('Kuantiti berjaya dikemaskini!', 'success');
                } else {
                    showNotification('Ralat: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Ralat sistem. Sila cuba lagi.', 'error');
            });
        }

        // Function to update cart
        function updateCart(equipmentID, change, equipmentName) {
            if (!equipmentID[equipmentID]) {
                equipmentID[equipmentID] = {
                    equipmentName: equipmentName,
                    quantity: 0
                };
            }
            
            cartItems[equipmentID].quantity += change;
            
            // Update cart total
            cartTotal += change;
            
            // Update cart badge
            const cartBadge = document.getElementById('cartBadge');
            cartBadge.textContent = Math.abs(cartTotal);
            
            // Show cart badge if there are items
            if (cartTotal !== 0) {
                cartBadge.style.display = 'flex';
            } else {
                cartBadge.style.display = 'none';
            }
        }

        // Function to show cart
        function showCart() {
            if (cartTotal === 0) {
                showNotification('Troli kosong', 'info');
                return;
            }
            
            let cartContent = 'Troli:\n';
            for (let equipmentID in equipmentID) {
                if (equipmentID[equipmentID].quantity !== 0) {
                    cartContent += `${equipmentID[equipmentID].equipmentName}: ${equipmentID[equipmentID].quantity}\n`;
                }
            }
            cartContent += `\nJumlah perubahan: ${cartTotal}`;
            
            alert(cartContent);
        }

        // Function to show notifications
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 2rem;
                border-radius: 5px;
                color: white;
                font-weight: bold;
                z-index: 1000;
                animation: slideIn 0.3s ease-out;
            `;
            
            if (type === 'success') {
                notification.style.backgroundColor = '#28a745';
            } else if (type === 'error') {
                notification.style.backgroundColor = '#dc3545';
            } else if (type === 'info') {
                notification.style.backgroundColor = '#17a2b8';
            }
            
            document.body.appendChild(notification);
            
            // Remove notification after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Add CSS animation for notifications
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>