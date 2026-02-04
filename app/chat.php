<?php
/**
 * Chat - Consultas en lenguaje natural
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();

$pageTitle = 'Consultas - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/classes/ChatBot.php';


$chatBot = new ChatBot();
$history = $chatBot->getHistory($auth->getUserId(), 50);
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-chat-dots me-2"></i>Consultas del Proyecto
        </h2>
        <p class="text-muted mb-0">Pregunta sobre el estado del proyecto en lenguaje natural</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card chat-container">
            <div class="chat-messages" id="chatMessages">
                <!-- Mensaje de bienvenida -->
                <div class="chat-message bot fade-in">
                    <strong>🤖 Asistente RACIMA</strong>
                    <p class="mb-1">¡Hola! Soy tu asistente para consultar el estado del proyecto RACIMA. Puedes preguntarme sobre:</p>
                    <ul class="mb-1 small">
                        <li>Estado general del proyecto</li>
                        <li>Tiques pendientes, cerrados o en progreso</li>
                        <li>Comparativas y tendencias</li>
                        <li>Buscar un tique específico (RAC-XXXX o GRCAU-XXXX)</li>
                    </ul>
                    <p class="mb-0 small">Escribe <strong>ayuda</strong> para ver todas las opciones.</p>
                </div>
                
                <!-- Historial de mensajes -->
                <?php foreach ($history as $msg): ?>
                <div class="chat-message user fade-in">
                    <?= htmlspecialchars($msg['mensaje']) ?>
                    <span class="timestamp"><?= date('H:i', strtotime($msg['fecha'])) ?></span>
                </div>
                <div class="chat-message bot fade-in">
                    <?= nl2br(htmlspecialchars($msg['respuesta'])) ?>
                    <span class="timestamp"><?= date('H:i', strtotime($msg['fecha'])) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="chat-input-container">
                <form id="chatForm" class="d-flex gap-2">
                    <input type="text" class="form-control" id="chatInput" 
                           placeholder="Escribe tu consulta aquí..." 
                           autocomplete="off" required>
                    <button type="submit" class="btn btn-primary" id="sendBtn">
                        <i class="bi bi-send"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-lightbulb me-2"></i>Ejemplos de consultas
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cuál es el estado general del proyecto?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Estado general del proyecto
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cuántos tiques hay pendientes?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Tiques pendientes
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cuántos tiques se cerraron esta semana?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Cerrados esta semana
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cómo va el proyecto correctivo?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Proyecto correctivo
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cuál es la evolución de las últimas semanas?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Tendencia/evolución
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Hay tiques urgentes?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Tiques urgentes
                    </button>
                    <button class="list-group-item list-group-item-action example-query" data-query="¿Cuál es el estado de las épicas?">
                        <i class="bi bi-chat-text me-2 text-primary"></i>Estado de épicas
                    </button>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Información
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Este asistente responde consultas basándose en los datos del último informe cargado en el sistema.
                </p>
                <p class="small text-muted mb-0">
                    Puedes buscar tiques específicos escribiendo su código, por ejemplo: <code>RAC-3836</code> o <code>GRCAU-398349</code>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
const chatMessages = document.getElementById('chatMessages');
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');
const sendBtn = document.getElementById('sendBtn');

// Scroll al final
function scrollToBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}
scrollToBottom();

// Agregar mensaje al chat
function addMessage(content, isUser = false) {
    const div = document.createElement('div');
    div.className = `chat-message ${isUser ? 'user' : 'bot'} fade-in`;
    
    // Convertir markdown básico
    let html = content
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\n/g, '<br>')
        .replace(/• /g, '&bull; ');
    
    div.innerHTML = html + `<span class="timestamp">${new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'})}</span>`;
    chatMessages.appendChild(div);
    scrollToBottom();
}

// Enviar consulta
async function sendQuery(query) {
    if (!query.trim()) return;
    
    // Mostrar mensaje del usuario
    addMessage(query, true);
    
    // Deshabilitar input
    chatInput.disabled = true;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    
    try {
        const response = await fetch('api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query: query })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addMessage(data.response, false);
        } else {
            addMessage('❌ Error: ' + (data.message || 'No se pudo procesar la consulta'), false);
        }
    } catch (error) {
        addMessage('❌ Error de conexión. Por favor, intenta de nuevo.', false);
    }
    
    // Rehabilitar input
    chatInput.disabled = false;
    sendBtn.disabled = false;
    sendBtn.innerHTML = '<i class="bi bi-send"></i>';
    chatInput.value = '';
    chatInput.focus();
}

// Evento de envío
chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    sendQuery(chatInput.value);
});

// Ejemplos de consulta
document.querySelectorAll('.example-query').forEach(btn => {
    btn.addEventListener('click', () => {
        const query = btn.dataset.query;
        chatInput.value = query;
        sendQuery(query);
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
