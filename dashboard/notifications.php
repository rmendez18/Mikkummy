<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../index.php');
    exit;
}

// Obtener notificaciones no leídas
$stmt = $conn->prepare("
    SELECT n.*, u.name as user_name 
    FROM notifications n 
    JOIN users u ON n.user_id = u.id 
    WHERE n.is_read = 0 
    ORDER BY n.created_at DESC
");
$stmt->execute();
$unread_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener todas las notificaciones
$stmt = $conn->prepare("
    SELECT n.*, u.name as user_name 
    FROM notifications n 
    JOIN users u ON n.user_id = u.id 
    ORDER BY n.created_at DESC
");
$stmt->execute();
$all_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .notification-item {
            transition: all 0.3s ease;
        }
        .notification-item:hover {
            background-color: #f8f9fa;
        }
        .notification-item.unread {
            background-color: #e3f2fd;
        }
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        .notification-icon.info { background-color: #17a2b8; color: white; }
        .notification-icon.success { background-color: #28a745; color: white; }
        .notification-icon.warning { background-color: #ffc107; color: black; }
        .notification-icon.error { background-color: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <h1 class="h2">Notificaciones</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" onclick="markAllAsRead()">
                            <i class="fas fa-check-double"></i> Marcar todas como leídas
                        </button>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary active" onclick="filterNotifications('all')">
                                Todas
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="filterNotifications('unread')">
                                No leídas
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Lista de notificaciones -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div id="notifications-list">
                                    <?php foreach ($all_notifications as $notification): ?>
                                    <div class="notification-item p-3 border-bottom <?php echo $notification['is_read'] ? '' : 'unread'; ?>"
                                         data-id="<?php echo $notification['id']; ?>"
                                         data-type="<?php echo $notification['type']; ?>">
                                        <div class="d-flex align-items-center">
                                            <div class="notification-icon <?php echo $notification['type']; ?>">
                                                <i class="fas fa-<?php 
                                                    echo $notification['type'] === 'info' ? 'info-circle' : 
                                                        ($notification['type'] === 'success' ? 'check-circle' : 
                                                        ($notification['type'] === 'warning' ? 'exclamation-triangle' : 'times-circle')); 
                                                ?>"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h5>
                                                <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                <small class="text-muted">
                                                    Para: <?php echo htmlspecialchars($notification['user_name']); ?> | 
                                                    <?php echo date('d/m/Y H:i', strtotime($notification['created_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="ms-3">
                                                <?php if (!$notification['is_read']): ?>
                                                <button class="btn btn-sm btn-outline-primary" onclick="markAsRead(<?php echo $notification['id']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteNotification(<?php echo $notification['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markAsRead(notificationId) {
            fetch('process_notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_read',
                    notification_id: notificationId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notification = document.querySelector(`[data-id="${notificationId}"]`);
                    notification.classList.remove('unread');
                    const markReadBtn = notification.querySelector('.btn-outline-primary');
                    if (markReadBtn) markReadBtn.remove();
                }
            });
        }

        function markAllAsRead() {
            fetch('process_notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_all_read'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                        const markReadBtn = item.querySelector('.btn-outline-primary');
                        if (markReadBtn) markReadBtn.remove();
                    });
                }
            });
        }

        function deleteNotification(notificationId) {
            if (confirm('¿Estás seguro de que deseas eliminar esta notificación?')) {
                fetch('process_notifications.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        notification_id: notificationId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelector(`[data-id="${notificationId}"]`).remove();
                    }
                });
            }
        }

        function filterNotifications(filter) {
            const notifications = document.querySelectorAll('.notification-item');
            notifications.forEach(notification => {
                if (filter === 'all' || (filter === 'unread' && notification.classList.contains('unread'))) {
                    notification.style.display = '';
                } else {
                    notification.style.display = 'none';
                }
            });

            // Actualizar botones activos
            document.querySelectorAll('.btn-group .btn').forEach(btn => {
                btn.classList.remove('active');
                if (btn.textContent.trim().toLowerCase() === filter) {
                    btn.classList.add('active');
                }
            });
        }
    </script>
</body>
</html> 