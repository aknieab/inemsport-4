<?php include 'template/header.php' ?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - Inemsport</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f6f8fa;
            color: #24292e;
            line-height: 1.5;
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
            font-weight: 600;
            color: #24292e;
        }
        input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e1e4e8;
            border-radius: 6px;
            font-size: 1rem;
        }
        .update-btn {
            background-color: #2ea44f;
            margin-top: 1rem;
        }
        .update-btn:hover {
            background-color: #2c974b;
        }
        footer {
            text-align: center;
            padding: 2rem;
            background-color: #24292e;
            color: white;
            margin-top: 2rem;
        }
        footer a {
            color: #58a6ff;
            text-decoration: none;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .modal.show {
            display: flex;
            opacity: 1;
        }
        .modal-content {
            background: white;
            border-radius: 6px;
            padding: 1.5rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            position: relative;
        }
        .modal-content h2 {
            margin-top: 0;
            font-size: 1.5rem;
        }
        .modal-content ul {
            list-style: none;
            padding: 0;
            margin: 1rem 0;
        }
        .modal-content li {
            padding: 0.75rem;
            border-bottom: 1px solid #e1e4e8;
        }
        .modal-content li:last-child {
            border-bottom: none;
        }
        .close-btn {
            background-color: #f6f8fa;
            border: 1px solid #e1e4e8;
            color: #24292e;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 1rem;
        }
        .close-btn:hover {
            background-color: #e25f5f;
        }
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 1rem;
            }
            main {
                padding: 0 1rem;
            }
            .modal-content {
                width: 95%;
            }
        }
    </style>
</head>
<body>

    <main>
        <h1>Perfil</h1>
        
        <div class="profile-section">
            <h2>Perfil público</h2>
            <p>Los cambios se guardan automáticamente.</p>
            
            <div class="profile-photo">
                <div class="avatar">A</div>
                <div>
                    <label for="photo">Cambiar foto de perfil</label>
                    <input type="file" id="photo" accept="image/*">
                </div>
                <button class="btn upload-btn">Subir imagen</button>
            </div>
            
            <div class="form-group">
                <label for="name">Nombre</label>
                <input type="text" id="name" placeholder="Nombre para mostrar en tu perfil" value="Usuario Ejemplo">
            </div>
            
            <div class="form-group">
                <label for="username">Nombre de usuario</label>
                <input type="text" id="username" placeholder="@usuario" value="@ejemplo" disabled>
                <small>No se puede cambiar.</small>
            </div>
            
            <div class="form-group">
                <label for="email">Dirección de email pública</label>
                <input type="email" id="email" placeholder="ejemplo@correo.com">
            </div>
            
            <button class="btn update-btn">Actualizar perfil</button>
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
</body>
</html>