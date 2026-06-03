<?php
session_start();
include 'config/conexion.php';
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

// Obtener productos de la base de datos
$productos = [];
$resultado = $conexion->query("SELECT * FROM productos ORDER BY nombre ASC");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $productos[] = $fila;
    }
}

// Categorías simuladas por palabras clave
function getCategoriaIcono($nombre) {
    $nombre = strtolower($nombre);
    if (str_contains($nombre, 'laptop') || str_contains($nombre, 'pc') || str_contains($nombre, 'escritorio')) return ['💻', 'Computadores'];
    if (str_contains($nombre, 'celular') || str_contains($nombre, 'iphone') || str_contains($nombre, 'samsung a')) return ['📱', 'Celulares'];
    if (str_contains($nombre, 'monitor')) return ['🖥️', 'Monitores'];
    if (str_contains($nombre, 'mouse') || str_contains($nombre, 'teclado') || str_contains($nombre, 'cámara web')) return ['🖱️', 'Periféricos'];
    if (str_contains($nombre, 'audífonos') || str_contains($nombre, 'batería')) return ['🎧', 'Audio & Accesorios'];
    if (str_contains($nombre, 'impresora') || str_contains($nombre, 'router')) return ['🖨️', 'Redes & Impresión'];
    if (str_contains($nombre, 'disco') || str_contains($nombre, 'ram') || str_contains($nombre, 'tarjeta')) return ['💾', 'Componentes'];
    if (str_contains($nombre, 'tablet')) return ['📟', 'Tablets'];
    if (str_contains($nombre, 'silla') || str_contains($nombre, 'mochila')) return ['🪑', 'Mobiliario'];
    return ['📦', 'Otros'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #0b0c10;
            --surface: #13151a;
            --surface2: #1c1f28;
            --border: #252830;
            --accent: #00e5c3;
            --accent2: #7c6af7;
            --text: #e8eaf0;
            --muted: #6b7280;
            --danger: #ff4d6d;
            --success: #00c896;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ---- HEADER ---- */
        .header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(10px);
        }
        .header-brand {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: -0.03em;
            color: var(--accent);
        }
        .header-brand span { color: var(--text); }
        .header-nav { display: flex; gap: .5rem; align-items: center; }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: transparent;
            color: var(--muted);
            font-family: 'DM Sans', sans-serif;
            font-size: .85rem;
            text-decoration: none;
            transition: all .2s;
            cursor: pointer;
        }
        .btn-back:hover { border-color: var(--accent); color: var(--accent); }

        /* ---- HERO STRIP ---- */
        .hero {
            padding: 3rem 2rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        .hero-eyebrow {
            font-size: .75rem;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: .6rem;
        }
        .hero-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: -.03em;
            color: var(--text);
        }
        .hero-title em { font-style: normal; color: var(--accent); }
        .hero-sub {
            margin-top: .8rem;
            color: var(--muted);
            font-size: .95rem;
            max-width: 480px;
        }

        /* ---- TOOLBAR ---- */
        .toolbar {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
            justify-content: space-between;
        }
        .search-wrap {
            position: relative;
            flex: 1;
            min-width: 200px;
            max-width: 360px;
        }
        .search-wrap svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            padding: .6rem .9rem .6rem 2.5rem;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .9rem;
            outline: none;
            transition: border-color .2s;
        }
        .search-input:focus { border-color: var(--accent); }
        .search-input::placeholder { color: var(--muted); }

        .filter-chips { display: flex; gap: .5rem; flex-wrap: wrap; }
        .chip {
            padding: .35rem .85rem;
            border-radius: 20px;
            border: 1px solid var(--border);
            background: var(--surface2);
            color: var(--muted);
            font-size: .8rem;
            cursor: pointer;
            transition: all .15s;
            white-space: nowrap;
        }
        .chip:hover, .chip.active {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(0,229,195,.07);
        }

        .sort-select {
            padding: .6rem .9rem;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .85rem;
            outline: none;
            cursor: pointer;
        }

        /* ---- STATS BAR ---- */
        .stats-bar {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 2rem;
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .stat-pill {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .5rem 1rem;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: .82rem;
        }
        .stat-pill strong { color: var(--accent); font-weight: 600; }

        /* ---- GRID ---- */
        .grid-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 4rem;
        }
        .productos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 1.25rem;
        }

        /* ---- CARD ---- */
        .product-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            transition: transform .2s, border-color .2s, box-shadow .2s;
            position: relative;
            display: flex;
            flex-direction: column;
            animation: fadeUp .4s ease both;
        }
        .product-card:hover {
            transform: translateY(-4px);
            border-color: rgba(0,229,195,.35);
            box-shadow: 0 16px 40px rgba(0,0,0,.4), 0 0 0 1px rgba(0,229,195,.1);
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card-icon-area {
            background: var(--surface2);
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            position: relative;
            border-bottom: 1px solid var(--border);
        }
        .card-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: .68rem;
            padding: .2rem .55rem;
            border-radius: 20px;
            background: rgba(124,106,247,.15);
            color: var(--accent2);
            border: 1px solid rgba(124,106,247,.3);
            font-weight: 500;
        }

        .card-body {
            padding: 1.1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }
        .card-category {
            font-size: .72rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .card-name {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            line-height: 1.3;
            color: var(--text);
        }
        .card-price {
            margin-top: auto;
            padding-top: .75rem;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .price-value {
            font-family: 'Syne', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--accent);
        }
        .price-label { font-size: .7rem; color: var(--muted); }

        .card-actions {
            display: flex;
            gap: .5rem;
            padding: 0 1.1rem 1.1rem;
        }
        .btn-action {
            flex: 1;
            padding: .55rem;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: var(--surface2);
            color: var(--muted);
            font-size: .8rem;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all .15s;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .3rem;
        }
        .btn-action:hover { border-color: var(--accent2); color: var(--accent2); background: rgba(124,106,247,.08); }
        .btn-action.danger:hover { border-color: var(--danger); color: var(--danger); background: rgba(255,77,109,.08); }
        .btn-action.primary {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(0,229,195,.07);
        }
        .btn-action.primary:hover { background: rgba(0,229,195,.15); }

        /* ---- ADD BUTTON ---- */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .8rem 1.5rem;
            background: var(--accent);
            color: #0b0c10;
            border: none;
            border-radius: 50px;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: .9rem;
            cursor: pointer;
            box-shadow: 0 8px 30px rgba(0,229,195,.35);
            transition: transform .2s, box-shadow .2s;
            text-decoration: none;
            z-index: 50;
        }
        .fab:hover { transform: scale(1.05); box-shadow: 0 12px 40px rgba(0,229,195,.5); }

        /* ---- EMPTY STATE ---- */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--muted);
        }
        .empty-state .icon { font-size: 3.5rem; margin-bottom: 1rem; }
        .empty-state h3 { font-family: 'Syne', sans-serif; color: var(--text); margin-bottom: .5rem; }

        /* ---- MODAL ---- */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.7);
            backdrop-filter: blur(4px);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 2rem;
            width: 100%;
            max-width: 440px;
            margin: 1rem;
            animation: modalIn .25s ease;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(.95) translateY(10px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }
        .modal-title {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
        }
        .form-group { display: flex; flex-direction: column; gap: .4rem; margin-bottom: 1rem; }
        .form-group label { font-size: .8rem; color: var(--muted); letter-spacing: .05em; text-transform: uppercase; }
        .form-input {
            padding: .7rem .9rem;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem;
            outline: none;
            transition: border-color .2s;
        }
        .form-input:focus { border-color: var(--accent); }
        .modal-actions { display: flex; gap: .75rem; margin-top: 1.5rem; }
        .btn-modal {
            flex: 1;
            padding: .7rem;
            border-radius: 10px;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: .9rem;
            cursor: pointer;
            border: none;
            transition: all .15s;
        }
        .btn-cancel { background: var(--surface2); color: var(--muted); }
        .btn-cancel:hover { color: var(--text); }
        .btn-save { background: var(--accent); color: #0b0c10; }
        .btn-save:hover { opacity: .85; }

        @media (max-width: 600px) {
            .hero { padding: 2rem 1rem 1.5rem; }
            .toolbar { padding: 0 1rem 1.5rem; }
            .stats-bar { padding: 0 1rem 1.5rem; }
            .grid-container { padding: 0 1rem 4rem; }
            .header { padding: 0 1rem; }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<header class="header">
    <div class="header-brand">tech<span>store</span></div>
    <nav class="header-nav">
        <a href="dashboard.php" class="btn-back">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
            Dashboard
        </a>
    </nav>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-eyebrow">Gestión de inventario</div>
    <h1 class="hero-title">Catálogo de<br><em>Productos</em></h1>
    <p class="hero-sub">Administra tu inventario completo. Agrega, edita y organiza todos tus productos.</p>
</section>

<!-- TOOLBAR -->
<div class="toolbar">
    <div class="search-wrap">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
        </svg>
        <input type="text" class="search-input" id="searchInput" placeholder="Buscar productos…" oninput="filtrar()">
    </div>

    <div class="filter-chips" id="chips">
        <button class="chip active" onclick="setCategoria('todas', this)">Todas</button>
        <?php
        $cats = [];
        foreach ($productos as $p) {
            [,$cat] = getCategoriaIcono($p['nombre']);
            $cats[$cat] = true;
        }
        foreach (array_keys($cats) as $c):
        ?>
        <button class="chip" onclick="setCategoria('<?= htmlspecialchars($c) ?>', this)"><?= htmlspecialchars($c) ?></button>
        <?php endforeach; ?>
    </div>

    <select class="sort-select" onchange="ordenar(this.value)">
        <option value="nombre-asc">Nombre A→Z</option>
        <option value="nombre-desc">Nombre Z→A</option>
        <option value="precio-asc">Precio ↑</option>
        <option value="precio-desc">Precio ↓</option>
    </select>
</div>

<!-- STATS -->
<div class="stats-bar">
    <div class="stat-pill">📦 Total: <strong id="totalCount"><?= count($productos) ?></strong> productos</div>
    <div class="stat-pill">💰 Precio mín: <strong id="precioMin">$<?= number_format(min(array_column($productos, 'precio')), 0, ',', '.') ?></strong></div>
    <div class="stat-pill">💎 Precio máx: <strong id="precioMax">$<?= number_format(max(array_column($productos, 'precio')), 0, ',', '.') ?></strong></div>
</div>

<!-- GRID -->
<div class="grid-container">
    <div class="productos-grid" id="productosGrid">
        <?php foreach ($productos as $i => $p):
            [$icono, $cat] = getCategoriaIcono($p['nombre']);
        ?>
        <div class="product-card"
             data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>"
             data-categoria="<?= htmlspecialchars($cat) ?>"
             data-precio="<?= $p['precio'] ?>"
             style="animation-delay: <?= $i * 0.035 ?>s">
            <div class="card-icon-area">
                <span><?= $icono ?></span>
                <span class="card-badge"><?= $cat ?></span>
            </div>
            <div class="card-body">
                <div class="card-category">ID #<?= $p['id'] ?></div>
                <div class="card-name"><?= htmlspecialchars($p['nombre']) ?></div>
                <div class="card-price">
                    <div>
                        <div class="price-value">$<?= number_format($p['precio'], 0, ',', '.') ?></div>
                        <div class="price-label">COP</div>
                    </div>
                </div>
            </div>
            <div class="card-actions">
                <button class="btn-action primary" onclick="abrirEditar(<?= $p['id'] ?>, '<?= addslashes($p['nombre']) ?>', <?= $p['precio'] ?>)">
                    ✏️ Editar
                </button>
                <button class="btn-action danger" onclick="eliminar(<?= $p['id'] ?>, '<?= addslashes($p['nombre']) ?>')">
                    🗑️
                </button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($productos)): ?>
        <div class="empty-state" style="grid-column:1/-1">
            <div class="icon">📦</div>
            <h3>Sin productos</h3>
            <p>Agrega tu primer producto con el botón +</p>
        </div>
        <?php endif; ?>
    </div>

    <div class="empty-state" id="emptySearch" style="display:none">
        <div class="icon">🔍</div>
        <h3>Sin resultados</h3>
        <p>Intenta con otro término de búsqueda o categoría.</p>
    </div>
</div>

<!-- FAB -->
<button class="fab" onclick="abrirAgregar()">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
    Nuevo Producto
</button>

<!-- MODAL AGREGAR / EDITAR -->
<div class="modal-overlay" id="modalOverlay" onclick="cerrarModal(event)">
    <div class="modal" id="modal">
        <div class="modal-title" id="modalTitulo">Nuevo Producto</div>
        <form method="POST" action="productos_action.php" id="formProducto">
            <input type="hidden" name="accion" id="accionInput" value="agregar">
            <input type="hidden" name="id" id="idInput" value="">
            <div class="form-group">
                <label>Nombre del producto</label>
                <input type="text" name="nombre" id="nombreInput" class="form-input" placeholder="Ej: Laptop HP Pavilion" required>
            </div>
            <div class="form-group">
                <label>Precio (COP)</label>
                <input type="number" name="precio" id="precioInput" class="form-input" placeholder="Ej: 2450000" min="0" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-modal btn-cancel" onclick="cerrarModalDirect()">Cancelar</button>
                <button type="submit" class="btn-modal btn-save" id="btnGuardar">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ELIMINAR -->
<div class="modal-overlay" id="deleteOverlay" onclick="cerrarEliminar(event)">
    <div class="modal">
        <div class="modal-title">¿Eliminar producto?</div>
        <p style="color:var(--muted); font-size:.9rem;" id="deleteMsg"></p>
        <form method="POST" action="productos_action.php">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id" id="deleteId">
            <div class="modal-actions">
                <button type="button" class="btn-modal btn-cancel" onclick="document.getElementById('deleteOverlay').classList.remove('open')">Cancelar</button>
                <button type="submit" class="btn-modal btn-save" style="background:var(--danger)">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
let categoriaActiva = 'todas';

function filtrar() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    let visible = 0;
    cards.forEach(c => {
        const nombreMatch = c.dataset.nombre.includes(q);
        const catMatch = categoriaActiva === 'todas' || c.dataset.categoria === categoriaActiva;
        const show = nombreMatch && catMatch;
        c.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('totalCount').textContent = visible;
    document.getElementById('emptySearch').style.display = visible === 0 ? 'block' : 'none';
}

function setCategoria(cat, btn) {
    categoriaActiva = cat;
    document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    filtrar();
}

function ordenar(modo) {
    const grid = document.getElementById('productosGrid');
    const cards = [...grid.querySelectorAll('.product-card')];
    cards.sort((a, b) => {
        if (modo === 'nombre-asc') return a.dataset.nombre.localeCompare(b.dataset.nombre);
        if (modo === 'nombre-desc') return b.dataset.nombre.localeCompare(a.dataset.nombre);
        if (modo === 'precio-asc') return a.dataset.precio - b.dataset.precio;
        if (modo === 'precio-desc') return b.dataset.precio - a.dataset.precio;
    });
    cards.forEach(c => grid.appendChild(c));
}

function abrirAgregar() {
    document.getElementById('modalTitulo').textContent = 'Nuevo Producto';
    document.getElementById('accionInput').value = 'agregar';
    document.getElementById('idInput').value = '';
    document.getElementById('nombreInput').value = '';
    document.getElementById('precioInput').value = '';
    document.getElementById('btnGuardar').textContent = 'Agregar';
    document.getElementById('modalOverlay').classList.add('open');
}

function abrirEditar(id, nombre, precio) {
    document.getElementById('modalTitulo').textContent = 'Editar Producto';
    document.getElementById('accionInput').value = 'editar';
    document.getElementById('idInput').value = id;
    document.getElementById('nombreInput').value = nombre;
    document.getElementById('precioInput').value = precio;
    document.getElementById('btnGuardar').textContent = 'Guardar cambios';
    document.getElementById('modalOverlay').classList.add('open');
}

function eliminar(id, nombre) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteMsg').textContent = `"${nombre}" será eliminado permanentemente.`;
    document.getElementById('deleteOverlay').classList.add('open');
}

function cerrarModal(e) {
    if (e.target === document.getElementById('modalOverlay')) cerrarModalDirect();
}
function cerrarModalDirect() {
    document.getElementById('modalOverlay').classList.remove('open');
}
function cerrarEliminar(e) {
    if (e.target === document.getElementById('deleteOverlay'))
        document.getElementById('deleteOverlay').classList.remove('open');
}
</script>
</body>
</html>