<?php
// Obtener notificaciones no leídas
$stmt = $conn->prepare("
    SELECT n.*, u.fullname as user_name 
    FROM notifications n 
    JOIN users u ON n.user_id = u.id 
    WHERE n.is_read = 0 
    ORDER BY n.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$unread_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Menú de notificaciones -->
<div class="dropdown">
    <a class="nav-link dropdown-toggle position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell"></i>
        <?php if (count($unread_notifications) > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
            <?php echo count($unread_notifications); ?>
        </span>
        <?php endif; ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end notification-dropdown" style="width: 350px; max-height: 500px; overflow-y: auto;">
        <li>
            <div class="dropdown-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Notificaciones</h6>
                <?php if (count($unread_notifications) > 0): ?>
                <button class="btn btn-link btn-sm text-decoration-none" onclick="markAllAsRead()">
                    Marcar todas como leídas
                </button>
                <?php endif; ?>
            </div>
        </li>
        <?php if (empty($unread_notifications)): ?>
        <li>
            <span class="dropdown-item text-muted">No hay notificaciones nuevas</span>
        </li>
        <?php else: ?>
            <?php foreach ($unread_notifications as $notification): ?>
            <li>
                <a class="dropdown-item notification-item" href="<?php echo $notification['link'] ?? 'notifications.php'; ?>" 
                   onclick="markAsRead(<?php echo $notification['id']; ?>, event)">
                    <div class="d-flex align-items-center">
                        <div class="notification-icon <?php echo $notification['type']; ?> me-2">
                            <i class="fas fa-<?php 
                                echo $notification['type'] === 'info' ? 'info-circle' : 
                                    ($notification['type'] === 'success' ? 'check-circle' : 
                                    ($notification['type'] === 'warning' ? 'exclamation-triangle' : 'times-circle')); 
                            ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold"><?php echo htmlspecialchars($notification['title']); ?></div>
                            <div class="small text-muted"><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . '...'; ?></div>
                            <div class="smallest text-muted">
                                Para: <?php echo htmlspecialchars($notification['user_name']); ?> |
                                <?php echo date('d/m/Y H:i', strtotime($notification['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </a>
            </li>
            <?php endforeach; ?>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item text-center" href="notifications.php">
                    Ver todas las notificaciones
                </a>
            </li>
        <?php endif; ?>
    </ul>
</div>

<style>
.notification-icon {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.notification-icon.info { background-color: #17a2b8; color: white; }
.notification-icon.success { background-color: #28a745; color: white; }
.notification-icon.warning { background-color: #ffc107; color: black; }
.notification-icon.error { background-color: #dc3545; color: white; }
.notification-item:hover {
    background-color: #f8f9fa;
}
.smallest {
    font-size: 0.7rem;
}
</style>

<script>
function markAsRead(notificationId, event) {
    event.preventDefault();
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
            window.location.href = 'notifications.php';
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
            window.location.reload();
        }
    });
}
</script> 