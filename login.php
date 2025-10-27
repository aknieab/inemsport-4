<?php
// Iniciar la sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir el archivo de conexión a la base de datos
require_once 'conexion.php';

$message = ""; // Variable para almacenar mensajes de error/éxito

// Procesar el formulario de inicio de sesión
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibir los datos del formulario
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        // Consultar el usuario en la base de datos usando la tabla usuarios
        $sql = "SELECT ID, CONTRASEÑA FROM usuarios WHERE CORREO = :username";
        $stmt = $bd->prepare($sql);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verificar si el usuario existe y la contraseña coincide (sin hash)
        if ($user && $user['CONTRASEÑA'] === $password) {
            // Establecer la variable de sesión con el ID del usuario
            $_SESSION['user_id'] = $user['ID'];
            // Redirigir a index_login.php tras un inicio de sesión exitoso
            header("Location: index_login.php");
            exit();
        } else {
            $message = "Inicio de sesión fallido 😔. El usuario o la contraseña son incorrectos.";
        }
    } catch (Exception $e) {
        $message = "Error al procesar el inicio de sesión: " . $e->getMessage();
    }

    // Cerrar la sentencia
    $stmt = null;
}
?>

<?php include 'template/header.php'; ?>
<main class="login-page d-flex justify-content-center align-items-center">
    <div class="col-md-6 text-center">
        <div class="login-card">
            <h2>Iniciar Sesión</h2>
            <p>Ingresa tus credenciales para acceder a tu cuenta</p>
            
            <?php if (!empty($message)): ?>
                <div class="message error">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label for="username">Correo Institucional </label>
                    <input type="text" id="username" name="username" placeholder="usuario@inemjose.edu.co, Nombre o código" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" id="keep-connected" name="keep-connected">
                    <label for="keep-connected">Mantenerse conectado</label>
                </div>
                <button type="submit" class="btn-ingresar">Ingresar</button>
            </form>
            <p>¿No tienes una cuenta? <a href="register.php">Regístrate aquí</a></p>
        </div>
    </div>
</main>
<?php include 'template/footer.php'; ?>
</body>
</html>