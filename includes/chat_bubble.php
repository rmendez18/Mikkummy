<?php
require_once 'config/database.php';

// Verificar si el usuario está logueado y tiene membresía
$hasMembership = false;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("SELECT membership_status FROM users WHERE id = ? AND membership_status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $hasMembership = $stmt->rowCount() > 0;
    } catch(PDOException $e) {
        error_log("Error al verificar membresía: " . $e->getMessage());
    }
}
?>

<!-- Burbuja de Chat -->
<div class="chat-bubble" id="chatBubble">
    <button class="chat-bubble-button" onclick="toggleChatOptions()">
        <iconify-icon icon="mdi:message-text" class="fs-4"></iconify-icon>
    </button>
</div>

<!-- Opciones de Chat -->
<div class="chat-options" id="chatOptions">
    <div class="chat-option" onclick="openCustomerService()">
        <iconify-icon icon="mdi:account-tie-voice" class="fs-4"></iconify-icon>
        <span>Atención al Cliente</span>
    </div>
    <?php if ($hasMembership): ?>
    <div class="chat-option" onclick="openVetConsultation()">
        <iconify-icon icon="mdi:doctor" class="fs-4"></iconify-icon>
        <span>Consulta Veterinaria</span>
    </div>
    <?php endif; ?>
</div>

<!-- Modal de Atención al Cliente -->
<div class="modal fade" id="customerServiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Atención al Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="chat-messages" id="chatMessages">
                    <!-- Los mensajes se cargarán aquí -->
                </div>
                <form id="customerServiceForm" class="mt-3">
                    <div class="mb-3">
                        <textarea class="form-control" id="customerMessage" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Enviar Mensaje</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Consulta Veterinaria -->
<div class="modal fade" id="vetConsultationModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Consulta Veterinaria</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="consultation-options">
                    <button class="btn btn-primary mb-3 w-100" onclick="startChat()">
                        <iconify-icon icon="mdi:chat" class="fs-4"></iconify-icon>
                        Iniciar Chat
                    </button>
                    <button class="btn btn-success w-100" onclick="startVideoCall()">
                        <iconify-icon icon="mdi:video" class="fs-4"></iconify-icon>
                        Iniciar Videollamada
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.chat-bubble {
    position: fixed;
    bottom: 95px;
    right: 20px;
    z-index: 1000;
}

.chat-bubble-button {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--primary-color);
    border: none;
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: all 0.3s ease;
}

.chat-bubble-button:hover {
    transform: scale(1.1);
    background: var(--secondary-color);
}

.chat-options {
    position: fixed;
    bottom: 90px;
    right: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: none;
    z-index: 999;
}

.chat-option {
    padding: 15px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.chat-option:hover {
    background: var(--light-color);
}

.chat-option span {
    white-space: nowrap;
}

.consultation-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.consultation-options button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 12px;
}

.chat-messages {
    max-height: 300px;
    overflow-y: auto;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 15px;
}

.message {
    margin-bottom: 10px;
    padding: 10px;
    border-radius: 10px;
    max-width: 80%;
}

.message.user {
    background: var(--primary-color);
    color: white;
    margin-left: auto;
}

.message.support {
    background: #e9ecef;
    color: #212529;
    margin-right: auto;
}

.message-time {
    font-size: 0.75rem;
    color: #6c757d;
    margin-top: 5px;
}

/* Estilos de WhatsApp */
.whatsapp-message {
    display: flex;
    flex-direction: column;
    margin-bottom: 10px;
}

.whatsapp-message.sent {
    align-items: flex-end;
}

.whatsapp-message.received {
    align-items: flex-start;
}

.whatsapp-message .message-content {
    padding: 8px 12px;
    border-radius: 7.5px;
    max-width: 70%;
    position: relative;
}

.whatsapp-message.sent .message-content {
    background: #DCF8C6;
    color: #303030;
    border-radius: 7.5px 0 7.5px 7.5px;
}

.whatsapp-message.received .message-content {
    background: white;
    color: #303030;
    border-radius: 0 7.5px 7.5px 7.5px;
}

.whatsapp-message .message-time {
    font-size: 11px;
    color: #667781;
    margin-top: 4px;
    text-align: right;
}

.whatsapp-input {
    background: #f0f2f5;
    padding: 10px;
    border-top: 1px solid #ddd;
    display: flex;
    align-items: flex-end;
    gap: 10px;
}

.whatsapp-input textarea {
    flex: 1;
    border: none;
    border-radius: 8px;
    padding: 9px 12px;
    resize: none;
    max-height: 100px;
    background: white;
    font-size: 14px;
    line-height: 1.4;
}

.whatsapp-input textarea:focus {
    outline: none;
    box-shadow: 0 0 0 1px var(--primary-color);
}

.whatsapp-input .btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-color);
    border: none;
    color: white;
    transition: all 0.3s ease;
}

.whatsapp-input .btn:hover {
    background: var(--secondary-color);
    transform: scale(1.05);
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

.message {
    animation: slideIn 0.3s ease-out;
}
</style>

<script>
let lastMessageId = 0;
let messageCheckInterval;

function toggleChatOptions() {
    const options = document.getElementById('chatOptions');
    options.style.display = options.style.display === 'none' ? 'block' : 'none';
}

function openCustomerService() {
    const modal = new bootstrap.Modal(document.getElementById('customerServiceModal'));
    modal.show();
    toggleChatOptions();
    loadMessages();
    startMessageCheck();
}

function openVetConsultation() {
    const modal = new bootstrap.Modal(document.getElementById('vetConsultationModal'));
    modal.show();
    toggleChatOptions();
}

function loadMessages() {
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.innerHTML = '';
    
    fetch(`get_messages.php?user_id=<?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null'; ?>&last_message_id=0`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                data.messages.forEach(message => {
                    appendMessage(message);
                    lastMessageId = Math.max(lastMessageId, message.id);
                });
            }
        })
        .catch(error => console.error('Error:', error));
}

function startMessageCheck() {
    messageCheckInterval = setInterval(checkNewMessages, 3000);
}

function stopMessageCheck() {
    if (messageCheckInterval) {
        clearInterval(messageCheckInterval);
    }
}

function checkNewMessages() {
    fetch(`get_messages.php?user_id=<?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null'; ?>&last_message_id=${lastMessageId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.messages.length > 0) {
                data.messages.forEach(message => {
                    appendMessage(message);
                    lastMessageId = Math.max(lastMessageId, message.id);
                });
            }
        })
        .catch(error => console.error('Error:', error));
}

function appendMessage(message) {
    const chatMessages = document.getElementById('chatMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `whatsapp-message ${message.is_from_user ? 'sent' : 'received'}`;
    
    const time = new Date(message.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    
    messageDiv.innerHTML = `
        <div class="message-content">
            ${message.message}
            <div class="message-time">${time}</div>
        </div>
    `;
    
    chatMessages.appendChild(messageDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Manejar el envío del formulario de atención al cliente
document.getElementById('customerServiceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const message = document.getElementById('customerMessage').value;
    
    fetch('send_customer_message.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            message: message,
            user_id: <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null'; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('customerMessage').value = '';
            appendMessage(data.data);
            lastMessageId = Math.max(lastMessageId, data.data.id);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Ocurrió un error al enviar el mensaje'
        });
    });
});

function startChat() {
    window.location.href = 'chat.php?type=vet';
}

function startVideoCall() {
    window.location.href = 'video_call.php?type=vet';
}

// Cerrar opciones al hacer clic fuera
document.addEventListener('click', function(e) {
    const chatBubble = document.getElementById('chatBubble');
    const chatOptions = document.getElementById('chatOptions');
    
    if (!chatBubble.contains(e.target) && !chatOptions.contains(e.target)) {
        chatOptions.style.display = 'none';
    }
});

// Detener la verificación de mensajes cuando se cierra el modal
document.getElementById('customerServiceModal').addEventListener('hidden.bs.modal', function () {
    stopMessageCheck();
});

// Autoajuste del textarea
document.getElementById('customerMessage').addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = (this.scrollHeight) + 'px';
});
</script> 