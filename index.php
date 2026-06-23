<?php
// ---------- CONFIGURACIÓN ----------
$filename = __DIR__ . '/anime_data.json';

if (!file_exists($filename)) {
    file_put_contents($filename, '[]');
}

$json = file_get_contents($filename);
$animeList = json_decode($json, true);

if (!is_array($animeList)) {
    $animeList = [];
}

function guardarLista($filename, $animeList) {
    file_put_contents(
        $filename,
        json_encode($animeList, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// -------- Formato fecha europea --------
function fechaEu($isoDate) {
    if (!$isoDate) return "";
    return date("d/m/Y", strtotime($isoDate));
}

// -------- Diferencia de días --------
function diasEntre($inicio, $fin) {
    if (!$inicio || !$fin) return "";
    $d1 = new DateTime($inicio);
    $d2 = new DateTime($fin);
    return $d1->diff($d2)->days;
}


// ---------- MANEJO POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // AÑADIR
    if ($action === 'add') {
        $titulo = trim($_POST['titulo'] ?? '');
        $estado = $_POST['estado'] ?? 'pendiente';
        $notas  = trim($_POST['notas'] ?? '');

        if ($titulo !== '') {
    $animeList[] = [
        'id'     => uniqid('', true),
        'titulo' => $titulo,
        'estado' => $estado,
        'notas'  => $notas,
        'episodio_actual' => 0,
        'episodios_totales' => null,
        'episodios_vistos_lista' => [], // ← ⭐ NUEVO
        'fecha_inicio' => null,
        'fecha_fin'    => null
    ];
    guardarLista($filename, $animeList);
}

    }

    // CAMBIAR ESTADO
    if ($action === 'change_state') {
        $id  = $_POST['id'] ?? '';
        $new = $_POST['new_state'] ?? '';

        foreach ($animeList as &$anime) {

            if ($anime['id'] === $id) {

                // PASAR A VIENDO → registrar inicio
                if ($new === "viendo" && empty($anime['fecha_inicio'])) {
                    $anime['fecha_inicio'] = date("Y-m-d");
                }

                // PASAR A TERMINADO → registrar fin
                if ($new === "terminado") {
                    $anime['fecha_fin'] = date("Y-m-d");
                }

                // VOLVER A PENDIENTE → borrar fechas
                if ($new === "pendiente") {
                    $anime['fecha_inicio'] = null;
                    $anime['fecha_fin']    = null;
                }

                $anime['estado'] = $new;
                break;
            }
        }
        unset($anime);
        guardarLista($filename, $animeList);
    }

    // ⭐⭐⭐ ACTUALIZAR PROGRESO
    if ($action === 'update_progress') {
        $id = $_POST['id'] ?? '';
        $nuevo = intval($_POST['episodio'] ?? 0);

        foreach ($animeList as &$anime) {
            if ($anime['id'] === $id) {
                $anime['episodio_actual'] = max(0, $nuevo);
                break;
            }
        }
        unset($anime);

        guardarLista($filename, $animeList);

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // ⭐⭐⭐ MARCAR / DESMARCAR EPISODIO INDIVIDUAL
if ($action === 'toggle_episode') {

    $id  = $_POST['id'] ?? '';
    $num = intval($_POST['num'] ?? 0);

    foreach ($animeList as &$anime) {

        if ($anime['id'] === $id) {

            // Asegurar que exista la lista
            if (!isset($anime['episodios_vistos_lista']) || !is_array($anime['episodios_vistos_lista'])) {
                $anime['episodios_vistos_lista'] = [];
            }

            // Si ya está marcado → desmarcar
            if (in_array($num, $anime['episodios_vistos_lista'])) {

                $anime['episodios_vistos_lista'] =
                    array_values(array_diff($anime['episodios_vistos_lista'], [$num]));

            } else {
                // Si no está → marcarlo
                $anime['episodios_vistos_lista'][] = $num;
            }

            // Recalcular episodio_actual automáticamente
            $anime['episodio_actual'] = count($anime['episodios_vistos_lista']);

            // Si llegó al final → marcar como terminado
            if ($anime['episodios_totales'] !== null &&
                $anime['episodio_actual'] >= $anime['episodios_totales']) {

                $anime['estado'] = "terminado";
                $anime['fecha_fin'] = date("Y-m-d");
            }

            break;
        }
    }
    unset($anime);

    guardarLista($filename, $animeList);

    // Recargar la misma página
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


    // BORRAR
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $animeList = array_filter($animeList, fn($a) => $a['id'] !== $id);
        guardarLista($filename, $animeList);
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}


// ---------- BUSCADOR Y FILTRO ----------
$busqueda = strtolower($_GET['q'] ?? "");
$filtro   = $_GET['f'] ?? "todos";

// Filtrar por texto
$filtrados = array_filter($animeList, function ($a) use ($busqueda) {
    if ($busqueda === "") return true;
    return strpos(strtolower($a['titulo']), $busqueda) !== false;
});

// Filtrar por estado
$filtrados = array_filter($filtrados, function ($a) use ($filtro) {
    if ($filtro === "todos") return true;
    return $a['estado'] === $filtro;
});

// Listas
$pendientes = array_filter($filtrados, fn($a) => $a['estado'] === 'pendiente');
$viendo     = array_filter($filtrados, fn($a) => $a['estado'] === 'viendo');

// Orden terminados por fecha DESC
$terminados = array_filter($filtrados, fn($a) => $a['estado'] === 'terminado');
usort($terminados, function ($a, $b) {
    return strtotime($b['fecha_fin']) - strtotime($a['fecha_fin']);
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bloc de Animes</title>

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/estilos.css">

    <!-- Vista móvil correcta -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- iPhone/iPad: permitir app fullscreen -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="AnimeBloc">

    <!-- Icono iOS (el tuyo) -->
    <link rel="apple-touch-icon" href="assets/icon.png">

    <!-- Icono para Android y navegadores -->
    <link rel="icon" type="image/png" href="assets/icon.png">

    <!-- Manifest para convertirlo en app -->
    <link rel="manifest" href="manifest.json">

    <!-- JS para detalle automático -->
    <script defer src="assets/js/detalle.js?v=1000"></script>


</head>

<body>
<div class="app">

<header>
    <h1>📓 Bloc de Animes</h1>
</header>

<!-- BUSCADOR + FILTRO -->
<section class="panel" style="margin-bottom: 20px;">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="text" name="q" placeholder="Buscar anime..." 
               value="<?php echo h($_GET['q'] ?? ""); ?>"
               style="flex:1; padding:8px; border-radius:8px; border:1px solid #374151; background:#0f172a; color:white;">
        
        <select name="f" style="padding:8px; border-radius:8px; background:#0f172a; color:white; border:1px solid #374151;">
            <option value="todos"     <?= $filtro==="todos"?"selected":"" ?>>Todos</option>
            <option value="pendiente" <?= $filtro==="pendiente"?"selected":"" ?>>Pendientes</option>
            <option value="viendo"    <?= $filtro==="viendo"?"selected":"" ?>>Viendo</option>
            <option value="terminado" <?= $filtro==="terminado"?"selected":"" ?>>Terminados</option>
        </select>

        <button class="btn-principal">Buscar</button>
    </form>
</section>

<!-- PANEL DE DETALLE AUTOMÁTICO -->
<section class="panel detalle" id="detalle-anime">
    <p class="mensaje-vacio">
        ℹ️ Haz clic en el <strong>título</strong> de cualquier anime para ver imagen y descripción automática.
    </p>
</section>

<!-- FORMULARIO -->
<section class="panel formulario">
    <h2>Añadir anime</h2>

    <form method="POST">
        <input type="hidden" name="action" value="add">

        <div class="campo">
            <label for="titulo">Título</label>
            <input type="text" name="titulo" required placeholder="Ej: Naruto...">
        </div>

        <div class="campo">
            <label for="estado">Estado</label>
            <select name="estado">
                <option value="pendiente">Pendiente</option>
                <option value="viendo">Viendo</option>
                <option value="terminado">Terminado</option>
            </select>
        </div>

        <div class="campo">
            <label for="notas">Notas / observaciones</label>
            <textarea name="notas" rows="3"></textarea>
        </div>

        <button class="btn-principal">Guardar anime</button>
    </form>
</section>


<!-- LISTAS -->
<main class="listas">

    <!-- 🟠 PENDIENTES -->
    <section class="panel lista">
        <div class="lista-header">
            <h2>🟠 Pendientes</h2>
            <span class="badge-conteo"><?php echo count($pendientes); ?></span>
        </div>

        <?php foreach ($pendientes as $anime): ?>
        <article class="anime-card estado-pendiente">
            <div class="anime-contenido">
                <h3 class="anime-titulo" data-titulo="<?php echo h($anime['titulo']); ?>">
                    <?php echo h($anime['titulo']); ?>
                </h3>

                <?php if ($anime['notas']): ?>
                    <p class="notas"><?php echo nl2br(h($anime['notas'])); ?></p>
                <?php endif; ?>

                <div class="acciones">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_state">
                        <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                        <input type="hidden" name="new_state" value="viendo">
                        <button class="btn-accion">▶ Empezar a ver</button>
                    </form>

                    <form method="POST">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                        <button class="btn-icono btn-borrar">🗑</button>
                    </form>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </section>


<!-- 🔵 VIENDO -->
<section class="panel lista">
    <div class="lista-header">
        <h2>🔵 Viendo</h2>
        <span class="badge-conteo"><?php echo count($viendo); ?></span>
    </div>

    <?php foreach ($viendo as $anime): ?>
    <?php
        $ep_actual = $anime['episodio_actual'] ?? 0;
        $ep_total  = $anime['episodios_totales'] ?? null;
        $vistos    = $anime['episodios_vistos_lista'] ?? [];
        $pct       = ($ep_total && $ep_total > 0)
            ? min(100, round(($ep_actual / $ep_total) * 100))
            : null;
    ?>

    <article class="anime-card estado-viendo">
        <div class="anime-contenido">

            <!-- Título clicable -->
            <h3 class="anime-titulo" data-titulo="<?php echo h($anime['titulo']); ?>">
                <?php echo h($anime['titulo']); ?>
            </h3>

            <!-- Fecha inicio -->
            <?php if ($anime['fecha_inicio']): ?>
                <p class="notas">📅 Empecé: <b><?php echo fechaEu($anime['fecha_inicio']); ?></b></p>
            <?php endif; ?>

            <!-- Notas -->
            <?php if ($anime['notas']): ?>
                <p class="notas"><?php echo nl2br(h($anime['notas'])); ?></p>
            <?php endif; ?>

            <!-- PROGRESO -->
            <?php if ($ep_total && $pct !== null): ?>
                <div class="progreso-wrapper" style="
                    width: 100%;
                    height: 8px;
                    background: #1e293b;
                    border-radius: 6px;
                    overflow: hidden;
                    margin: 6px 0 4px 0;">
                    <div class="progreso-bar" style="
                        height: 100%;
                        width: <?php echo $pct; ?>%;
                        background: #3b82f6;">
                    </div>
                </div>

                <p class="notas">
                    📺 <?php echo $ep_actual; ?> / <?php echo $ep_total; ?> episodios — <b><?php echo $pct; ?>%</b>
                </p>
            <?php else: ?>
                <p class="notas">🎬 Episodio actual: <b><?php echo $ep_actual; ?></b></p>
            <?php endif; ?>

            <!-- CONTROLES –1 / número / +1 -->
            <form method="POST" style="display:flex; gap:6px; align-items:center; margin-top:5px;">
                <input type="hidden" name="action" value="update_progress">
                <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">

                <button name="episodio" value="<?php echo max(0, $ep_actual - 1); ?>" class="btn-accion">–1</button>

                <input type="number" min="0" value="<?php echo $ep_actual; ?>"
                       style="width:70px; padding:5px; border-radius:6px; background:#0f172a; color:white; border:1px solid #374151; text-align:center;" disabled>

                <button name="episodio" value="<?php echo $ep_actual + 1; ?>" class="btn-accion">+1</button>
            </form>

            <!-- ⭐⭐ LISTADO DE EPISODIOS MARCABLES ⭐⭐ -->
            <?php if ($ep_total): ?>
                <details class="eps-desplegable" style="margin-top:12px;">
                    <summary>📂 Marcar episodios vistos</summary>

                    <ul class="lista-episodios">
                        <?php for ($i = 1; $i <= $ep_total; $i++): ?>
                            <li class="episodio-item">

                                <form method="POST" style="display:flex; align-items:center; gap:8px;">
                                    <input type="hidden" name="action" value="toggle_episode">
                                    <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                                    <input type="hidden" name="num" value="<?php echo $i; ?>">

                                    <input type="checkbox"
                                           onchange="this.form.submit()"
                                           <?php echo in_array($i, $vistos) ? 'checked' : ''; ?>>

                                    Episodio <?php echo $i; ?>
                                </form>

                            </li>
                        <?php endfor; ?>
                    </ul>
                </details>
            <?php endif; ?>

            <!-- Acciones -->
            <div class="acciones">
                <form method="POST">
                    <input type="hidden" name="action" value="change_state">
                    <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                    <input type="hidden" name="new_state" value="terminado">
                    <button class="btn-accion">✔ Terminado</button>
                </form>

                <form method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                    <button class="btn-icono btn-borrar">🗑</button>
                </form>
            </div>

        </div>
    </article>
    <?php endforeach; ?>
</section>



    <!-- 🟢 TERMINADOS -->
    <section class="panel lista">
        <div class="lista-header">
            <h2>🟢 Terminados</h2>
            <span class="badge-conteo"><?php echo count($terminados); ?></span>
        </div>

        <?php foreach ($terminados as $anime): ?>
        <article class="anime-card estado-terminado">
            <div class="anime-contenido">

                <h3 class="anime-titulo" data-titulo="<?php echo h($anime['titulo']); ?>">
                    <?php echo h($anime['titulo']); ?>
                </h3>

                <?php if ($anime['fecha_inicio']): ?>
                    <p class="notas">📅 Inicio: <b><?php echo fechaEu($anime['fecha_inicio']); ?></b></p>
                <?php endif; ?>

                <?php if ($anime['fecha_fin']): ?>
                    <p class="notas">🏁 Fin: <b><?php echo fechaEu($anime['fecha_fin']); ?></b></p>
                <?php endif; ?>

                <?php if ($anime['fecha_inicio'] && $anime['fecha_fin']): ?>
                    <p class="notas">
                        ⏳ Tardé: <b><?php echo diasEntre($anime['fecha_inicio'], $anime['fecha_fin']); ?></b> días
                    </p>
                <?php endif; ?>

                <?php if ($anime['notas']): ?>
                    <p class="notas"><?php echo nl2br(h($anime['notas'])); ?></p>
                <?php endif; ?>

                <div class="acciones">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_state">
                        <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                        <input type="hidden" name="new_state" value="pendiente">
                        <button class="btn-accion">🔁 Volver a ver</button>
                    </form>

                    <form method="POST">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo h($anime['id']); ?>">
                        <button class="btn-icono btn-borrar">🗑</button>
                    </form>
                </div>

            </div>
        </article>
        <?php endforeach; ?>
    </section>

</main>

</div>

<!-- MODAL AQUÍ -->
<div id="animeModal" class="modal" style="display:none;">
    <div class="modal-content">
        <button id="cerrarModal" class="modal-close">✖</button>
        <img id="modalImagen" class="modal-img" src="" alt="">
        <h2 id="modalTitulo"></h2>
        <p id="modalDescripcion"></p>
    </div>
</div>

</body>
</html>
