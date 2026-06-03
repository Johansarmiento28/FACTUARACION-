<?php
session_start();
include '../config/conexion.php';

// ── Autenticación ──────────────────────────────────────────────────────────────
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

// ── Solo acepta POST ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ver.php");
    exit();
}

// ── Helpers ────────────────────────────────────────────────────────────────────
function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// ── Recoger y validar datos ────────────────────────────────────────────────────
$cliente_id  = (int)($_POST['cliente_id'] ?? 0);
$usuario_id  = (int)$_SESSION['usuario_id'];
$errores     = [];

if ($cliente_id <= 0) {
    $errores[] = "Debe seleccionar un cliente válido.";
}

// Construir líneas de detalle (filtrando vacías)
$lineas = [];
$producto_ids = $_POST['producto_id'] ?? [];
$cantidades   = $_POST['cantidad']    ?? [];
$precios      = $_POST['precio']      ?? [];

if (!is_array($producto_ids) || count($producto_ids) === 0) {
    $errores[] = "La factura debe tener al menos un producto.";
} else {
    foreach ($producto_ids as $i => $pid) {
        $pid      = (int)$pid;
        $cantidad = (int)($cantidades[$i] ?? 0);
        $precio   = (float)($precios[$i] ?? 0);

        if ($pid <= 0)      continue; // fila vacía, ignorar
        if ($cantidad <= 0) { $errores[] = "La cantidad del producto #{$pid} debe ser mayor a 0."; continue; }
        if ($precio < 0)    { $errores[] = "El precio del producto #{$pid} no puede ser negativo."; continue; }

        $lineas[] = compact('pid', 'cantidad', 'precio');
    }

    if (count($lineas) === 0 && empty($errores)) {
        $errores[] = "La factura debe tener al menos un producto con cantidad válida.";
    }
}

// Si hay errores, mostrar página de error
if (!empty($errores)) {
    mostrarResultado('error', '', $errores);
    exit();
}

// ── Transacción ────────────────────────────────────────────────────────────────
$numero_factura = "F-" . date("YmdHis") . "-" . rand(10, 99);

try {
    $conexion->begin_transaction();

    // 1. Insertar cabecera de factura
    $stmt = $conexion->prepare(
        "INSERT INTO facturas (numero_factura, cliente_id, usuario_id, subtotal, iva, total, fecha)
         VALUES (?, ?, ?, 0, 0, 0, NOW())"
    );
    if (!$stmt) throw new RuntimeException("Error preparando factura: " . $conexion->error);
    $stmt->bind_param("sii", $numero_factura, $cliente_id, $usuario_id);
    $stmt->execute();
    $factura_id = $conexion->insert_id;
    $stmt->close();

    // 2. Insertar detalles
    $det = $conexion->prepare(
        "INSERT INTO factura_detalles (factura_id, producto_id, cantidad, precio_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?)"
    );
    if (!$det) throw new RuntimeException("Error preparando detalle: " . $conexion->error);

    $subtotal = 0.0;
    foreach ($lineas as $linea) {
        $sub       = $linea['cantidad'] * $linea['precio'];
        $subtotal += $sub;
        $det->bind_param("iiidd", $factura_id, $linea['pid'], $linea['cantidad'], $linea['precio'], $sub);
        $det->execute();
    }
    $det->close();

    // 3. Actualizar totales
    $iva   = round($subtotal * 0.19, 2);
    $total = round($subtotal + $iva, 2);
    $subtotal = round($subtotal, 2);

    $upd = $conexion->prepare("UPDATE facturas SET subtotal = ?, iva = ?, total = ? WHERE id = ?");
    if (!$upd) throw new RuntimeException("Error preparando update: " . $conexion->error);
    $upd->bind_param("dddi", $subtotal, $iva, $total, $factura_id);
    $upd->execute();
    $upd->close();

    $conexion->commit();

    mostrarResultado('exito', $numero_factura, [], $subtotal, $iva, $total, $factura_id);

} catch (Throwable $e) {
    $conexion->rollback();
    // No exponer detalles internos al usuario; loguear en servidor
    error_log("[FACTURA ERROR] " . $e->getMessage());
    mostrarResultado('error', '', ["Ocurrió un error al guardar la factura. Por favor intente nuevamente."]);
}

// ── Función de vista ───────────────────────────────────────────────────────────
function mostrarResultado(
    string $tipo,
    string $numero      = '',
    array  $errores     = [],
    float  $subtotal    = 0,
    float  $iva         = 0,
    float  $total       = 0,
    int    $factura_id  = 0
): void {
    $esExito = $tipo === 'exito';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esExito ? 'Factura guardada' : 'Error en factura' ?> — FacturaPRO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg:      #0d0f14;
            --surface: #161a22;
            --border:  #242832;
            --accent:  #f0c040;
            --success: #22c55e;
            --danger:  #ef4444;
            --text:    #e8eaf0;
            --muted:   #6b7280;
            --radius:  14px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Syne', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* decorative bg rings */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: radial-gradient(ellipse 60% 50% at 50% -10%,
                <?= $esExito ? 'rgba(34,197,94,.08)' : 'rgba(239,68,68,.08)' ?> 0%, transparent 70%);
            pointer-events: none;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            animation: slideUp .45s cubic-bezier(.22,1,.36,1) both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* top accent stripe */
        .card-stripe {
            height: 4px;
            background: <?= $esExito ? 'var(--success)' : 'var(--danger)' ?>;
        }

        .card-body { padding: 36px 32px 28px; }

        .icon-wrap {
            width: 56px; height: 56px;
            border-radius: 50%;
            background: <?= $esExito ? 'rgba(34,197,94,.12)' : 'rgba(239,68,68,.12)' ?>;
            border: 1px solid <?= $esExito ? 'rgba(34,197,94,.3)' : 'rgba(239,68,68,.3)' ?>;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem;
            color: <?= $esExito ? 'var(--success)' : 'var(--danger)' ?>;
            margin-bottom: 20px;
            animation: popIn .4s .2s cubic-bezier(.34,1.56,.64,1) both;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(.5); }
            to   { opacity: 1; transform: scale(1); }
        }

        h1 {
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -.5px;
            margin-bottom: 6px;
        }
        .subtitle {
            font-size: 0.83rem;
            color: var(--muted);
            margin-bottom: 28px;
        }

        /* ── Resumen de totales ── */
        .resumen {
            background: #1e2330;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 24px;
        }
        .resumen-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 0.85rem;
        }
        .resumen-row + .resumen-row { border-top: 1px solid var(--border); }
        .resumen-row .label { color: var(--muted); }
        .resumen-row .value {
            font-family: 'DM Mono', monospace;
            font-size: 0.83rem;
        }
        .resumen-row.total-row {
            padding-top: 12px;
            margin-top: 6px;
        }
        .resumen-row.total-row .label {
            color: var(--text);
            font-weight: 700;
        }
        .resumen-row.total-row .value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--success);
        }

        /* numero de factura */
        .num-factura {
            display: inline-block;
            background: rgba(240,192,64,.1);
            border: 1px solid rgba(240,192,64,.25);
            color: var(--accent);
            font-family: 'DM Mono', monospace;
            font-size: 0.82rem;
            padding: 4px 12px;
            border-radius: 6px;
            margin-bottom: 24px;
        }

        /* ── Errores ── */
        .error-list {
            list-style: none;
            margin-bottom: 24px;
        }
        .error-list li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            font-size: 0.85rem;
            color: #fca5a5;
            padding: 8px 12px;
            background: rgba(239,68,68,.08);
            border-left: 3px solid var(--danger);
            border-radius: 0 7px 7px 0;
            margin-bottom: 8px;
        }
        .error-list li i { flex-shrink: 0; margin-top: 2px; }

        /* ── Botones ── */
        .btn-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 18px;
            border-radius: 9px;
            font-family: 'Syne', sans-serif;
            font-size: 0.83rem;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: opacity .15s, transform .15s;
            white-space: nowrap;
        }
        .btn:hover { opacity: .85; transform: translateY(-1px); }
        .btn-primary {
            background: var(--accent);
            color: #000;
        }
        .btn-ghost {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .btn-ghost:hover { color: var(--text); border-color: var(--text); }

        /* ── Brand label ── */
        .brand {
            margin-top: 28px;
            font-size: 0.7rem;
            color: var(--muted);
            letter-spacing: 1px;
            text-align: center;
        }
        .brand strong { color: var(--accent); font-weight: 700; }
    </style>
</head>
<body>

<div class="card">
    <div class="card-stripe"></div>
    <div class="card-body">

        <div class="icon-wrap">
            <i class="bi <?= $esExito ? 'bi-check-lg' : 'bi-exclamation-triangle' ?>"></i>
        </div>

        <?php if ($esExito): ?>

            <h1>Factura registrada</h1>
            <p class="subtitle">La factura fue guardada exitosamente en el sistema.</p>

            <div class="num-factura"><i class="bi bi-hash"></i> <?= h($numero) ?></div>

            <div class="resumen">
                <div class="resumen-row">
                    <span class="label">Subtotal</span>
                    <span class="value">$<?= number_format($subtotal, 2, '.', ',') ?></span>
                </div>
                <div class="resumen-row">
                    <span class="label">IVA (19%)</span>
                    <span class="value">$<?= number_format($iva, 2, '.', ',') ?></span>
                </div>
                <div class="resumen-row total-row">
                    <span class="label">Total</span>
                    <span class="value">$<?= number_format($total, 2, '.', ',') ?></span>
                </div>
            </div>

            <div class="btn-row">
                <a href="ver.php?id=<?= $factura_id ?>" class="btn btn-primary">
                    <i class="bi bi-eye"></i> Ver factura
                </a>
                <a href="ver.php" class="btn btn-ghost">
                    <i class="bi bi-list-ul"></i> Todas las facturas
                </a>
            </div>

        <?php else: ?>

            <h1>No se pudo guardar</h1>
            <p class="subtitle">Revisa los siguientes errores antes de continuar.</p>

            <ul class="error-list">
                <?php foreach ($errores as $err): ?>
                    <li>
                        <i class="bi bi-x-circle-fill"></i>
                        <?= h($err) ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="btn-row">
                <a href="javascript:history.back()" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Volver y corregir
                </a>
                <a href="nueva.php" class="btn btn-ghost">
                    <i class="bi bi-plus"></i> Nueva factura
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

<p class="brand">FACTURA<strong>PRO</strong></p>

</body>
</html>
<?php
} // fin mostrarResultado