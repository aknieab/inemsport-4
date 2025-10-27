<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Conexión a BD
require_once 'conexion.php';

// Verificar si es admin
$is_admin = false;
try {
    $stmt = $bd->prepare("SELECT ROL FROM usuarios WHERE ID = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $is_admin = $user && strtoupper($user['ROL']) === 'ADMIN';
} catch (Exception $e) {}

// Obtener noticias destacadas (carrusel)
$destacadas = $bd->query("SELECT * FROM noticias WHERE destacada = 1 ORDER BY fecha DESC LIMIT 5")->fetchAll();

// Obtener todas las noticias
$noticias = $bd->query("SELECT n.*, u.NOMBRE FROM noticias n JOIN usuarios u ON n.autor_id = u.ID ORDER BY n.fecha DESC")->fetchAll();

include 'template/header.php';
?>

<main class="foro-page" style="padding: 20px; background: #fffbe5; min-height: 100vh;">
    <div class="container" style="max-width: 1200px; margin: 0 auto;">

        <!-- CARRUSEL DE NOTICIAS DESTACADAS -->
        <?php if ($destacadas): ?>
        <section class="hero-section" style="margin-bottom: 40px;">
            <div class="carousel-container" style="position:relative; height:480px; overflow:hidden; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.1);">
                <div class="carousel-slides" id="foroCarousel" style="display:flex; height:100%; transition:transform 0.5s ease;">
                    <?php $first = true; foreach ($destacadas as $n): ?>
                    <div class="slide <?= $first ? 'active' : '' ?>" style="flex-shrink:0; width:100%; height:100%; background: url('media/noticias/<?= htmlspecialchars($n['imagen']) ?>') center/cover no-repeat; position:relative;">
                        <div style="position:absolute; bottom:20px; left:20px; background:rgba(26,115,77,0.9); color:white; padding:15px; border-radius:8px; max-width:60%;">
                            <h3 style="margin:0 0 8px; font-size:1.4em;"><?= htmlspecialchars($n['titulo']) ?></h3>
                            <p style="margin:0; font-size:0.95em; line-height:1.4;">
                                <?= substr(htmlspecialchars($n['resumen'] ?? ''), 0, 120) ?>...
                            </p>
                        </div>
                    </div>
                    <?php $first = false; endforeach; ?>
                </div>
                <button class="carousel-button prev" onclick="changeSlide(-1)" style="position:absolute; top:50%; left:15px; transform:translateY(-50%); background:rgba(0,0,0,0.5); color:white; border:none; width:50px; height:50px; border-radius:50%; font-size:1.5em; cursor:pointer;">&#10094;</button>
                <button class="carousel-button next" onclick="changeSlide(1)" style="position:absolute; top:50%; right:15px; transform:translateY(-50%); background:rgba(0,0,0,0.5); color:white; border:none; width:50px; height:50px; border-radius:50%; font-size:1.5em; cursor:pointer;">&#10095;</button>
            </div>
        </section>
        <?php endif; ?>

        <!-- BOTÓN PUBLICAR (SOLO ADMIN) -->
        <?php if ($is_admin): ?>
        <div style="text-align:center; margin:20px 0;">
            <a href="admin/publicar_noticia.php" class="btn-ingresar" style="background:#d12e2e; display:inline-block; padding:12px 30px; border-radius:4px; color:white; text-decoration:none; font-weight:bold;">
                Publicar Noticia
            </a>
        </div>
        <?php endif; ?>

        <!-- LISTA DE NOTICIAS -->
        <section class="news-section">
            <h2 style="text-align:center; color:#1a734d; margin-bottom:25px; font-size:1.8em;">Últimas Noticias</h2>
            <?php if (empty($noticias)): ?>
                <p style="text-align:center; color:#666; font-style:italic;">Aún no hay noticias publicadas.</p>
            <?php else: ?>
            <div class="news-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:20px;">
                <?php foreach ($noticias as $n): ?>
                <article class="news-card" onclick="location.href='noticia.php?id=<?= $n['id'] ?>'" style="cursor:pointer; background:white; border-radius:8px; overflow:hidden; box-shadow:0 2px 6px rgba(0,0,0,0.1); transition:transform 0.2s;">
                    <img src="media/noticias/<?= htmlspecialchars($n['imagen']) ?>" alt="" style="width:100%; height:180px; object-fit:cover;" onerror="this.src='media/img_s/placeholder.png'">
                    <div style="padding:15px;">
                        <span style="background:#1a734d; color:white; padding:4px 10px; border-radius:15px; font-size:0.8em; font-weight:bold;">
                            <?= htmlspecialchars($n['categoria'] ?? 'General') ?>
                        </span>
                        <h3 style="margin:10px 0; font-size:1.1em; color:#333; font-weight:600;">
                            <?= htmlspecialchars($n['titulo']) ?>
                        </h3>
                        <p style="color:#666; font-size:0.9em; line-height:1.5; margin-bottom:10px;">
                            <?= substr(htmlspecialchars($n['resumen'] ?? ''), 0, 100) ?>...
                        </p>
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.8em; color:#999;">
                            <span>Por <?= htmlspecialchars($n['NOMBRE']) ?></span>
                            <span><?= date('d/m/Y', strtotime($n['fecha'])) ?></span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('#foroCarousel .slide');
const totalSlides = slides.length;

function changeSlide(direction) {
    if (totalSlides === 0) return;
    slides[currentSlide].classList.remove('active');
    currentSlide = (currentSlide + direction + totalSlides) % totalSlides;
    slides[currentSlide].classList.add('active');
    document.querySelector('#foroCarousel').style.transform = `translateX(-${currentSlide * 100}%)`;
}

// Inicializar
if (totalSlides > 0) {
    document.querySelectorAll('#foroCarousel .slide').forEach((s, i) => {
        s.style.display = i === 0 ? 'block' : 'none';
        s.classList.toggle('active', i === 0);
    });
    setInterval(() => changeSlide(1), 6000);
}
</script>

<style>
.news-card:hover { transform: translateY(-5px); }
@media (max-width: 768px) {
    .news-grid { grid-template-columns: 1fr; }
    .carousel-container { height: 300px; }
}
</style>

<?php include 'template/footer.php'; ?>
</body>
</html>