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
            // Add to order_equipment table
            $stmt = mysqli_prepare($con, "INSERT INTO order_equipment (equipmentID, equipmentName, equipmentType, price, quantity) 
                                        SELECT equipmentID, equipmentName, equipmentType, price, 1 
                                        FROM equipment WHERE equipmentID = ?");
            mysqli_stmt_bind_param($stmt, 'i', $equipmentID);
            mysqli_stmt_execute($stmt);
        } elseif ($action === 'remove') {
            // Remove from order_equipment table
            $stmt = mysqli_prepare($con, "DELETE FROM order_equipment WHERE equipmentID = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'i', $equipmentID);
            mysqli_stmt_execute($stmt);
        } elseif ($action === 'update') {
            $quantity = $_POST['quantity'];
            $stmt = mysqli_prepare($con, "UPDATE order_equipment SET quantity = ? WHERE equipmentID = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $quantity, $equipmentID);
            mysqli_stmt_execute($stmt);
        }
        
        header('Location: cart.php');
        exit();
    }
}

// Get cart items
$cart_query = "SELECT oe.*, e.equipmentName, e.equipmentType, e.price 
               FROM order_equipment oe 
               JOIN equipment e ON oe.equipmentID = e.equipmentID";
$cart_result = mysqli_query($con, $cart_query);

$cart_items = [];
$total_items = 0;
$total_price = 0;

while ($item = mysqli_fetch_assoc($cart_result)) {
    $cart_items[] = $item;
    $total_items += $item['quantity'];
    $total_price += ($item['price'] * $item['quantity']);
}

// Get recommended products (equipment not in cart)
$recommended_query = "SELECT * FROM equipment 
                     WHERE equipmentID NOT IN (SELECT equipmentID FROM order_equipment) 
                     ORDER BY RAND() LIMIT 4";
$recommended_result = mysqli_query($con, $recommended_query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - MRK Engineering</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        .header {
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .back-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #666;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .back-btn:hover {
            background: #f0f0f0;
        }

        .header-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .edit-btn {
            background: none;
            border: none;
            color: #1e3c72;
            font-weight: 500;
            cursor: pointer;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }

        .edit-btn:hover {
            background: #e8f4fd;
        }

        .chat-icon {
            position: relative;
            background: #1e3c72;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .chat-badge {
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
        }

        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem;
        }

        .cart-section {
            background: white;
            border-radius: 12px;
            margin-bottom: 2rem;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .empty-cart {
            text-align: center;
            padding: 3rem 2rem;
        }

        .empty-cart-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .empty-cart-icon::before {
            content: '';
            position: absolute;
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
        }

        .empty-cart-icon i {
            font-size: 3rem;
            color: #ff6b35;
            position: relative;
            z-index: 1;
        }

        .empty-cart-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .empty-cart-subtitle {
            color: #666;
            margin-bottom: 2rem;
        }

        .go-shopping-btn {
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .go-shopping-btn:hover {
            transform: translateY(-2px);
        }

        .cart-items {
            padding: 1rem;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            gap: 1rem;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .item-type {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .item-price {
            font-weight: 600;
            color: #dc3545;
            font-size: 1.1rem;
        }

        .item-quantity {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .quantity-btn:hover {
            background: #f8f9fa;
            border-color: #1e3c72;
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 0.25rem;
        }

        .remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .remove-btn:hover {
            background: #c82333;
        }

        .cart-summary {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .summary-row:last-child {
            margin-bottom: 0;
            padding-top: 1rem;
            border-top: 1px solid #f0f0f0;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .checkout-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.3s;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
        }

        .recommended-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 1rem;
            text-align: center;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .product-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .product-card:hover {
            transform: translateY(-4px);
        }

        .product-image {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            position: relative;
        }

        .discount-badge {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: #dc3545;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .product-info {
            padding: 1rem;
        }

        .product-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .product-price {
            font-weight: 600;
            color: #dc3545;
            font-size: 1.1rem;
        }

        .add-to-cart-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            margin-top: 0.5rem;
            transition: background 0.3s;
        }

        .add-to-cart-btn:hover {
            background: #218838;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0.5rem;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="header-content">
            <div class="header-left">
                <button class="back-btn" onclick="history.back()">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <h1 class="header-title">Shopping Cart</h1>
            </div>
            <div class="header-right">
                <button class="edit-btn">Edit</button>
                <div class="chat-icon">
                    <i class="fas fa-comments"></i>
                    <span class="chat-badge">68</span>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <?php if (empty($cart_items)): ?>
            <!-- Empty Cart -->
            <div class="cart-section">
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h2 class="empty-cart-title">Oops, Your Shopping Cart is Empty</h2>
                    <p class="empty-cart-subtitle">Browse our awesome deals now!</p>
                    <button class="go-shopping-btn" onclick="window.location.href='productList.php'">
                        Go Shopping Now
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- Cart Items -->
            <div class="cart-section">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <i class="fas fa-tools"></i>
                            </div>
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['equipmentName']); ?></div>
                                <div class="item-type"><?php echo htmlspecialchars($item['equipmentType'] ?: 'No Type'); ?></div>
                                <div class="item-price">RM <?php echo number_format($item['price'], 2); ?></div>
                            </div>
                            <div class="item-quantity">
                                <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['equipmentID']; ?>, -1)">-</button>
                                <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                       min="1" onchange="updateQuantity(<?php echo $item['equipmentID']; ?>, this.value)">
                                <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['equipmentID']; ?>, 1)">+</button>
                            </div>
                            <button class="remove-btn" onclick="removeItem(<?php echo $item['equipmentID']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Cart Summary -->
            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal (<?php echo $total_items; ?> items)</span>
                    <span>RM <?php echo number_format($total_price, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>FREE</span>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <span>RM <?php echo number_format($total_price, 2); ?></span>
                </div>
                <button class="checkout-btn" onclick="checkout()">
                    <i class="fas fa-shopping-bag"></i> Checkout Now
                </button>
            </div>
        <?php endif; ?>

        <!-- Recommended Products -->
        <div class="recommended-section">
            <h2 class="section-title">You May Also Like</h2>
            <div class="products-grid">
                <?php while ($product = mysqli_fetch_assoc($recommended_result)): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <i class="fas fa-tools"></i>
                            <div class="discount-badge">-<?php echo rand(20, 50); ?>%</div>
                        </div>
                        <div class="product-info">
                            <div class="product-name"><?php echo htmlspecialchars($product['equipmentName']); ?></div>
                            <div class="product-price">RM <?php echo number_format($product['price'], 2); ?></div>
                            <button class="add-to-cart-btn" onclick="addToCart(<?php echo $product['equipmentID']; ?>)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <script>
        function updateQuantity(equipmentID, change) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="equipmentID" value="${equipmentID}">
                <input type="hidden" name="quantity" value="${change}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function removeItem(equipmentID) {
            if (confirm('Are you sure you want to remove this item?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="equipmentID" value="${equipmentID}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function addToCart(equipmentID) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="equipmentID" value="${equipmentID}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function checkout() {
            if (confirm('Proceed to checkout?')) {
                alert('Checkout functionality will be implemented here!');
            }
        }
    </script>
</body>
</html>