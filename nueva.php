<?php
session_start();
include '../config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

// Cargar clientes y productos
$clientes = [];
$r = $conexion->query("SELECT id, nombre FROM clientes ORDER BY nombre ASC");
if ($r) while ($row = $r->fetch_assoc()) $clientes[] = $row;

$productos_lista = [];
$r = $conexion->query("SELECT id, nombre, precio FROM productos ORDER BY nombre ASC");
$productos_json = [];
if ($r) while ($row = $r->fetch_assoc()) {
    $productos_lista[] = $row;
    $productos_json[]  = ['id' => $row['id'], 'nombre' => $row['nombre'], 'precio' => (float)$row['precio']];
}

$nombre_usuario = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario');
$inicial = strtoupper(substr($nombre_usuario, 0, 1));
$rol = htmlspecialchars($_SESSION['rol'] ?? 'Usuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Factura — FactuPro</title>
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
            position: sticky; top: 0; height: 100vh; overflow-y: auto;
        }
        .sidebar-brand {
            display: flex; align-items: center; gap: .6rem;
            padding: .5rem .75rem 1.5rem;
            border-bottom: 1px solid var(--border); margin-bottom: 1.25rem;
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
        .user-info .name  { font-size: .88rem; font-weight: 600; color: var(--cream); }
        .user-info .role  {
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
        .main { flex: 1; overflow-y: auto; padding: 2.5rem 2.5rem 3rem; max-width: 980px; }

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

        .btn-back {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .6rem 1.1rem;
            background: var(--surf2); color: var(--muted2);
            border: 1px solid var(--border); border-radius: 10px;
            font-size: .85rem; text-decoration: none; transition: all .15s;
        }
        .btn-back:hover { border-color: var(--gold); color: var(--gold); }

        /* Form card */
        .form-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.75rem;
            margin-bottom: 1.25rem;
            animation: fadeUp .4s ease both;
        }
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(14px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .form-card:nth-child(2) { animation-delay: .07s; }
        .form-card:nth-child(3) { animation-delay: .14s; }

        .card-section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem; font-weight: 700;
            color: var(--cream); margin-bottom: 1.25rem;
            display: flex; align-items: center; gap: .5rem;
        }
        .card-section-title .dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--gold); flex-shrink: 0;
        }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { display: flex; flex-direction: column; gap: .4rem; }
        .form-group label {
            font-size: .72rem; letter-spacing: .1em;
            text-transform: uppercase; color: var(--muted);
        }
        .form-input, .form-select {
            padding: .72rem .9rem;
            background: var(--surf2); border: 1px solid var(--border);
            border-radius: 10px; color: var(--cream);
            font-family: 'Outfit', sans-serif; font-size: .92rem;
            outline: none; transition: border-color .2s; width: 100%;
            appearance: none;
        }
        .form-input:focus, .form-select:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201,168,76,.1);
        }
        .form-input::placeholder { color: #3e4460; }
        .form-select option { background: var(--surf2); color: var(--cream); }

        /* Products table area */
        .table-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 1rem;
        }
        .btn-add-row {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .55rem 1rem;
            background: rgba(201,168,76,.1); color: var(--gold);
            border: 1px solid rgba(201,168,76,.25); border-radius: 9px;
            font-size: .85rem; font-family: 'Outfit', sans-serif;
            cursor: pointer; transition: all .15s;
        }
        .btn-add-row:hover { background: rgba(201,168,76,.18); }

        .products-table { width: 100%; border-collapse: collapse; }
        .products-table thead tr {
            background: var(--surf2);
            border-bottom: 1px solid var(--border);
        }
        .products-table th {
            font-size: .68rem; letter-spacing: .1em;
            text-transform: uppercase; color: var(--muted);
            padding: .75rem .9rem; text-align: left;
        }
        .products-table th.right { text-align: right; }
        .products-table td {
            padding: .6rem .5rem;
            border-bottom: 1px solid rgba(35,38,49,.5);
            vertical-align: middle;
        }
        .products-table tr:last-child td { border-bottom: none; }

        .table-select, .table-input {
            width: 100%; padding: .55rem .75rem;
            background: var(--bg); border: 1px solid var(--border);
            border-radius: 8px; color: var(--cream);
            font-family: 'Outfit', sans-serif; font-size: .85rem;
            outline: none; transition: border-color .2s;
        }
        .table-select:focus, .table-input:focus { border-color: var(--gold); }
        .table-select option { background: var(--surf2); }
        .table-input[readonly] {
            color: var(--green); font-weight: 500;
            background: rgba(62,207,142,.04);
            border-color: rgba(62,207,142,.15);
        }
        .subtotal-cell {
            text-align: right; font-weight: 600;
            color: var(--green); font-size: .9rem; padding-right: .9rem;
        }

        .btn-remove {
            width: 32px; height: 32px;
            display: flex; align-items: center; justify-content: center;
            background: rgba(224,92,92,.08); border: 1px solid rgba(224,92,92,.2);
            border-radius: 7px; cursor: pointer; color: var(--red);
            font-size: .85rem; transition: all .12s; flex-shrink: 0;
        }
        .btn-remove:hover { background: rgba(224,92,92,.18); }

        /* Total bar */
        .total-bar {
            background: var(--surf2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.1rem 1.5rem;
            display: flex; align-items: center;
            justify-content: space-between;
            flex-wrap: wrap; gap: .75rem;
        }
        .total-label { font-size: .8rem; color: var(--muted2); }
        .total-value {
            font-family: 'Playfair Display', serif;
            font-size: 2rem; font-weight: 900;
            color: var(--gold); letter-spacing: -.02em;
        }
        .total-sub { font-size: .72rem; color: var(--muted); }

        /* Submit */
        .form-actions { display: flex; gap: 1rem; margin-top: 1.5rem; flex-wrap: wrap; }
        .btn-submit {
            flex: 1; min-width: 200px;
            padding: .9rem 1.5rem;
            background: var(--gold); color: var(--bg);
            border: none; border-radius: 12px;
            font-family: 'Playfair Display', serif; font-weight: 700;
            font-size: 1rem; cursor: pointer;
            transition: background .15s, transform .1s, box-shadow .2s;
        }
        .btn-submit:hover {
            background: var(--gold2); transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(201,168,76,.3);
        }
        .btn-cancel-form {
            padding: .9rem 1.5rem;
            background: var(--surf2); color: var(--muted2);
            border: 1px solid var(--border); border-radius: 12px;
            font-family: 'Outfit', sans-serif; font-size: .92rem;
            text-decoration: none; display: inline-flex;
            align-items: center; transition: all .15s;
        }
        .btn-cancel-form:hover { color: var(--cream); border-color: var(--muted2); }

        /* Empty rows hint */
        .no-rows {
            text-align: center; padding: 2.5rem;
            color: var(--muted); font-size: .88rem;
        }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; }
            .main { padding: 1.5rem; }
            .form-row { grid-template-columns: 1fr; }
        }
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
    <a href="../dashboard.php" class="nav-link"><span class="icon">🏠</span> Dashboard</a>
    <div class="nav-section">Facturación</div>
    <a href="nueva.php"  class="nav-link active"><span class="icon">➕</span> Nueva Factura</a>
    <a href="ver.php"    class="nav-link"><span class="icon">📋</span> Ver Facturas</a>
    <div class="nav-section">Gestión</div>
    <a href="../productos.php" class="nav-link"><span class="icon">📦</span> Productos</a>
    <a href="../clientes.php"  class="nav-link"><span class="icon">👥</span> Clientes</a>
    <div class="sidebar-spacer"></div>
    <a href="../logout.php" class="nav-link danger"><span class="icon">🚪</span> Cerrar Sesión</a>
</aside>

<!-- MAIN -->
<main class="main">
    <div class="topbar">
        <div class="topbar-left">
            <div class="eyebrow">Facturación</div>
            <h1>Nueva <em>Factura</em></h1>
        </div>
        <a href="../dashboard.php" class="btn-back">← Volver al Dashboard</a>
    </div>

    <form action="guardar.php" method="POST" id="facturaForm">

        <!-- DATOS GENERALES -->
        <div class="form-card">
            <div class="card-section-title"><div class="dot"></div> Datos Generales</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Cliente *</label>
                    <select name="cliente_id" class="form-select" required>
                        <option value="">Seleccione un cliente…</option>
                        <?php foreach ($clientes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha</label>
                    <input type="date" name="fecha" class="form-input" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
        </div>

        <!-- PRODUCTOS -->
        <div class="form-card">
            <div class="table-header">
                <div class="card-section-title" style="margin-bottom:0"><div class="dot"></div> Productos / Servicios</div>
                <button type="button" class="btn-add-row" onclick="agregarFila()">➕ Agregar línea</button>
            </div>

            <table class="products-table">
                <thead>
                    <tr>
                        <th style="width:42%">Producto</th>
                        <th style="width:12%">Cant.</th>
                        <th style="width:20%">Precio unit.</th>
                        <th class="right" style="width:18%">Subtotal</th>
                        <th style="width:8%"></th>
                    </tr>
                </thead>
                <tbody id="tbody"></tbody>
            </table>

            <div id="noRows" class="no-rows">
                Haz clic en <strong style="color:var(--gold)">Agregar línea</strong> para comenzar
            </div>
        </div>

        <!-- TOTAL -->
        <div class="total-bar">
            <div>
                <div class="total-label">Total a facturar</div>
                <div class="total-sub">Incluye todos los productos</div>
            </div>
            <div style="text-align:right">
                <div class="total-value">$<span id="totalDisplay">0</span></div>
                <div class="total-sub">COP</div>
            </div>
        </div>
        <input type="hidden" name="total" id="totalInput" value="0">

        <!-- ACCIONES -->
        <div class="form-actions">
            <button type="submit" class="btn-submit" id="btnGuardar" disabled>
                🧾 Guardar Factura
            </button>
            <a href="../dashboard.php" class="btn-cancel-form">Cancelar</a>
        </div>

    </form>
</main>

<script>
const PRODUCTOS = <?= json_encode($productos_json) ?>;

function fmt(n) {
    return new Intl.NumberFormat('es-CO').format(Math.round(n));
}

function agregarFila() {
    document.getElementById('noRows').style.display = 'none';

    const tbody = document.getElementById('tbody');
    const tr = document.createElement('tr');

    let opts = `<option value="">Seleccione producto…</option>`;
    PRODUCTOS.forEach(p => {
        opts += `<option value="${p.id}" data-precio="${p.precio}">${p.nombre}</option>`;
    });

    tr.innerHTML = `
        <td>
            <select class="table-select" name="producto_id[]" onchange="onProductoChange(this)" required>
                ${opts}
            </select>
        </td>
        <td>
            <input type="number" class="table-input" name="cantidad[]"
                   value="1" min="1" oninput="recalcFila(this)" required>
        </td>
        <td>
            <input type="number" class="table-input" name="precio[]"
                   readonly placeholder="—">
        </td>
        <td class="subtotal-cell">—</td>
        <td style="text-align:center">
            <button type="button" class="btn-remove" onclick="eliminarFila(this)" title="Eliminar fila">✕</button>
        </td>
    `;
    tbody.appendChild(tr);
    tr.querySelector('select').focus();
    recalcTotal();
}

function onProductoChange(sel) {
    const fila  = sel.closest('tr');
    const opt   = sel.options[sel.selectedIndex];
    const precio = opt ? parseFloat(opt.dataset.precio) || 0 : 0;
    fila.cells[2].querySelector('input').value = precio || '';
    recalcFila(fila.cells[1].querySelector('input'));
}

function recalcFila(cantInput) {
    const fila   = cantInput.closest('tr');
    const cant   = parseFloat(cantInput.value) || 0;
    const precio = parseFloat(fila.cells[2].querySelector('input').value) || 0;
    const sub    = cant * precio;
    fila.cells[3].textContent = sub > 0 ? '$' + fmt(sub) : '—';
    recalcTotal();
}

function eliminarFila(btn) {
    btn.closest('tr').remove();
    recalcTotal();
    if (!document.querySelector('#tbody tr'))
        document.getElementById('noRows').style.display = 'block';
}

function recalcTotal() {
    let total = 0;
    document.querySelectorAll('#tbody tr').forEach(tr => {
        const cant   = parseFloat(tr.cells[1].querySelector('input').value) || 0;
        const precio = parseFloat(tr.cells[2].querySelector('input').value) || 0;
        total += cant * precio;
    });
    document.getElementById('totalDisplay').textContent = fmt(total);
    document.getElementById('totalInput').value = total.toFixed(2);

    // Habilitar guardar solo si hay filas con producto seleccionado
    const hayProductos = [...document.querySelectorAll('#tbody select')]
        .some(s => s.value !== '');
    document.getElementById('btnGuardar').disabled = !hayProductos || total === 0;
}

// Primera fila automática
agregarFila();
</script>
</body>
</html>