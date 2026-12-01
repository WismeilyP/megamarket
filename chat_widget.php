<?php
if (session_status() == PHP_SESSION_NONE) session_start();
include_once "db.php";
if (!isset($_SESSION['user_id'])) return;

$current_user_id = $_SESSION['user_id'];
$is_vendedor = ($_SESSION['role'] == 'vendedor' || $_SESSION['role'] == 'admin');
?>

<style>
    #chat-widget-container {
        position: fixed; bottom: 20px; right: 20px; width: 320px;
        z-index: 99999; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        box-shadow: 0 8px 25px rgba(0,0,0,0.2); border-radius: 12px; background: white; display: flex; flex-direction: column;
    }
    #chat-header {
        background: #0b2545; color: white; padding: 15px;
        border-radius: 12px 12px 0 0; cursor: pointer;
        display: flex; justify-content: space-between; align-items: center;
    }
    #chat-body { display: none; flex-direction: column; height: 500px; }
    
    /* Bandeja de entrada para Vendedores */
    .vendedor-inbox { max-height: 150px; overflow-y: auto; background: #f0f2f5; border-bottom: 2px solid #ddd; }
    .inbox-item { padding: 10px; border-bottom: 1px solid #e1e1e1; cursor: pointer; font-size: 13px; display: flex; justify-content: space-between; transition: 0.2s; }
    .inbox-item:hover { background: #d1d8e0; }
    .badge-msg { background: #ff4757; color: white; padding: 2px 7px; border-radius: 10px; font-size: 10px; }

    /* Buscador para Clientes */
    .search-box { padding: 10px; border-bottom: 1px solid #eee; background: #fbfbfb; }
    .search-box input { width: 100%; padding: 8px; font-size: 13px; border: 1px solid #ddd; border-radius: 20px; outline: none; }
    #search-results { position: absolute; width: 100%; background: white; z-index: 100; max-height: 200px; overflow-y: auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .user-item { padding: 10px; cursor: pointer; border-bottom: 1px solid #eee; font-size: 13px; }
    .user-item:hover { background: #f1f2f6; }

    #chat-messages { flex: 1; overflow-y: auto; padding: 15px; background: #f9f9f9; display: flex; flex-direction: column; gap: 8px; }
    .chat-bubble { padding: 8px 12px; border-radius: 15px; max-width: 80%; font-size: 13px; line-height: 1.4; }
    .mine { background: #0b2545; color: white; align-self: flex-end; border-bottom-right-radius: 2px; }
    .other { background: #e4e6eb; color: #1c1e21; align-self: flex-start; border-bottom-left-radius: 2px; }
    
    #chat-form { display: flex; padding: 10px; border-top: 1px solid #eee; background: white; border-radius: 0 0 12px 12px; }
    #chat-form input { flex: 1; padding: 8px 12px; border: 1px solid #ddd; border-radius: 20px; outline: none; }
    #chat-form button { background: #0b2545; color: white; border: none; padding: 5px 15px; margin-left: 5px; border-radius: 20px; cursor: pointer; }


    [data-bs-theme="dark"] #chat-messages {
    background: #121212;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
[data-bs-theme="dark"] #chat-messages {
    background: #121212;
}
[data-bs-theme="dark"] .search-box {
    padding: 10px;
    border-bottom: 1px solid #000000;
    background: #1e1e1e;
}
[data-bs-theme="dark"] #chat-form {
    display: flex;
    padding: 10px;
    border-top: 1px solid #FF9800;
    background: #1e1e1e;
    border-radius: 0 0 12px 12px;
}
[data-bs-theme="dark"] .mine
{
    background: #0d6efd;
}
[data-bs-theme="dark"] #chat-form button {
    background: #FF9800;
    color: white;
    border: none;
    padding: 5px 15px;
    margin-left: 5px;
    border-radius: 20px;
    cursor: pointer;
}
    

</style>

<div id="chat-widget-container">
    <div id="chat-header" onclick="toggleChat()">
        <span id="chat-title">💬 Chat</span>
        <span id="chat-status-icon">▲</span>
    </div>
    
    <div id="chat-body">
        <?php if ($is_vendedor): ?>
            <div class="vendedor-inbox" id="inbox-list">
                <div class="text-center p-3 text-muted"><small>Cargando mensajes recibidos...</small></div>
            </div>
        <?php else: ?>
            <div class="search-box">
                <input type="text" id="user-search" placeholder="Buscar vendedor..." onkeyup="searchUsers()" autocomplete="off">
                <div id="search-results"></div>
            </div>
        <?php endif; ?>
        
        <div id="chat-messages">
            <div class="text-center text-muted mt-5"><small>Selecciona un contacto para chatear</small></div>
        </div>

        <form id="chat-form">
            <input type="hidden" id="chat-target-id" value=""> 
            <input type="text" id="chat-msg-input" placeholder="Escribe un mensaje..." autocomplete="off">
            <button type="submit">Ok</button>
        </form>
    </div>
</div>

<script>
let currentTargetId = null;

function toggleChat() {
    const body = document.getElementById('chat-body');
    const icon = document.getElementById('chat-status-icon');
    const isVisible = body.style.display === 'flex';
    body.style.display = isVisible ? 'none' : 'flex';
    icon.innerText = isVisible ? '▲' : '▼';
    
    if(!isVisible && <?php echo $is_vendedor ? 'true' : 'false'; ?>) {
        loadInbox();
    }
}

// LÓGICA VENDEDOR: Cargar lista de clientes
function loadInbox() {
    fetch('get_inbox_ajax.php')
        .then(r => r.text())
        .then(html => {
            document.getElementById('inbox-list').innerHTML = html;
        });
}

// LÓGICA CLIENTE: Buscar vendedores
function searchUsers() {
    const q = document.getElementById('user-search').value;
    const resDiv = document.getElementById('search-results');
    if (q.length < 2) { resDiv.innerHTML = ''; return; }

    fetch('search_users_ajax.php?q=' + encodeURIComponent(q))
        .then(r => r.json())
        .then(data => {
            resDiv.innerHTML = '';
            data.forEach(user => {
                const div = document.createElement('div');
                div.className = 'user-item';
                div.innerHTML = `<strong>${user.name}</strong> <small>(${user.role})</small>`;
                div.onclick = () => selectUser(user.id, user.name);
                resDiv.appendChild(div);
            });
        });
}

function selectUser(id, name) {
    currentTargetId = id;
    document.getElementById('chat-target-id').value = id;
    document.getElementById('chat-title').innerText = 'Chat con: ' + name;
    if(document.getElementById('search-results')) document.getElementById('search-results').innerHTML = '';
    loadMessages();
}

function loadMessages() {
    if(!currentTargetId || document.getElementById('chat-body').style.display !== 'flex') return;

    fetch('get_messages_ajax.php?with_user=' + currentTargetId)
        .then(r => r.text())
        .then(data => {
            const box = document.getElementById('chat-messages');
            box.innerHTML = data;
            box.scrollTop = box.scrollHeight;
        });
}

document.getElementById('chat-form').onsubmit = function(e) {
    e.preventDefault();
    const input = document.getElementById('chat-msg-input');
    const msg = input.value.trim();
    if(!msg || !currentTargetId) return;

    const fd = new FormData();
    fd.append('message', msg);
    fd.append('receiver_id', currentTargetId);

    fetch('send_message_ajax.php', { method: 'POST', body: fd })
    .then(() => {
        input.value = '';
        loadMessages();
        if(<?php echo $is_vendedor ? 'true' : 'false'; ?>) loadInbox();
    });
};

// Intervalos de actualización
setInterval(() => {
    loadMessages();
    if(<?php echo $is_vendedor ? 'true' : 'false'; ?>) loadInbox();
}, 4000);

// Función global para abrir el widget de chat automáticamente desde cualquier notificación
window.openChatWithUser = function(sellerId, sellerName) {
    const body = document.getElementById('chat-body');
    const icon = document.getElementById('chat-status-icon');
    
    // 1. Forzar a que el widget se abra si está cerrado
    if (body.style.display !== 'flex') {
        body.style.display = 'flex';
        icon.innerText = '▼';
        if(typeof loadInbox === 'function' && <?php echo $is_vendedor ? 'true' : 'false'; ?>) {
            loadInbox();
        }
    }
    
    // 2. Seleccionar automáticamente al vendedor e iniciar el chat
    if (typeof selectUser === 'function') {
        selectUser(sellerId, sellerName);
    }
};
</script>