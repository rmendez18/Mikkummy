<?php
// Obtener notificaciones no leídas del usuario actual
$unread_notifications = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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
    <ul class="dropdown-menu dropdown-menu-end notification-dropdown" style="width: 300px; max-height: 400px; overflow-y: auto;">
        <li>
            <h6 class="dropdown-header">Notificaciones</h6>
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
                            <div class="smallest text-muted"><?php echo date('d/m/Y H:i', strtotime($notification['created_at'])); ?></div>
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
</script> 