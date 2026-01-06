<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$vet_id = isset($_GET['vet_id']) ? intval($_GET['vet_id']) : 0;

// Verificar que el veterinario existe y está activo
try {
    $stmt = $conn->prepare("SELECT v.*, u.fullname FROM veterinarians v 
                           JOIN users u ON v.user_id = u.id 
                           WHERE v.id = ? AND v.status = 1");
    $stmt->execute([$vet_id]);
    $veterinarian = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veterinarian) {
        header('Location: profile_user.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error al obtener datos del veterinario: " . $e->getMessage());
    header('Location: profile_user.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Llamada - Waggy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .video-container {
            position: relative;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .video-box {
            position: relative;
            width: 100%;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
        }
        .video-box video {
            width: 100%;
            height: auto;
            display: block;
        }
        .controls {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 1rem;
            background: rgba(0,0,0,0.8);
            padding: 1rem;
            border-radius: 50px;
            z-index: 1000;
        }
        .control-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: none;
            background: #fff;
            color: #333;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .control-btn:hover {
            background: #f0f0f0;
        }
        .control-btn.end-call {
            background: #dc3545;
            color: #fff;
        }
        .control-btn.end-call:hover {
            background: #c82333;
        }
        .status-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.8);
            color: #fff;
            padding: 1rem;
            text-align: center;
            z-index: 1000;
        }
    </style>
</head>
<body class="bg-dark text-light">
    <div class="status-bar">
        <h4>Video Llamada con <?php echo htmlspecialchars($veterinarian['fullname']); ?></h4>
        <div id="connection-status">Conectando...</div>
    </div>

    <div class="container mt-5">
        <div class="video-container">
            <div class="video-grid">
                <div class="video-box">
                    <video id="localVideo" autoplay playsinline muted></video>
                </div>
                <div class="video-box">
                    <video id="remoteVideo" autoplay playsinline></video>
                </div>
            </div>
        </div>
    </div>

    <div class="controls">
        <button class="control-btn" id="toggleMic">
            <i class="fas fa-microphone"></i>
        </button>
        <button class="control-btn" id="toggleVideo">
            <i class="fas fa-video"></i>
        </button>
        <button class="control-btn end-call" id="endCall">
            <i class="fas fa-phone-slash"></i>
        </button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let localStream;
        let isMicOn = true;
        let isVideoOn = true;

        // Inicializar la llamada
        async function initializeCall() {
            try {
                // Obtener acceso a la cámara y micrófono
                localStream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: true
                });

                // Mostrar video local
                document.getElementById('localVideo').srcObject = localStream;
                document.getElementById('connection-status').textContent = 'Conectado';

            } catch (error) {
                console.error('Error al inicializar la llamada:', error);
                alert('Error al iniciar la video llamada. Por favor, verifica los permisos de cámara y micrófono.');
            }
        }

        // Controladores de eventos para los botones
        document.getElementById('toggleMic').addEventListener('click', () => {
            isMicOn = !isMicOn;
            localStream.getAudioTracks().forEach(track => {
                track.enabled = isMicOn;
            });
            document.getElementById('toggleMic').innerHTML = 
                `<i class="fas fa-microphone${isMicOn ? '' : '-slash'}"></i>`;
        });

        document.getElementById('toggleVideo').addEventListener('click', () => {
            isVideoOn = !isVideoOn;
            localStream.getVideoTracks().forEach(track => {
                track.enabled = isVideoOn;
            });
            document.getElementById('toggleVideo').innerHTML = 
                `<i class="fas fa-video${isVideoOn ? '' : '-slash'}"></i>`;
        });

        document.getElementById('endCall').addEventListener('click', () => {
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
            window.location.href = 'profile_user.php';
        });

        // Iniciar la llamada cuando se carga la página
        initializeCall();
    </script>
</body>
</html> 