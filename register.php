<?php
// Iniciar sesión
session_start();

// Configuración de la base de datos
$host = "localhost";
$dbname = "inemsport";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $dbname); // Variable de conexión y verificación

// Verificar la conexión a la base de datos
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Inicializar variables para mensajes
$message = "";

// **Lógica de Procesamiento del Formulario**
// Solo se ejecuta si el formulario ha sido enviado (método POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Recoger los datos del formulario (sin sanitización)
    $ID = $_POST["code"] ?? '';
    $NOMBRE = $_POST['name'] ?? '';
    $CORREO = $_POST['email'] ?? '';
    $CONTRASEÑA = $_POST['password'] ?? '';

    // Depuración: Mostrar el valor recibido para el correo
    var_dump($CORREO);

    // Validar que los campos no estén vacíos
    if (!empty($ID) && !empty($NOMBRE) && !empty($CORREO) && !empty($CONTRASEÑA)) {
        // Validar que el correo termine en @inemjose.edu.co usando una expresión regular
        if (!preg_match("/@inemjose\.edu\.co$/", $CORREO)) {
            $message = "El correo debe ser un correo institucional válido (@inemjose.edu.co).";
        } else {
            // Usar consulta preparada para evitar inyecciones SQL
            $stmt = $conn->prepare("INSERT INTO usuarios (ID, NOMBRE, CORREO, CONTRASEÑA) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $ID, $NOMBRE, $CORREO, $CONTRASEÑA); // i para int, s para string

            if ($stmt->execute()) {
                $message = "Registro exitoso. Redirigiendo...";
                header("location:login.php");
                exit();
            } else {
                $message = "Error al registrar: " . $conn->error;
            }
            $stmt->close();
        }
    } else {
        $message = "Todos los campos son obligatorios.";
    }
}

$conn->close();
?>

<?php include 'template/header.php' ?>

<body class="d-flex flex-column min-vh-100">
    <main class="flex-grow-1">
        <div class="login-page">
            <div class="login-card">
                <h2>Crear Cuenta</h2>
                <p>Ingresa tus datos para registrarte</p>

                <?php if (!empty($message)): ?>
                    <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : ''; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="code">Código de Estudiante</label>
                        <input type="text" id="code" name="code" placeholder="Tu código de 6 digitos" required>
                    </div>
                    <div class="form-group">
                        <label for="name">Nombre Completo</label>
                        <input type="text" id="name" name="name" placeholder="Tu Nombre Completo" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Correo Electrónico Institucional</label>
                        <input type="email" id="email" name="email" placeholder="usuario@inemjose.edu.co" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn-ingresar">Registrarse</button>
                </form>
                <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </div>
        </div>
    </main>
    <?php include 'template/footer.php'; ?>
</body>
</html>