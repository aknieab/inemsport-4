<?php
// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está autenticado; si no, redirigir a login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Incluir el archivo de conexión a la base de datos
require_once 'conexion.php';

// Obtener la información del usuario desde la tabla usuarios
try {
    $sql = "SELECT ID, NOMBRE, CORREO, CONTRASEÑA FROM usuarios WHERE ID = :user_id";
    $stmt = $bd->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = "Usuario no encontrado.";
        include 'template/header.php';
        echo '<div class="profile-section"><p style="color: #d12e2e;">' . $error . '</p></div>';
        include 'template/footer.php';
        exit();
    }
} catch (Exception $e) {
    $error = "Error al obtener los datos del usuario: " . $e->getMessage();
    include 'template/header.php';
    echo '<div class="profile-section"><p style="color: #d12e2e;">' . $error . '</p></div>';
    include 'template/footer.php';
    exit();
}

// Procesar la actualización de la contraseña
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_password'])) {
    $new_password = $_POST['password'] ?? '';
    
    // Validar la contraseña
    if (empty($new_password)) {
        $message = "La contraseña no puede estar vacía.";
    } elseif (strlen($new_password) > 30) {
        $message = "La contraseña no puede exceder los 30 caracteres.";
    } else {
        try {
            // Actualizar la contraseña en la base de datos (sin hash)
            $sql = "UPDATE usuarios SET CONTRASEÑA = :password WHERE ID = :user_id";
            $stmt = $bd->prepare($sql);
            $stmt->bindParam(':password', $new_password, PDO::PARAM_STR);
            $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->execute();
            $message = "Contraseña actualizada exitosamente.";
            // Actualizar la variable $user con la nueva contraseña
            $user['CONTRASEÑA'] = $new_password;
        } catch (Exception $e) {
            $message = "Error al actualizar la contraseña: " . $e->getMessage();
        }
    }
}

include 'template/header.php';
?>

<style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #f6f8fa;
        color: #24292e;
        line-height: 1.5;
    }
    header {
        background-color: #11921b;
        color: white;
        padding: 1rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .logo {
        font-size: 1.5rem;
        font-weight: bold;
    }
    nav ul {
        list-style: none;
        display: flex;
        gap: 1rem;
        margin: 0;
        padding: 0;
    }
    nav a {
        color: white;
        text-decoration: none;
    }
    .user-actions {
        display: flex;
        gap: 1rem;
    }
    .btn {
        background-color: #d7eb22;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
    }
    .btn:hover {
        background-color: #005cc5;
    }
    .logout-btn {
        background-color: #d12e2e;
        margin-top: 1rem;
    }
    .logout-btn:hover {
        background-color: #a00;
    }
    main {
        max-width: 800px;
        margin: 2rem auto;
        padding: 0 2rem;
    }
    h1 {
        font-size: 1.8rem;
        margin-bottom: 1rem;
    }
    .profile-section {
        background: white;
        border: 1px solid #e1e4e8;
        border-radius: 6px;
        padding: 2rem;
        margin-bottom: 2rem;
    }
    .profile-photo {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .avatar {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        background-color: #e1e4e8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: #6a737d;
    }
    .upload-btn {
        margin-left: auto;
        background-color: #f6f8fa;
        border: 1px solid #e1e4e8;
        color: #24292e;
    }
    .form-group {
        margin-bottom: 1.5rem;
    }
    label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: bold;
    }
    input[type="text"],
    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #e1e4e8;
        border-radius: 6px;
        background-color: #f6f8fa;
    }
    input:disabled {
        background-color: #f6f8fa;
        color: #6a737d;
    }
    small {
        display: block;
        color: #6a737d;
        margin-top: 0.25rem;
    }
    .update-btn {
        background-color: #28a745;
    }
    .update-btn:hover {
        background-color: #218838;
    }
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    .modal.show {
        display: block;
    }
    .modal-content {
        background-color: white;
        margin: 15% auto;
        padding: 2rem;
        border-radius: 6px;
        width: 80%;
        max-width: 500px;
    }
    .close-btn {
        background-color: #6a737d;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 1rem;
    }
    .close-btn:hover {
        background-color: #5a626a;
    }
    .message {
        margin-bottom: 1rem;
        padding: 0.5rem;
        border-radius: 6px;
        text-align: center;
    }
    .message.success {
        background-color: #dff0d8;
        color: #3c763d;
    }
    .message.error {
        background-color: #f2dede;
        color: #a94442;
    }
</style>

<main>
    <div class="profile-section">
        <h2>Información de perfil</h2>
        <p>Los cambios en la contraseña se guardan al hacer clic en Actualizar.</p>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'exitosamente') !== false ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="profile-photo">
            <div class="avatar">A</div>
            <div>
                <label for="photo">Cambiar foto de perfil</label>
                <input type="file" id="photo" accept="image/*">
            </div>
            <button class="btn upload-btn">Subir imagen</button>
        </div>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="name">Nombre</label>
                <input type="text" id="name" value="<?php echo htmlspecialchars($user['NOMBRE']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="username">Codigo Estudiantil</label>
                <input type="text" id="username" value="<?php echo htmlspecialchars($user['ID']); ?>" disabled>
                <small>No se puede cambiar.</small>
            </div>
            
            <div class="form-group">
                <label for="email">Dirección de email pública</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($user['CORREO']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="text" id="password" name="password" value="<?php echo htmlspecialchars($user['CONTRASEÑA']); ?>" required>
            </div>
            
            <button type="submit" name="update_password" class="btn update-btn">Actualizar contraseña</button>
        </form>
        
        <!-- Botón de Cerrar Sesión -->
        <a href="cerrar.php" class="btn logout-btn">Cerrar Sesión</a>
    </div>
</main>

<div class="modal" id="notifications-modal">
    <div class="modal-content">
        <h2>Notificaciones</h2>
        <ul>
            <li>Nuevo comentario en tu proyecto: "¡Gran trabajo!"</li>
            <li>Mención en un hilo: "@ejemplo revisa esto."</li>
            <li>Actualización en un repositorio seguido: Nueva versión publicada.</li>
        </ul>
        <button class="close-btn" id="close-modal">Cerrar</button>
    </div>
</div>

<script>
    const notificationsBtn = document.getElementById('notifications-btn');
    const modal = document.getElementById('notifications-modal');
    const closeBtn = document.getElementById('close-modal');

    notificationsBtn.addEventListener('click', () => {
        modal.classList.add('show');
    });

    closeBtn.addEventListener('click', () => {
        modal.classList.remove('show');
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('show');
        }
    });
</script>
<?php
include 'template/footer.php';
?>
</body>
</html>