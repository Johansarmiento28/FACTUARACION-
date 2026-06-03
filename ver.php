<?php
session_start();
include '../config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

// Fetch invoices safely
$facturas = [];
$error = null;

$query = "SELECT f.*, c.nombre AS cliente 
          FROM facturas f 
          JOIN clientes c ON f.cliente_id = c.id 
          ORDER BY f.fecha DESC";

$result = $conexion->query($query);

if ($result === false) {
    $error = "Error al cargar las facturas. Por favor intente más tarde.";
} else {
    while ($row = $result->fetch_assoc()) {
        $facturas[] = $row;
    }
    $result->free();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturas — Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg:       #0d0f14;
            --surface:  #161a22;
            --border:   #242832;
            --accent:   #f0c040;
            --accent2:  #3b82f6;
            --text:     #e8eaf0;
            --muted:    #6b7280;
            --danger:   #ef4444;
            --success:  #22c55e;
            --radius:   12px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Syne', sans-serif;
            min-height: 100vh;
        }

        /* ── Top bar ─────────────────────────── */
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 18px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .topbar-brand {
            font-size: 1.1rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: var(--accent);
        }
        .topbar-brand span { color: var(--text); }
        .topbar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.82rem;
            color: var(--muted);
        }
        .avatar {
            width: 32px; height: 32px;
            background: var(--accent);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: #000;
        }

        /* ── Page wrapper ─────────────────────── */
        .page { max-width: 1100px; margin: 0 auto; padding: 40px 24px; }

        /* ── Header row ───────────────────────── */
        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .page-title {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -1px;
            line-height: 1;
        }
        .page-title span {
            display: block;
            font-size: 0.78rem;
            font-weight: 400;
            color: var(--muted);
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .count-pill {
            display: inline-block;
            background: var(--accent);
            color: #000;
            font-size: 0.7rem;
            font-weight: 700;
            border-radius: 20px;
            padding: 2px 10px;
            margin-left: 10px;
            vertical-align: middle;
        }

        /* ── Button ───────────────────────────── */
        .btn-nueva {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--accent);
            color: #000;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.85rem;
            border: none;
            border-radius: var(--radius);
            padding: 10px 20px;
            text-decoration: none;
            transition: opacity .15s, transform .15s;
        }
        .btn-nueva:hover { opacity: .85; transform: translateY(-1px); color: #000; }

        /* ── Search ───────────────────────────── */
        .search-wrap {
            margin-bottom: 20px;
            position: relative;
        }
        .search-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: 1rem;
        }
        #buscador {
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-family: 'Syne', sans-serif;
            font-size: 0.88rem;
            padding: 11px 16px 11px 40px;
            outline: none;
            transition: border-color .2s;
        }
        #buscador:focus { border-color: var(--accent); }
        #buscador::placeholder { color: var(--muted); }

        /* ── Table card ───────────────────────── */
        .table-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
        }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #1e2330;
            padding: 13px 18px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
        }
        tbody tr {
            border-bottom: 1px solid var(--border);
            transition: background .15s;
        }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: rgba(240,192,64,.04); }
        tbody td {
            padding: 14px 18px;
            font-size: 0.88rem;
            vertical-align: middle;
        }

        .factura-num {
            font-family: 'DM Mono', monospace;
            font-size: 0.82rem;
            color: var(--accent);
            font-weight: 500;
        }
        .cliente-name { font-weight: 600; }
        .fecha-cell {
            font-family: 'DM Mono', monospace;
            font-size: 0.8rem;
            color: var(--muted);
        }
        .total-cell {
            font-family: 'DM Mono', monospace;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--success);
        }

        /* ── Action buttons ───────────────────── */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 7px;
            font-family: 'Syne', sans-serif;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            transition: background .15s, border-color .15s;
            cursor: pointer;
        }
        .btn-ver {
            background: rgba(59,130,246,.12);
            border-color: rgba(59,130,246,.3);
            color: var(--accent2);
        }
        .btn-ver:hover { background: rgba(59,130,246,.22); color: var(--accent2); }
        .btn-del {
            background: rgba(239,68,68,.1);
            border-color: rgba(239,68,68,.25);
            color: var(--danger);
        }
        .btn-del:hover { background: rgba(239,68,68,.2); }

        /* ── Empty state ──────────────────────── */
        .empty-state {
            text-align: center;
            padding: 64px 24px;
            color: var(--muted);
        }
        .empty-state i { font-size: 2.8rem; opacity: .35; margin-bottom: 14px; display: block; }
        .empty-state p { font-size: 0.92rem; }

        /* ── Error alert ──────────────────────── */
        .alert-error {
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.3);
            border-radius: var(--radius);
            color: #fca5a5;
            padding: 14px 18px;
            font-size: 0.88rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── Footer count ─────────────────────── */
        .table-footer {
            padding: 12px 18px;
            border-top: 1px solid var(--border);
            font-size: 0.75rem;
            color: var(--muted);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* ── Row animation ────────────────────── */
        tbody tr {
            animation: fadeUp .3s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        <?php foreach ($facturas as $i => $_): ?>
        tbody tr:nth-child(<?= $i + 1 ?>) { animation-delay: <?= $i * 0.03 ?>s; }
        <?php endforeach; ?>
    </style>
</head>
<body>

<!-- Top bar -->
<header class="topbar">
    <div class="topbar-brand">FACTURA<span>PRO</span></div>
    <div class="topbar-user">
        <span><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
        <div class="avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?></div>
    </div>
</header>

<main class="page">

    <!-- Page header -->
    <div class="page-header">
        <div class="page-title">
            <span>Módulo de facturación</span>
            Facturas
            <span class="count-pill"><?= count($facturas) ?></span>
        </div>
        <a href="nueva.php" class="btn-nueva">
            <i class="bi bi-plus-lg"></i> Nueva Factura
        </a>
    </div>

    <!-- Error -->
    <?php if ($error): ?>
        <div class="alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <?php if (!$error && count($facturas) > 0): ?>
    <div class="search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" id="buscador" placeholder="Buscar por N° factura, cliente o fecha…" autocomplete="off">
    </div>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-card">
        <?php if (!$error && count($facturas) > 0): ?>
        <table id="tablaFacturas">
            <thead>
                <tr>
                    <th>N° Factura</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($facturas as $row): ?>
                <tr>
                    <td><span class="factura-num">#<?= htmlspecialchars($row['numero_factura']) ?></span></td>
                    <td><span class="cliente-name"><?= htmlspecialchars($row['cliente']) ?></span></td>
                    <td><span class="fecha-cell"><?= htmlspecialchars(date('d/m/Y', strtotime($row['fecha']))) ?></span></td>
                    <td><span class="total-cell">$<?= number_format((float)$row['total'], 2, '.', ',') ?></span></td>
                    <td>
                        <a href="ver.php?id=<?= (int)$row['id'] ?>" class="btn-action btn-ver">
                            <i class="bi bi-eye"></i> Ver
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="table-footer">
            <span id="countLabel"><?= count($facturas) ?> factura(s) en total</span>
            <span>Ordenado por fecha descendente</span>
        </div>

        <?php elseif (!$error): ?>
        <div class="empty-state">
            <i class="bi bi-receipt"></i>
            <p>No hay facturas registradas aún.</p>
            <a href="nueva.php" class="btn-nueva mt-3" style="display:inline-flex;">
                <i class="bi bi-plus-lg"></i> Crear primera factura
            </a>
        </div>
        <?php endif; ?>
    </div>

</main>

<script>
const buscador = document.getElementById('buscador');
const tabla    = document.getElementById('tablaFacturas');
const label    = document.getElementById('countLabel');

if (buscador && tabla) {
    buscador.addEventListener('input', () => {
        const q = buscador.value.toLowerCase().trim();
        const filas = tabla.querySelectorAll('tbody tr');
        let visible = 0;

        filas.forEach(fila => {
            const texto = fila.textContent.toLowerCase();
            const match = texto.includes(q);
            fila.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        label.textContent = q
            ? `${visible} resultado(s) para "${buscador.value}"`
            : `${filas.length} factura(s) en total`;
    });
}
</script>
</body>
</html>