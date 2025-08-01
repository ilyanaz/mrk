<?php
// Sambung ke pangkalan data
require('config.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

// Get user position for different chat access
$user_position = $_SESSION['position'];
$user_email = $_SESSION['email'];

// Get chat conversations based on user role
if ($user_position === 'PIC') {
    // PIC can see chats with supervisors and admins
    $chat_query = "SELECT DISTINCT 
                    c.conversation_id,
                    c.last_message,
                    c.last_message_time,
                    c.unread_count,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_email
                        ELSE c.user1_email
                    END as other_user_email,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_position
                        ELSE c.user1_position
                    END as other_user_position
                   FROM chat_conversations c
                   WHERE c.user1_email = ? OR c.user2_email = ?
                   ORDER BY c.last_message_time DESC";
    $chat_stmt = mysqli_prepare($con, $chat_query);
    mysqli_stmt_bind_param($chat_stmt, 'ssss', $user_email, $user_email, $user_email, $user_email);
    mysqli_stmt_execute($chat_stmt);
    $chat_result = mysqli_stmt_get_result($chat_stmt);
} elseif ($user_position === 'Supervisor') {
    // Supervisor can see chats with PICs and admins
    $chat_query = "SELECT DISTINCT 
                    c.conversation_id,
                    c.last_message,
                    c.last_message_time,
                    c.unread_count,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_email
                        ELSE c.user1_email
                    END as other_user_email,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_position
                        ELSE c.user1_position
                    END as other_user_position
                   FROM chat_conversations c
                   WHERE c.user1_email = ? OR c.user2_email = ?
                   ORDER BY c.last_message_time DESC";
    $chat_stmt = mysqli_prepare($con, $chat_query);
    mysqli_stmt_bind_param($chat_stmt, 'ssss', $user_email, $user_email, $user_email, $user_email);
    mysqli_stmt_execute($chat_stmt);
    $chat_result = mysqli_stmt_get_result($chat_stmt);
} else {
    // Admin can see all chats
    $chat_query = "SELECT DISTINCT 
                    c.conversation_id,
                    c.last_message,
                    c.last_message_time,
                    c.unread_count,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_email
                        ELSE c.user1_email
                    END as other_user_email,
                    CASE 
                        WHEN c.user1_email = ? THEN c.user2_position
                        ELSE c.user1_position
                    END as other_user_position
                   FROM chat_conversations c
                   WHERE c.user1_email = ? OR c.user2_email = ?
                   ORDER BY c.last_message_time DESC";
    $chat_stmt = mysqli_prepare($con, $chat_query);
    mysqli_stmt_bind_param($chat_stmt, 'ssss', $user_email, $user_email, $user_email, $user_email);
    mysqli_stmt_execute($chat_stmt);
    $chat_result = mysqli_stmt_get_result($chat_stmt);
}

// Get user details for display
$user_details = [
    'PIC' => ['name' => 'Ismail bin Ahmad', 'icon' => '👤', 'color' => '#1e3c72'],
    'Supervisor' => ['name' => 'Encik Ahmad bin Mohamed', 'icon' => '👨‍💼', 'color' => '#28a745'],
    'Admin' => ['name' => 'Admin MRK', 'icon' => '👑', 'color' => '#dc3545']
];
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chats - MRK Engineering</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .status-bar {
            background: #000;
            color: white;
            padding: 0.5rem 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
        }

        .status-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-right {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .nav-bar {
            background: white;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 1px solid #e9ecef;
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
            background: #f8f9fa;
        }

        .nav-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
        }

        .chat-list {
            background: white;
        }

        .chat-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.3s;
            gap: 1rem;
        }

        .chat-item:hover {
            background: #f8f9fa;
        }

        .chat-item:last-child {
            border-bottom: none;
        }

        .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            position: relative;
        }

        .chat-avatar.pic {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
        }

        .chat-avatar.supervisor {
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .chat-avatar.admin {
            background: linear-gradient(135deg, #dc3545, #c82333);
        }

        .chat-avatar.system {
            background: linear-gradient(135deg, #ffc107, #e0a800);
        }

        .chat-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .chat-content {
            flex: 1;
            min-width: 0;
        }

        .chat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.25rem;
        }

        .chat-name {
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-time {
            font-size: 0.8rem;
            color: #666;
            white-space: nowrap;
        }

        .chat-preview {
            color: #666;
            font-size: 0.85rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chat-status {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #28a745;
        }

        .status-indicator.offline {
            background: #6c757d;
        }

        .chat-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.25rem;
        }

        .pin-icon {
            color: #666;
            font-size: 0.8rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #666;
        }

        .empty-icon {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .empty-subtitle {
            color: #666;
            margin-bottom: 2rem;
        }

        .new-chat-btn {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .new-chat-btn:hover {
            transform: translateY(-2px);
        }

        .system-notification {
            background: #e8f4fd;
            border: 1px solid #b3d9f2;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem;
            text-align: center;
        }

        .system-notification i {
            color: #1e3c72;
            margin-right: 0.5rem;
        }

        @media (max-width: 768px) {
            .nav-bar {
                padding: 0.75rem;
            }
            
            .chat-item {
                padding: 0.75rem;
            }
            
            .chat-avatar {
                width: 45px;
                height: 45px;
                font-size: 1.3rem;
            }
        }
    </style>
</head>

<body>
    <!-- Status Bar -->
    <div class="status-bar">
        <div class="status-left">
            <span>9:22</span>
            <i class="fas fa-arrow-up"></i>
        </div>
        <div class="status-right">
            <i class="fas fa-signal"></i>
            <i class="fas fa-wifi"></i>
            <span>68%</span>
        </div>
    </div>

    <!-- Navigation Bar -->
    <div class="nav-bar">
        <button class="back-btn" onclick="history.back()">
            <i class="fas fa-arrow-left"></i>
        </button>
        <h1 class="nav-title">Chats</h1>
    </div>

    <!-- System Notification -->
    <div class="system-notification">
        <i class="fas fa-info-circle"></i>
        <strong>MRK Engineering Support:</strong> Welcome to our chat system. Get instant help from supervisors and administrators.
    </div>

    <!-- Chat List -->
    <div class="chat-list">
        <?php if (mysqli_num_rows($chat_result) > 0): ?>
            <?php while ($chat = mysqli_fetch_assoc($chat_result)): ?>
                <?php 
                $other_user = $chat['other_user_email'];
                $other_position = $chat['other_user_position'];
                $last_message = $chat['last_message'] ?: 'No messages yet';
                $last_time = $chat['last_message_time'] ? date('d/m', strtotime($chat['last_message_time'])) : '';
                $unread = $chat['unread_count'] ?: 0;
                
                // Determine avatar class and icon
                $avatar_class = strtolower($other_position);
                $avatar_icon = $user_details[$other_position]['icon'] ?? '👤';
                $user_name = $user_details[$other_position]['name'] ?? $other_user;
                ?>
                
                <div class="chat-item" onclick="openChat('<?php echo $chat['conversation_id']; ?>')">
                    <div class="chat-avatar <?php echo $avatar_class; ?>">
                        <?php echo $avatar_icon; ?>
                        <?php if ($unread > 0): ?>
                            <div class="chat-badge"><?php echo $unread; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="chat-content">
                        <div class="chat-header">
                            <div class="chat-name"><?php echo $user_name; ?></div>
                            <div class="chat-time"><?php echo $last_time; ?></div>
                        </div>
                        
                        <div class="chat-preview">
                            <div class="chat-status">
                                <div class="status-indicator <?php echo $unread > 0 ? '' : 'offline'; ?>"></div>
                            </div>
                            <span><?php echo htmlspecialchars($last_message); ?></span>
                        </div>
                    </div>
                    
                    <div class="chat-actions">
                        <i class="fas fa-thumbtack pin-icon"></i>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h2 class="empty-title">No Chats Yet</h2>
                <p class="empty-subtitle">Start a conversation with your supervisors or administrators</p>
                <button class="new-chat-btn" onclick="startNewChat()">
                    <i class="fas fa-plus"></i> Start New Chat
                </button>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function openChat(conversationId) {
            // Redirect to individual chat page
            window.location.href = `chat_room.php?conversation=${conversationId}`;
        }

        function startNewChat() {
            // Show new chat modal or redirect to contact list
            alert('New chat functionality will be implemented here!');
        }

        // Add hover effects
        document.addEventListener('DOMContentLoaded', function() {
            const chatItems = document.querySelectorAll('.chat-item');
            chatItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>