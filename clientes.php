<?php
session_start();
include 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

// Obtener clientes
$clientes = [];
$r = $conexion->query("SELECT * FROM clientes ORDER BY nombre ASC");
if ($r) while ($row = $r->fetch_assoc()) $clientes[] = $row;

$nombre_usuario = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario');
$inicial = strtoupper(substr($nombre_usuario, 0, 1));
$rol = htmlspecialchars($_SESSION['rol'] ?? 'Usuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes — FactuPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:      #0b0d12;
            --surface: #111318;
            --surf2:   #191c25;
            --border:  #232631;
            --gold:    #c9a84c;
            --gold2:   #e8c96e;
            --cream:   #e8e4da;
            --muted:   #5a6077;
            --muted2:  #8892aa;
            --green:   #3ecf8e;
            --blue:    #4e9af1;
            --red:     #e05c5c;
        }

        html, body { height: 100%; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: var(--cream);
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 240px; flex-shrink: 0;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
            padding: 1.5rem 1rem;
            position: sticky; top: 0; height: 100vh;
            overflow-y: auto;
        }
        .sidebar-brand {
            display: flex; align-items: center; gap: .6rem;
            padding: .5rem .75rem 1.5rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 1.25rem;
        }
        .brand-icon {
            width: 34px; height: 34px; background: var(--gold);
            border-radius: 8px; display: flex; align-items: center;
            justify-content: center; font-size: .95rem; color: var(--bg);
        }
        .brand-text { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: 700; color: var(--cream); }
        .brand-text span { color: var(--gold); }
        .user-card {
            display: flex; align-items: center; gap: .75rem;
            padding: .75rem; background: var(--surf2);
            border-radius: 12px; margin-bottom: 1.5rem;
        }
        .avatar {
            width: 38px; height: 38px; border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--gold2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif; font-weight: 700;
            font-size: 1rem; color: var(--bg); flex-shrink: 0;
        }
        .user-info .name { font-size: .88rem; font-weight: 600; color: var(--cream); }
        .user-info .role {
            font-size: .72rem; color: var(--gold);
            background: rgba(201,168,76,.1); border: 1px solid rgba(201,168,76,.2);
            padding: .1rem .45rem; border-radius: 20px;
            display: inline-block; margin-top: .15rem;
        }
        .nav-section {
            font-size: .65rem; letter-spacing: .14em; text-transform: uppercase;
            color: var(--muted); padding: .5rem .75rem .3rem; margin-top: .5rem;
        }
        .nav-link {
            display: flex; align-items: center; gap: .65rem;
            padding: .65rem .75rem; border-radius: 9px;
            color: var(--muted2); text-decoration: none;
            font-size: .88rem; transition: all .15s; margin-bottom: .15rem;
        }
        .nav-link .icon { font-size: .95rem; width: 18px; text-align: center; }
        .nav-link:hover { background: var(--surf2); color: var(--cream); }
        .nav-link.active { background: rgba(201,168,76,.12); color: var(--gold); border: 1px solid rgba(201,168,76,.2); }
        .nav-link.danger { color: var(--red); }
        .nav-link.danger:hover { background: rgba(224,92,92,.08); }
        .sidebar-spacer { flex: 1; }

        /* ===== MAIN ===== */
        .main { flex: 1; overflow-y: auto; padding: 2.5rem 2.5rem 3rem; }

        .topbar {
            display: flex; align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;
        }
        .topbar-left .eyebrow {
            font-size: .72rem; letter-spacing: .14em;
            text-transform: uppercase; color: var(--gold); margin-bottom: .3rem;
        }
        .topbar-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem; font-weight: 900;
            letter-spacing: -.02em; color: var(--cream); line-height: 1.1;
        }
        .topbar-left h1 em { font-style: normal; color: var(--gold); }

        .btn-gold {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .7rem 1.4rem; background: var(--gold); color: var(--bg);
            border: none; border-radius: 10px;
            font-family: 'Playfair Display', serif; font-weight: 700;
            font-size: .9rem; text-decoration: none; cursor: pointer;
            transition: background .15s, transform .1s, box-shadow .2s;
        }
        .btn-gold:hover {
            background: var(--gold2); transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(201,168,76,.3); color: var(--bg);
        }

        /* Toolbar */
        .toolbar {
            display: flex; align-items: center;
            gap: 1rem; flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .search-wrap { position: relative; flex: 1; min-width: 200px; max-width: 340px; }
        .search-wrap .s-icon {
            position: absolute; left: 12px; top: 50%;
            transform: translateY(-50%); color: var(--muted); pointer-events: none;
        }
        .search-input {
            width: 100%; padding: .6rem .9rem .6rem 2.4rem;
            background: var(--surf2); border: 1px solid var(--border);
            border-radius: 10px; color: var(--cream);
            font-family: 'Outfit', sans-serif; font-size: .88rem;
            outline: none; transition: border-color .2s;
        }
        .search-input:focus { border-color: var(--gold); }
        .search-input::placeholder { color: var(--muted); }

        .stat-pill {
            display: flex; align-items: center; gap: .4rem;
            padding: .5rem .9rem;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 10px; font-size: .82rem; color: var(--muted2);
            white-space: nowrap;
        }
        .stat-pill strong { color: var(--gold); }

        /* Table */
        .table-wrap {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 16px; overflow: hidden;
        }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead { background: var(--surf2); }
        .data-table th {
            font-size: .68rem; letter-spacing: .12em;
            text-transform: uppercase; color: var(--muted);
            padding: .9rem 1.1rem; text-align: left;
            border-bottom: 1px solid var(--border);
        }
        .data-table td {
            padding: .85rem 1.1rem; font-size: .88rem;
            color: var(--muted2); border-bottom: 1px solid rgba(35,38,49,.5);
            vertical-align: middle;
        }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tbody tr { transition: background .12s; }
        .data-table tbody tr:hover td { background: var(--surf2); color: var(--cream); }

        .client-name { font-weight: 600; color: var(--cream); display: flex; align-items: center; gap: .6rem; }
        .client-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, var(--surf2), var(--border));
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: .78rem; font-weight: 700;
            color: var(--gold); flex-shrink: 0;
        }

        .badge {
            display: inline-flex; align-items: center;
            padding: .2rem .6rem; border-radius: 20px;
            font-size: .72rem; font-weight: 500;
        }
        .badge-active { background: rgba(62,207,142,.1); color: var(--green); border: 1px solid rgba(62,207,142,.2); }
        .badge-inactive { background: rgba(90,96,119,.1); color: var(--muted2); border: 1px solid var(--border); }

        .actions { display: flex; gap: .4rem; }
        .btn-sm {
            padding: .35rem .75rem; border-radius: 7px;
            border: 1px solid var(--border); background: var(--surf2);
            color: var(--muted2); font-size: .78rem;
            font-family: 'Outfit', sans-serif;
            cursor: pointer; transition: all .12s;
            text-decoration: none; display: inline-flex; align-items: center; gap: .3rem;
        }
        .btn-sm:hover { border-color: var(--gold); color: var(--gold); background: rgba(201,168,76,.07); }
        .btn-sm.danger:hover { border-color: var(--red); color: var(--red); background: rgba(224,92,92,.07); }

        .empty-state {
            text-align: center; padding: 4rem 2rem; color: var(--muted);
        }
        .empty-state .e-icon { font-size: 3rem; margin-bottom: 1rem; }
        .empty-state h3 { font-family: 'Playfair Display', serif; color: var(--cream); margin-bottom: .4rem; }

        /* ===== MODAL ===== */
        .overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.7); backdrop-filter: blur(4px);
            z-index: 200; align-items: center; justify-content: center;
        }
        .overlay.open { display: flex; }
        .modal {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 20px; padding: 2rem;
            width: 100%; max-width: 460px; margin: 1rem;
            animation: mIn .25s ease;
        }
        @keyframes mIn {
            from { opacity:0; transform: scale(.95) translateY(10px); }
            to   { opacity:1; transform: scale(1) translateY(0); }
        }
        .modal-title {
            font-family: 'Playfair Display', serif; font-weight: 800;
            font-size: 1.3rem; margin-bottom: 1.5rem; color: var(--cream);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { display: flex; flex-direction: column; gap: .4rem; margin-bottom: 1rem; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label {
            font-size: .72rem; letter-spacing: .1em;
            text-transform: uppercase; color: var(--muted);
        }
        .form-input {
            padding: .7rem .9rem; background: var(--surf2);
            border: 1px solid var(--border); border-radius: 10px;
            color: var(--cream); font-family: 'Outfit', sans-serif;
            font-size: .92rem; outline: none; transition: border-color .2s;
        }
        .form-input:focus { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,168,76,.1); }
        .form-input::placeholder { color: #3e4460; }
        .modal-actions { display: flex; gap: .75rem; margin-top: 1.5rem; }
        .btn-modal {
            flex: 1; padding: .7rem; border-radius: 10px;
            font-family: 'Playfair Display', serif; font-weight: 700;
            font-size: .9rem; cursor: pointer; border: none; transition: all .15s;
        }
        .btn-cancel { background: var(--surf2); color: var(--muted2); }
        .btn-cancel:hover { color: var(--cream); }
        .btn-save { background: var(--gold); color: var(--bg); }
        .btn-save:hover { background: var(--gold2); }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; }
            .main { padding: 1.5rem; }
        }
        @media (max-width: 540px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">💼</div>
        <div class="brand-text">Factu<span>Pro</span></div>
    </div>
    <div class="user-card">
        <div class="avatar"><?= $inicial ?></div>
        <div class="user-info">
            <div class="name"><?= $nombre_usuario ?></div>
            <div class="role"><?= $rol ?></div>
        </div>
    </div>
    <div class="nav-section">Principal</div>
    <a href="dashboard.php" class="nav-link"><span class="icon">🏠</span> Dashboard</a>
    <div class="nav-section">Facturación</div>
    <a href="facturas/nueva.php" class="nav-link"><span class="icon">➕</span> Nueva Factura</a>
    <a href="facturas/ver.php"   class="nav-link"><span class="icon">📋</span> Ver Facturas</a>
    <div class="nav-section">Gestión</div>
    <a href="productos.php" class="nav-link"><span class="icon">📦</span> Productos</a>
    <a href="clientes.php"  class="nav-link active"><span class="icon">👥</span> Clientes</a>
    <div class="sidebar-spacer"></div>
    <a href="logout.php" class="nav-link danger"><span class="icon">🚪</span> Cerrar Sesión</a>
</aside>

<!-- MAIN -->
<main class="main">
    <div class="topbar">
        <div class="topbar-left">
            <div class="eyebrow">Gestión de contactos</div>
            <h1>Base de <em>Clientes</em></h1>
        </div>
        <button class="btn-gold" onclick="abrirAgregar()">➕ Nuevo Cliente</button>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <span class="s-icon">🔍</span>
            <input type="text" class="search-input" id="searchInput"
                   placeholder="Buscar por nombre, email, teléfono…" oninput="filtrar()">
        </div>
        <div class="stat-pill">👥 Total: <strong id="totalCount"><?= count($clientes) ?></strong></div>
    </div>

    <!-- TABLE -->
    <div class="table-wrap">
        <?php if ($clientes): ?>
        <table class="data-table" id="clientesTable">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Documento</th>
                    <th>Ciudad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbody">
            <?php foreach ($clientes as $c): ?>
            <tr data-search="<?= strtolower(htmlspecialchars($c['nombre'].'|'.($c['email']??'').'|'.($c['telefono']??''))) ?>">
                <td>
                    <div class="client-name">
                        <div class="client-avatar"><?= strtoupper(substr($c['nombre'], 0, 1)) ?></div>
                        <?= htmlspecialchars($c['nombre']) ?>
                    </div>
                </td>
                <td><?= htmlspecialchars($c['email'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['telefono'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['documento'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['ciudad'] ?? '—') ?></td>
                <td>
                    <span class="badge badge-active">● Activo</span>
                </td>
                <td>
                    <div class="actions">
                        <button class="btn-sm" onclick="abrirEditar(
                            <?= $c['id'] ?>,
                            '<?= addslashes($c['nombre']) ?>',
                            '<?= addslashes($c['email'] ?? '') ?>',
                            '<?= addslashes($c['telefono'] ?? '') ?>',
                            '<?= addslashes($c['documento'] ?? '') ?>',
                            '<?= addslashes($c['ciudad'] ?? '') ?>'
                        )">✏️ Editar</button>
                        <button class="btn-sm danger" onclick="eliminar(<?= $c['id'] ?>, '<?= addslashes($c['nombre']) ?>')">🗑️</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="e-icon">👥</div>
            <h3>Sin clientes registrados</h3>
            <p>Agrega tu primer cliente con el botón de arriba.</p>
        </div>
        <?php endif; ?>
    </div>

    <div class="empty-state" id="emptySearch" style="display:none">
        <div class="e-icon">🔍</div>
        <h3>Sin resultados</h3>
        <p>Intenta con otro término de búsqueda.</p>
    </div>
</main>

<!-- MODAL AGREGAR/EDITAR -->
<div class="overlay" id="overlay" onclick="cerrarOverlay(event)">
    <div class="modal">
        <div class="modal-title" id="modalTitulo">Nuevo Cliente</div>
        <form method="POST" action="clientes_action.php">
            <input type="hidden" name="accion" id="accionInput" value="agregar">
            <input type="hidden" name="id" id="idInput">
            <div class="form-row">
                <div class="form-group full">
                    <label>Nombre completo *</label>
                    <input type="text" name="nombre" id="iNombre" class="form-input" placeholder="Ej: María García" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="iEmail" class="form-input" placeholder="correo@ejemplo.com">
                </div>
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="text" name="telefono" id="iTelefono" class="form-input" placeholder="300 000 0000">
                </div>
                <div class="form-group">
                    <label>Documento / NIT</label>
                    <input type="text" name="documento" id="iDocumento" class="form-input" placeholder="123456789">
                </div>
                <div class="form-group">
                    <label>Ciudad</label>
                    <input type="text" name="ciudad" id="iCiudad" class="form-input" placeholder="Bogotá">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-modal btn-cancel" onclick="cerrar()">Cancelar</button>
                <button type="submit" class="btn-modal btn-save" id="btnGuardar">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ELIMINAR -->
<div class="overlay" id="deleteOverlay" onclick="cerrarDelete(event)">
    <div class="modal">
        <div class="modal-title">¿Eliminar cliente?</div>
        <p style="color:var(--muted2);font-size:.9rem;margin-bottom:1.5rem" id="deleteMsg"></p>
        <form method="POST" action="clientes_action.php">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id" id="deleteId">
            <div class="modal-actions">
                <button type="button" class="btn-modal btn-cancel" onclick="document.getElementById('deleteOverlay').classList.remove('open')">Cancelar</button>
                <button type="submit" class="btn-modal btn-save" style="background:var(--red)">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
function filtrar() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#tbody tr');
    let visible = 0;
    rows.forEach(r => {
        const show = r.dataset.search.includes(q);
        r.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('totalCount').textContent = visible;
    document.getElementById('emptySearch').style.display = visible === 0 ? 'block' : 'none';
    document.querySelector('.table-wrap').style.display = visible === 0 ? 'none' : '';
}

function abrirAgregar() {
    document.getElementById('modalTitulo').textContent = 'Nuevo Cliente';
    document.getElementById('accionInput').value = 'agregar';
    document.getElementById('idInput').value = '';
    ['iNombre','iEmail','iTelefono','iDocumento','iCiudad'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('btnGuardar').textContent = 'Agregar';
    document.getElementById('overlay').classList.add('open');
}

function abrirEditar(id, nombre, email, telefono, documento, ciudad) {
    document.getElementById('modalTitulo').textContent = 'Editar Cliente';
    document.getElementById('accionInput').value = 'editar';
    document.getElementById('idInput').value = id;
    document.getElementById('iNombre').value = nombre;
    document.getElementById('iEmail').value = email;
    document.getElementById('iTelefono').value = telefono;
    document.getElementById('iDocumento').value = documento;
    document.getElementById('iCiudad').value = ciudad;
    document.getElementById('btnGuardar').textContent = 'Guardar cambios';
    document.getElementById('overlay').classList.add('open');
}

function eliminar(id, nombre) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteMsg').textContent = `"${nombre}" será eliminado permanentemente.`;
    document.getElementById('deleteOverlay').classList.add('open');
}

function cerrar() { document.getElementById('overlay').classList.remove('open'); }
function cerrarOverlay(e) { if (e.target === document.getElementById('overlay')) cerrar(); }
function cerrarDelete(e) { if (e.target === document.getElementById('deleteOverlay')) document.getElementById('deleteOverlay').classList.remove('open'); }
</script>
</body>
</html>