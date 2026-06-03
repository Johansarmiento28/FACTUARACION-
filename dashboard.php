<?php
session_start();
include 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

// Stats desde BD
$stats = ['facturas' => 0, 'ventas' => 0, 'clientes' => 0, 'productos' => 0];

$r = $conexion->query("SELECT COUNT(*) as c FROM facturas WHERE MONTH(fecha) = MONTH(NOW()) AND YEAR(fecha) = YEAR(NOW())");
if ($r) $stats['facturas'] = $r->fetch_assoc()['c'];

$r = $conexion->query("SELECT SUM(total) as t FROM facturas WHERE MONTH(fecha) = MONTH(NOW()) AND YEAR(fecha) = YEAR(NOW())");
if ($r) $stats['ventas'] = $r->fetch_assoc()['t'] ?? 0;

$r = $conexion->query("SELECT COUNT(*) as c FROM clientes");
if ($r) $stats['clientes'] = $r->fetch_assoc()['c'];

$r = $conexion->query("SELECT COUNT(*) as c FROM productos");
if ($r) $stats['productos'] = $r->fetch_assoc()['c'];

// Últimas facturas
$ultimas = [];
$r = $conexion->query("SELECT f.id, f.total, f.fecha, c.nombre as cliente FROM facturas f LEFT JOIN clientes c ON f.cliente_id = c.id ORDER BY f.fecha DESC LIMIT 5");
if ($r) while ($row = $r->fetch_assoc()) $ultimas[] = $row;

$nombre = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario');
$rol    = htmlspecialchars($_SESSION['rol'] ?? 'Usuario');
$inicial = strtoupper(substr($nombre, 0, 1));
$hora = date('H');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 18 ? 'Buenas tardes' : 'Buenas noches');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — FactuPro</title>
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
            width: 240px;
            flex-shrink: 0;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 1.5rem 1rem;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .5rem .75rem 1.5rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 1.25rem;
        }
        .brand-icon {
            width: 34px; height: 34px;
            background: var(--gold);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: .95rem; color: var(--bg);
        }
        .brand-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--cream);
        }
        .brand-text span { color: var(--gold); }

        .user-card {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .75rem;
            background: var(--surf2);
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        .avatar {
            width: 38px; height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--gold2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--bg);
            flex-shrink: 0;
        }
        .user-info .name { font-size: .88rem; font-weight: 600; color: var(--cream); }
        .user-info .role {
            font-size: .72rem;
            color: var(--gold);
            background: rgba(201,168,76,.1);
            border: 1px solid rgba(201,168,76,.2);
            padding: .1rem .45rem;
            border-radius: 20px;
            display: inline-block;
            margin-top: .15rem;
        }

        .nav-section {
            font-size: .65rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--muted);
            padding: .5rem .75rem .3rem;
            margin-top: .5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .65rem .75rem;
            border-radius: 9px;
            color: var(--muted2);
            text-decoration: none;
            font-size: .88rem;
            font-weight: 400;
            transition: all .15s;
            margin-bottom: .15rem;
        }
        .nav-link .icon { font-size: .95rem; width: 18px; text-align: center; }
        .nav-link:hover { background: var(--surf2); color: var(--cream); }
        .nav-link.active {
            background: rgba(201,168,76,.12);
            color: var(--gold);
            border: 1px solid rgba(201,168,76,.2);
        }
        .nav-link.danger { color: var(--red); }
        .nav-link.danger:hover { background: rgba(224,92,92,.08); color: var(--red); }

        .sidebar-spacer { flex: 1; }

        /* ===== MAIN ===== */
        .main {
            flex: 1;
            overflow-y: auto;
            padding: 2.5rem 2.5rem 3rem;
            max-width: 1100px;
        }

        /* Top bar */
        .topbar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .topbar-left .eyebrow {
            font-size: .72rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: .3rem;
        }
        .topbar-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 900;
            letter-spacing: -.02em;
            color: var(--cream);
            line-height: 1.1;
        }
        .topbar-left h1 em { font-style: normal; color: var(--gold); }

        .btn-new {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .7rem 1.4rem;
            background: var(--gold);
            color: var(--bg);
            border: none;
            border-radius: 10px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: .9rem;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s, transform .1s, box-shadow .2s;
        }
        .btn-new:hover {
            background: var(--gold2);
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(201,168,76,.3);
            color: var(--bg);
        }

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2.5rem;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.25rem;
            position: relative;
            overflow: hidden;
            transition: border-color .2s, transform .2s;
            animation: fadeUp .4s ease both;
        }
        .stat-card:hover { border-color: rgba(201,168,76,.3); transform: translateY(-3px); }
        .stat-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse 80% 60% at 100% 0%, var(--glow-color, rgba(201,168,76,.06)) 0%, transparent 70%);
            pointer-events: none;
        }
        .stat-card.green  { --glow-color: rgba(62,207,142,.07); }
        .stat-card.blue   { --glow-color: rgba(78,154,241,.07); }
        .stat-card.purple { --glow-color: rgba(161,120,241,.07); }

        .stat-icon { font-size: 1.5rem; margin-bottom: .75rem; }
        .stat-label {
            font-size: .72rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--muted2);
            margin-bottom: .3rem;
        }
        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 700;
            color: var(--cream);
            letter-spacing: -.02em;
        }
        .stat-sub {
            font-size: .75rem;
            color: var(--muted);
            margin-top: .25rem;
        }
        .stat-trend {
            display: inline-flex;
            align-items: center;
            gap: .2rem;
            font-size: .72rem;
            padding: .15rem .45rem;
            border-radius: 20px;
            margin-top: .4rem;
        }
        .trend-up   { background: rgba(62,207,142,.1);  color: var(--green); }
        .trend-gold { background: rgba(201,168,76,.1);  color: var(--gold);  }
        .trend-blue { background: rgba(78,154,241,.1);  color: var(--blue);  }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .stat-card:nth-child(1) { animation-delay: .05s; }
        .stat-card:nth-child(2) { animation-delay: .1s;  }
        .stat-card:nth-child(3) { animation-delay: .15s; }
        .stat-card:nth-child(4) { animation-delay: .2s;  }

        /* Bottom grid */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            animation: fadeUp .4s .25s ease both;
        }
        .panel-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--cream);
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .panel-link {
            font-size: .75rem;
            color: var(--gold);
            text-decoration: none;
            font-family: 'Outfit', sans-serif;
            font-weight: 400;
        }
        .panel-link:hover { opacity: .7; }

        /* Recent table */
        .recent-table { width: 100%; border-collapse: collapse; }
        .recent-table th {
            font-size: .68rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--muted);
            text-align: left;
            padding: .4rem .6rem;
            border-bottom: 1px solid var(--border);
        }
        .recent-table td {
            padding: .7rem .6rem;
            font-size: .85rem;
            color: var(--muted2);
            border-bottom: 1px solid rgba(35,38,49,.6);
            vertical-align: middle;
        }
        .recent-table tr:last-child td { border-bottom: none; }
        .recent-table tr:hover td { color: var(--cream); }
        .factura-id { font-weight: 600; color: var(--cream); font-size: .82rem; }
        .amount { font-weight: 600; color: var(--green); }

        /* Quick actions */
        .quick-actions { display: flex; flex-direction: column; gap: .75rem; }
        .action-btn {
            display: flex;
            align-items: center;
            gap: .9rem;
            padding: .9rem 1rem;
            background: var(--surf2);
            border: 1px solid var(--border);
            border-radius: 12px;
            color: var(--muted2);
            text-decoration: none;
            font-size: .88rem;
            transition: all .15s;
        }
        .action-btn:hover {
            border-color: rgba(201,168,76,.3);
            color: var(--cream);
            transform: translateX(4px);
        }
        .action-btn .a-icon {
            width: 36px; height: 36px;
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .action-btn .a-label { font-weight: 500; color: var(--cream); font-size: .88rem; }
        .action-btn .a-desc  { font-size: .75rem; color: var(--muted); margin-top: .1rem; }
        .action-btn .arrow   { margin-left: auto; color: var(--muted); font-size: .8rem; }

        /* Empty state */
        .empty { text-align: center; padding: 2rem; color: var(--muted); font-size: .85rem; }

        @media (max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; flex-wrap: wrap; }
            .main { padding: 1.5rem; }
            .bottom-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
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
            <div class="name"><?= $nombre ?></div>
            <div class="role"><?= $rol ?></div>
        </div>
    </div>

    <div class="nav-section">Principal</div>
    <a href="dashboard.php" class="nav-link active"><span class="icon">🏠</span> Dashboard</a>

    <div class="nav-section">Facturación</div>
    <a href="facturas/nueva.php" class="nav-link"><span class="icon">➕</span> Nueva Factura</a>
    <a href="facturas/ver.php"   class="nav-link"><span class="icon">📋</span> Ver Facturas</a>

    <div class="nav-section">Gestión</div>
    <a href="productos.php" class="nav-link"><span class="icon">📦</span> Productos</a>
    <a href="clientes.php"  class="nav-link"><span class="icon">👥</span> Clientes</a>

    <div class="sidebar-spacer"></div>
    <a href="logout.php" class="nav-link danger"><span class="icon">🚪</span> Cerrar Sesión</a>
</aside>

<!-- MAIN -->
<main class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="eyebrow"><?= $saludo ?>, <?= $nombre ?></div>
            <h1>Panel de <em>Control</em></h1>
        </div>
        <a href="facturas/nueva.php" class="btn-new">➕ Nueva Factura</a>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🧾</div>
            <div class="stat-label">Facturas emitidas</div>
            <div class="stat-value"><?= $stats['facturas'] ?></div>
            <div class="stat-sub">Este mes</div>
            <div class="stat-trend trend-gold">📅 Mes actual</div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">💰</div>
            <div class="stat-label">Total en ventas</div>
            <div class="stat-value">$<?= number_format($stats['ventas'], 0, ',', '.') ?></div>
            <div class="stat-sub">COP este mes</div>
            <div class="stat-trend trend-up">↑ Ingresos</div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon">👥</div>
            <div class="stat-label">Clientes</div>
            <div class="stat-value"><?= $stats['clientes'] ?></div>
            <div class="stat-sub">Registrados</div>
            <div class="stat-trend trend-blue">📋 Total</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-label">Productos</div>
            <div class="stat-value"><?= $stats['productos'] ?></div>
            <div class="stat-sub">En catálogo</div>
            <div class="stat-trend trend-gold">🏪 Catálogo</div>
        </div>
    </div>

    <!-- BOTTOM -->
    <div class="bottom-grid">

        <!-- Últimas facturas -->
        <div class="panel">
            <div class="panel-title">
                Últimas Facturas
                <a href="facturas/ver.php" class="panel-link">Ver todas →</a>
            </div>
            <?php if ($ultimas): ?>
            <table class="recent-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimas as $f): ?>
                    <tr>
                        <td><span class="factura-id">#<?= str_pad($f['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                        <td><?= htmlspecialchars($f['cliente'] ?? '—') ?></td>
                        <td><?= date('d/m/y', strtotime($f['fecha'])) ?></td>
                        <td class="amount">$<?= number_format($f['total'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty">🧾 Aún no hay facturas registradas</div>
            <?php endif; ?>
        </div>

        <!-- Acciones rápidas -->
        <div class="panel">
            <div class="panel-title">Acciones Rápidas</div>
            <div class="quick-actions">
                <a href="facturas/nueva.php" class="action-btn">
                    <div class="a-icon" style="background:rgba(201,168,76,.12)">🧾</div>
                    <div>
                        <div class="a-label">Crear Factura</div>
                        <div class="a-desc">Nueva factura para un cliente</div>
                    </div>
                    <span class="arrow">→</span>
                </a>
                <a href="clientes.php" class="action-btn">
                    <div class="a-icon" style="background:rgba(78,154,241,.1)">👤</div>
                    <div>
                        <div class="a-label">Agregar Cliente</div>
                        <div class="a-desc">Registrar nuevo cliente</div>
                    </div>
                    <span class="arrow">→</span>
                </a>
                <a href="productos.php" class="action-btn">
                    <div class="a-icon" style="background:rgba(62,207,142,.1)">📦</div>
                    <div>
                        <div class="a-label">Gestionar Productos</div>
                        <div class="a-desc">Ver y editar catálogo</div>
                    </div>
                    <span class="arrow">→</span>
                </a>
                <a href="facturas/ver.php" class="action-btn">
                    <div class="a-icon" style="background:rgba(161,120,241,.1)">📊</div>
                    <div>
                        <div class="a-label">Ver Reportes</div>
                        <div class="a-desc">Historial y estadísticas</div>
                    </div>
                    <span class="arrow">→</span>
                </a>
            </div>
        </div>

    </div>
</main>

</body>
</html>