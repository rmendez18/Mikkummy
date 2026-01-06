<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Verificar que el usuario tenga permisos de administrador
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit();
}

// Obtener mensajes de chat agrupados por usuario
try {
    $stmt = $conn->query("
        SELECT 
            m.*,
            u.fullname as user_name,
            u.email as user_email,
            u.profile_image,
            (
                SELECT message 
                FROM messages_chat 
                WHERE user_id = m.user_id 
                ORDER BY created_at DESC 
                LIMIT 1
            ) as last_message,
            (
                SELECT created_at 
                FROM messages_chat 
                WHERE user_id = m.user_id 
                ORDER BY created_at DESC 
                LIMIT 1
            ) as last_message_time
        FROM messages_chat m
        LEFT JOIN users u ON m.user_id = u.id
        GROUP BY m.user_id
        ORDER BY last_message_time DESC
    ");
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error al obtener chats: " . $e->getMessage());
    $chats = [];
}

// Función para obtener mensajes de un usuario específico
function getMessagesByUserId($userId) {
    global $conn;
    try {
        $stmt = $conn->prepare("
            SELECT m.*, u.fullname as user_name, u.profile_image
            FROM messages_chat m
            LEFT JOIN users u ON m.user_id = u.id
            WHERE m.user_id = ?
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error al obtener mensajes: " . $e->getMessage());
        return [];
    }
}

// Función para obtener la ruta correcta de la imagen
function getProfileImagePath($image) {
    if (empty($image)) {
        return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2NjY2NjYyI+PHBhdGggZD0iTTEyIDJDNi40OCAyIDIgNi40OCAyIDEyczQuNDggMTAgMTAgMTAgMTAtNC40OCAxMC0xMFMxNy41MiAyIDEyIDJ6bTAgM2MyLjY3IDAgNC44NCAyLjE3IDQuODQgNC44NCAwIDIuNjctMi4xNyA0Ljg0LTQuODQgNC44NC0yLjY3IDAtNC44NC0yLjE3LTQuODQtNC44NCAwLTIuNjcgMi4xNy00Ljg0IDQuODQtNC44NHptMCAxMmM0LjQyIDAgOC4xNy0yLjIyIDkuNTQtNS41NUgxMi4wMWMtMi4yMiAwLTQuMTctMS4yMi01LjI4LTMuMDItLjI4LS40NS0uNDUtLjk1LS40NS0xLjQ4IDAtMS4zOCAxLjEyLTIuNSAyLjUtMi41aDEyLjUxYy0xLjM3LTMuMzMtNS4xMi01LjU1LTkuNTQtNS41NS0zLjMzIDAtNi4yNyAxLjM4LTguNDUgMy42Mi0yLjE4IDIuMjQtMy42IDUuMDgtMy42IDguMzggMCAzLjMgMS40MiA2LjE0IDMuNiA4LjM4IDIuMTggMi4yNCA1LjEyIDMuNjIgOC40NSAzLjYyIDQuNDIgMCA4LjE3LTIuMjIgOS41NC01LjU1SDIuNDZjMS4zNyAzLjMzIDUuMTIgNS41NSA5LjU0IDUuNTUgMy4zMyAwIDYuMjctMS4zOCA4LjQ1LTMuNjIgMi4xOC0yLjI0IDMuNi01LjA4IDMuNi04LjM4IDAtMy4zLTEuNDItNi4xNC0zLjYtOC4zOC0yLjE4LTIuMjQtNS4xMi0zLjYyLTguNDUtMy42MnoiLz48L3N2Zz4=';
    }
    
    // Verificar si la imagen existe en el directorio de perfiles
    $profilePath = '../uploads/profiles/' . $image;
    if (file_exists($profilePath)) {
        return $profilePath;
    }
    
    return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2NjY2NjYyI+PHBhdGggZD0iTTEyIDJDNi40OCAyIDIgNi40OCAyIDEyczQuNDggMTAgMTAgMTAgMTAtNC40OCAxMC0xMFMxNy41MiAyIDEyIDJ6bTAgM2MyLjY3IDAgNC44NCAyLjE3IDQuODQgNC44NCAwIDIuNjctMi4xNyA0Ljg0LTQuODQgNC44NC0yLjY3IDAtNC44NC0yLjE3LTQuODQtNC44NCAwLTIuNjcgMi4xNy00Ljg0IDQuODQtNC44NHptMCAxMmM0LjQyIDAgOC4xNy0yLjIyIDkuNTQtNS41NUgxMi4wMWMtMi4yMiAwLTQuMTctMS4yMi01LjI4LTMuMDItLjI4LS40NS0uNDUtLjk1LS40NS0xLjQ4IDAtMS4zOCAxLjEyLTIuNSAyLjUtMi41aDEyLjUxYy0xLjM3LTMuMzMtNS4xMi01LjU1LTkuNTQtNS41NS0zLjMzIDAtNi4yNyAxLjM4LTguNDUgMy42Mi0yLjE4IDIuMjQtMy42IDUuMDgtMy42IDguMzggMCAzLjMgMS40MiA2LjE0IDMuNiA4LjM4IDIuMTggMi4yNCA1LjEyIDMuNjIgOC40NSAzLjYyIDQuNDIgMCA4LjE3LTIuMjIgOS41NC01LjU1SDIuNDZjMS4zNyAzLjMzIDUuMTIgNS41NSA5LjU0IDUuNTUgMy4zMyAwIDYuMjctMS4zOCA4LjQ1LTMuNjIgMi4xOC0yLjI0IDMuNi01LjA4IDMuNi04LjM4IDAtMy4zLTEuNDItNi4xNC0zLjYtOC4zOC0yLjE4LTIuMjQtNS4xMi0zLjYyLTguNDUtMy42MnoiLz48L3N2Zz4=';
}

// Función para obtener el ícono de usuario
function getUserIcon() {
    return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2NjY2NjYyI+PHBhdGggZD0iTTEyIDJDNi40OCAyIDIgNi40OCAyIDEyczQuNDggMTAgMTAgMTAgMTAtNC40OCAxMC0xMFMxNy41MiAyIDEyIDJ6bTAgM2MyLjY3IDAgNC44NCAyLjE3IDQuODQgNC44NCAwIDIuNjctMi4xNyA0Ljg0LTQuODQgNC44NC0yLjY3IDAtNC44NC0yLjE3LTQuODQtNC44NCAwLTIuNjcgMi4xNy00Ljg0IDQuODQtNC44NHptMCAxMmM0LjQyIDAgOC4xNy0yLjIyIDkuNTQtNS41NUgxMi4wMWMtMi4yMiAwLTQuMTctMS4yMi01LjI4LTMuMDItLjI4LS40NS0uNDUtLjk1LS40NS0xLjQ4IDAtMS4zOCAxLjEyLTIuNSAyLjUtMi41aDEyLjUxYy0xLjM3LTMuMzMtNS4xMi01LjU1LTkuNTQtNS41NS0zLjMzIDAtNi4yNyAxLjM4LTguNDUgMy42Mi0yLjE4IDIuMjQtMy42IDUuMDgtMy42IDguMzggMCAzLjMgMS40MiA2LjE0IDMuNiA4LjM4IDIuMTggMi4yNCA1LjEyIDMuNjIgOC40NSAzLjYyIDQuNDIgMCA4LjE3LTIuMjIgOS41NC01LjU1SDIuNDZjMS4zNyAzLjMzIDUuMTIgNS41NSA5LjU0IDUuNTUgMy4zMyAwIDYuMjctMS4zOCA4LjQ1LTMuNjIgMi4xOC0yLjI0IDMuNi01LjA4IDMuNi04LjM4IDAtMy4zLTEuNDItNi4xNC0zLjYtOC4zOC0yLjE4LTIuMjQtNS4xMi0zLjYyLTguNDUtMy42MnoiLz48L3N2Zz4=';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <!-- Agregar SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Estilos del Dashboard */
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background-color: var(--dark-color);
            color: white;
            padding: 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 20px;
        }

        .nav-link {
            color: var(--light-color) !important;
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
        }

        .nav-link iconify-icon {
            margin-right: 10px;
        }

        /* Estilos del Chat */
        .chat-container {
            display: flex;
            height: calc(100vh - 100px);
            background: #f0f2f5;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .chat-sidebar {
            width: 350px;
            background: white;
            border-right: 1px solid #ddd;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            padding: 15px;
            background: #f0f2f5;
            border-bottom: 1px solid #ddd;
        }

        .chat-search {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .chat-search input {
            width: 100%;
            padding: 8px 12px;
            border: none;
            border-radius: 20px;
            background: #f0f2f5;
        }

        .chat-list {
            flex: 1;
            overflow-y: auto;
        }

        .chat-item {
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 1px solid #f0f2f5;
            position: relative;
        }

        .chat-item:hover {
            background: #f0f2f5;
        }

        .chat-item.active {
            background: #f0f2f5;
        }

        .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .chat-info {
            flex: 1;
        }

        .chat-name {
            font-weight: 500;
            margin-bottom: 3px;
        }

        .chat-preview {
            font-size: 0.9em;
            color: #667781;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f0f2f5;
        }

        .chat-main-header {
            padding: 15px;
            background: #f0f2f5;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid #ddd;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 15px;
            margin-bottom: 10px;
            position: relative;
        }

        .message.user {
            background: #DCF8C6;
            align-self: flex-end;
            border-bottom-right-radius: 5px;
        }

        .message.bot {
            background: white;
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .message-time {
            font-size: 0.7em;
            color: #667781;
            margin-top: 5px;
            text-align: right;
        }

        .chat-input {
            padding: 15px;
            background: white;
            border-top: 1px solid #ddd;
            display: flex;
            gap: 10px;
        }

        .chat-input input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 20px;
            outline: none;
        }

        .chat-input button {
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .chat-input button:hover {
            background: #ff5252;
        }

        /* Estilos para el scrollbar */
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 3px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Animación para nuevos mensajes */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .new-message {
            animation: slideIn 0.3s ease-out;
        }

        /* Estilos para notificaciones */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        .chat-item.unread {
            background: #f0f2f5;
        }

        .chat-item.unread .chat-name {
            font-weight: bold;
        }

        .chat-item.unread .chat-preview {
            color: var(--primary-color);
        }

        /* Animación para nuevos mensajes */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .new-message {
            animation: pulse 0.5s ease-in-out;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="text-center mb-4">
                <img src="../images/logo.jpeg" alt="logo" height="60">
            </div>
            <nav class="nav flex-column">
                <a class="nav-link" href="index.php">
                    <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                    Dashboard
                </a>
                <a class="nav-link" href="users.php">
                    <iconify-icon icon="mdi:account-group"></iconify-icon>
                    Usuarios
                </a>
                <a class="nav-link" href="pets.php">
                    <iconify-icon icon="mdi:paw"></iconify-icon>
                    Mascotas
                </a>
                <a class="nav-link" href="appointments.php">
                    <iconify-icon icon="mdi:calendar"></iconify-icon>
                    Citas
                </a>
                <a class="nav-link" href="services.php">
                    <iconify-icon icon="mdi:medical-bag"></iconify-icon>
                    Servicios
                </a>
                <a class="nav-link" href="products.php">
                    <iconify-icon icon="mdi:shopping"></iconify-icon>
                    Productos
                </a>
                <a class="nav-link" href="orders.php">
                    <iconify-icon icon="mdi:cart"></iconify-icon>
                    Pedidos
                </a>
                <a class="nav-link" href="marketing.php">
                    <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                    Marketing
                </a>
                <a class="nav-link active" href="chat.php">
                    <iconify-icon icon="mdi:chat"></iconify-icon>
                    Chat
                </a>
                <a class="nav-link" href="settings.php">
                    <iconify-icon icon="mdi:cog"></iconify-icon>
                    Configuración
                </a>
                <a class="nav-link" href="../logout.php">
                    <iconify-icon icon="mdi:logout"></iconify-icon>
                    Cerrar Sesión
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="chat-container">
                <!-- Sidebar -->
                <div class="chat-sidebar">
                    <div class="chat-header">
                        <h5 class="mb-0">Chats</h5>
                    </div>
                    <div class="chat-search">
                        <input type="text" placeholder="Buscar o iniciar nuevo chat" id="chatSearch">
                    </div>
                    <div class="chat-list" id="chatList">
                        <?php foreach ($chats as $chat): ?>
                        <div class="chat-item" data-user-id="<?php echo $chat['user_id']; ?>">
                            <img src="<?php echo getUserIcon(); ?>" 
                                 alt="<?php echo htmlspecialchars($chat['user_name']); ?>" 
                                 class="chat-avatar">
                            <div class="chat-info">
                                <div class="chat-name"><?php echo htmlspecialchars($chat['user_name']); ?></div>
                                <div class="chat-preview"><?php echo htmlspecialchars(substr($chat['last_message'], 0, 50)); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Main Chat Area -->
                <div class="chat-main">
                    <div class="chat-main-header">
                        <img src="<?php echo getUserIcon(); ?>" 
                             alt="" class="chat-avatar" id="currentUserAvatar">
                        <div class="chat-info">
                            <div class="chat-name" id="currentUserName"></div>
                            <div class="chat-preview" id="currentUserStatus">En línea</div>
                        </div>
                    </div>
                    <div class="chat-messages" id="chatMessages">
                        <!-- Los mensajes se cargarán dinámicamente aquí -->
                    </div>
                    <div class="chat-input">
                        <input type="text" id="messageInput" placeholder="Escribe un mensaje...">
                        <button id="sendButton">Enviar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentUserId = null;
        let lastMessageId = 0;
        let messageCheckInterval;
        let isCheckingMessages = false;
        let chatCleanupInterval;
        let lastActivityTime = Date.now();
        let inactivityTimeout = 3600000; // 1 hora en milisegundos

        // Inicializar el chat
        document.addEventListener('DOMContentLoaded', function() {
            initializeChat();
            startInactivityCheck();
        });

        function startInactivityCheck() {
            // Verificar inactividad cada minuto
            setInterval(() => {
                const currentTime = Date.now();
                if (currentTime - lastActivityTime >= inactivityTimeout) {
                    clearChat();
                }
            }, 60000); // Verificar cada minuto
        }

        function updateActivityTime() {
            lastActivityTime = Date.now();
        }

        function clearChat() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.innerHTML = `
                    <div class="text-center p-4">
                        <p class="text-muted">El chat ha sido limpiado por inactividad</p>
                        <p class="text-muted">Los mensajes anteriores se mantienen en el historial</p>
                    </div>
                `;
            }
        }

        // Agregar listeners de actividad
        document.addEventListener('mousemove', updateActivityTime);
        document.addEventListener('keypress', updateActivityTime);
        document.addEventListener('click', updateActivityTime);

        function initializeChat() {
            // Autoajuste del textarea
            const messageInput = document.getElementById('messageInput');
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // Manejar clic en chat items
            document.querySelectorAll('.chat-item').forEach(item => {
                item.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    selectChat(userId);
                });
            });

            // Manejar búsqueda
            document.getElementById('chatSearch').addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                document.querySelectorAll('.chat-item').forEach(item => {
                    const name = item.querySelector('.chat-name').textContent.toLowerCase();
                    const preview = item.querySelector('.chat-preview').textContent.toLowerCase();
                    if (name.includes(searchTerm) || preview.includes(searchTerm)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        function selectChat(userId) {
            if (currentUserId === userId) return;
            
            currentUserId = userId;
            updateActivityTime(); // Actualizar tiempo de actividad al seleccionar chat
            
            const chatItem = document.querySelector(`.chat-item[data-user-id="${userId}"]`);
            
            // Actualizar header
            document.getElementById('currentUserAvatar').src = '<?php echo getUserIcon(); ?>';
            document.getElementById('currentUserName').textContent = chatItem.querySelector('.chat-name').textContent;
            
            // Actualizar estado activo
            document.querySelectorAll('.chat-item').forEach(item => item.classList.remove('active'));
            chatItem.classList.add('active');
            
            // Cargar mensajes
            loadMessages();
            startMessageCheck();
        }

        async function loadMessages() {
            if (!currentUserId) return;
            
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.innerHTML = '';
            
            // Mostrar indicador de carga
            chatMessages.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"></div></div>';
            
            try {
                const response = await fetch(`get_messages.php?user_id=${currentUserId}&last_message_id=0`);
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                
                const data = await response.json();
                if (data.success) {
                    chatMessages.innerHTML = ''; // Limpiar el indicador de carga
                    data.messages.forEach(message => {
                        appendMessage(message);
                        lastMessageId = Math.max(lastMessageId, message.id);
                    });
                    // Scroll al último mensaje
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                } else {
                    throw new Error(data.message || 'Error al cargar los mensajes');
                }
            } catch (error) {
                console.error('Error:', error);
                chatMessages.innerHTML = `
                    <div class="alert alert-danger">
                        <iconify-icon icon="mdi:alert-circle"></iconify-icon>
                        ${error.message}
                    </div>
                `;
            }
        }

        function startMessageCheck() {
            if (messageCheckInterval) {
                clearInterval(messageCheckInterval);
            }
            messageCheckInterval = setInterval(checkNewMessages, 3000);
        }

        async function checkNewMessages() {
            if (!currentUserId || isCheckingMessages) return;
            
            isCheckingMessages = true;
            try {
                const response = await fetch(`get_messages.php?user_id=${currentUserId}&last_message_id=${lastMessageId}`);
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                
                const data = await response.json();
                if (data.success && data.messages.length > 0) {
                    data.messages.forEach(message => {
                        appendMessage(message);
                        lastMessageId = Math.max(lastMessageId, message.id);
                    });
                    // Scroll al último mensaje
                    const chatMessages = document.getElementById('chatMessages');
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
            } catch (error) {
                console.error('Error:', error);
            } finally {
                isCheckingMessages = false;
            }
        }

        function appendMessage(message) {
            const chatMessages = document.getElementById('chatMessages');
            const messageContainer = document.createElement('div');
            
            const isUserMessage = message.is_from_user === '1' || message.is_from_user === 1;
            const isAdminMessage = message.is_from_admin === '1' || message.is_from_admin === 1;
            
            messageContainer.className = `message-container ${isUserMessage ? 'user' : 'admin'}`;
            
            const time = new Date(message.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            
            let messageContent = `
                <div class="message-bubble ${isUserMessage ? 'user' : 'admin'}">
                    ${message.message}
                    <div class="message-time">${time}</div>
                </div>
            `;
            
            if (isUserMessage) {
                messageContent = `
                    <img src="<?php echo getUserIcon(); ?>" 
                         alt="${message.user_name}" 
                         class="message-avatar">
                    ${messageContent}
                `;
            }
            
            messageContainer.innerHTML = messageContent;
            chatMessages.appendChild(messageContainer);
            
            // Asegurar que el mensaje sea visible
            messageContainer.scrollIntoView({ behavior: 'smooth', block: 'end' });
        }

        async function sendMessage() {
            updateActivityTime(); // Actualizar tiempo de actividad al enviar mensaje
            if (!currentUserId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor, selecciona un chat primero'
                });
                return;
            }
            
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor, escribe un mensaje'
                });
                return;
            }
            
            try {
                // Enviar mensaje del usuario
                const response = await fetch('send_customer_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        message: message,
                        user_id: currentUserId,
                        is_from_user: 0,
                        is_from_admin: 1
                    })
                });
                
                const data = await response.json();
                
                if (!response.ok) {
                    throw new Error(data.message || 'Error en la respuesta del servidor');
                }
                
                if (data.success) {
                    // Limpiar el input
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                    
                    // Crear y mostrar el mensaje del usuario
                    const messageData = {
                        id: data.data.id,
                        message: message,
                        created_at: new Date().toISOString(),
                        is_from_user: 0,
                        is_from_admin: 1,
                        user_name: '<?php echo $_SESSION['user_name'] ?? 'Admin'; ?>'
                    };
                    
                    appendMessage(messageData);
                    lastMessageId = Math.max(lastMessageId, messageData.id);
                    
                    // Obtener respuesta del chatbot
                    const botResponse = await fetch('chatbot_response.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            message: message,
                            userName: document.getElementById('currentUserName').textContent
                        })
                    });
                    
                    const botData = await botResponse.json();
                    
                    if (botData.success) {
                        // Simular un pequeño retraso para que parezca más natural
                        setTimeout(async () => {
                            // Enviar respuesta del bot
                            const botMessageResponse = await fetch('send_customer_message.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    message: botData.message,
                                    user_id: currentUserId,
                                    is_from_user: 0,
                                    is_from_admin: 1
                                })
                            });
                            
                            const botMessageData = await botMessageResponse.json();
                            
                            if (botMessageData.success) {
                                // Crear y mostrar el mensaje del bot
                                const botMessage = {
                                    id: botMessageData.data.id,
                                    message: botData.message,
                                    created_at: new Date().toISOString(),
                                    is_from_user: 0,
                                    is_from_admin: 1,
                                    user_name: 'Asistente Virtual'
                                };
                                
                                appendMessage(botMessage);
                                lastMessageId = Math.max(lastMessageId, botMessage.id);
                            }
                        }, 1000);
                    }
                    
                    // Scroll al último mensaje
                    const chatMessages = document.getElementById('chatMessages');
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                    
                    // Actualizar la vista previa en la lista de chats
                    const chatItem = document.querySelector(`.chat-item[data-user-id="${currentUserId}"]`);
                    if (chatItem) {
                        const preview = chatItem.querySelector('.chat-preview');
                        if (preview) {
                            preview.textContent = message;
                        }
                    }
                } else {
                    throw new Error(data.message || 'Error al enviar el mensaje');
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Ocurrió un error al enviar el mensaje'
                });
            }
        }

        // Manejar envío con Enter
        document.getElementById('messageInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        function toggleChatMinimize() {
            const chatMain = document.querySelector('.chat-main');
            const minimizeBtn = document.querySelector('.minimize-btn iconify-icon');
            
            chatMain.classList.toggle('minimized');
            
            if (chatMain.classList.contains('minimized')) {
                minimizeBtn.setAttribute('icon', 'mdi:chevron-up');
            } else {
                minimizeBtn.setAttribute('icon', 'mdi:chevron-down');
            }
        }

        // Limpiar intervalos cuando se desmonte el componente
        window.addEventListener('beforeunload', function() {
            if (messageCheckInterval) {
                clearInterval(messageCheckInterval);
            }
            if (chatCleanupInterval) {
                clearInterval(chatCleanupInterval);
            }
        });
    </script>
</body>
</html> 