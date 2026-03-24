<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura de Compra - UrbanTech Style SV</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; font-size: 14px; margin: 0; padding: 10px; }
        .header { width: 100%; border-bottom: 3px solid #0ea5e9; padding-bottom: 20px; margin-bottom: 25px; }
        .logo { font-size: 28px; font-weight: bold; color: #0f172a; float: left; }
        .logo span { color: #0ea5e9; }
        .info-empresa { float: right; text-align: right; font-size: 12px; color: #64748b; }
        .clearfix { clear: both; }
        .titulo-factura { text-align: center; margin-bottom: 25px; }
        .titulo-factura h1 { margin: 0; color: #0f172a; text-transform: uppercase; letter-spacing: 2px; }
        .caja-info { width: 45%; display: inline-block; vertical-align: top; background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 30px; box-sizing: border-box;}
        .caja-info strong { color: #0ea5e9; font-size:16px; border-bottom:1px solid #cbd5e1; padding-bottom:5px; display:block; margin-bottom:10px; }
        table.productos { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table.productos th { background-color: #0f172a; color: white; padding: 12px; text-align: left; font-weight: bold; }
        table.productos td { padding: 12px; border-bottom: 1px solid #e2e8f0; }
        .totales { width: 45%; float: right; border-top: 2px solid #0f172a; padding-top: 10px; }
        .totales table { width: 100%; }
        .totales td { padding: 5px 0; font-size: 14px; }
        .totales .gran-total { font-size: 18px; font-weight: bold; color: #0ea5e9; }
        .footer { position: fixed; bottom: -20px; width: 100%; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">UrbanTech <span>Style SV</span></div>
        <div class="info-empresa">
            San Salvador, El Salvador<br>
            soporte@urbantechstylesv.com<br>
            +503 7000-0000
        </div>
        <div class="clearfix"></div>
    </div>

    <div class="titulo-factura">
        <h1>Factura Comercial</h1>
        <p style="margin:5px 0 0 0; color:#64748b;">Documento de Transacción Oficial</p>
    </div>

    <div style="width:100%;">
        <div class="caja-info" style="margin-right: 8%;">
            <strong>Facturado a:</strong>
            Nombre: <?= htmlspecialchars($pedido['usuario'] ?? 'Cliente') ?><br>
            Email: <?= htmlspecialchars($pedido['email'] ?? 'N/A') ?><br>
            Teléfono: <?= htmlspecialchars($pedido['telefono'] ?? 'N/A') ?><br>
            Dirección: <?= htmlspecialchars($pedido['direccion'] ?? $pedido['dir_usuario'] ?? 'No especificada') ?>
        </div>
        <div class="caja-info">
            <strong>Detalles de Orden:</strong>
            Orden #: 000<?= $pedido['id'] ?? 'X' ?><br>
            Fecha: <?= date('d/m/Y', strtotime($pedido['fecha'] ?? date('Y-m-d'))) ?><br>
            Estado: <b><?= strtoupper($pedido['estado'] ?? 'Procesando') ?></b><br>
            Pago: Transferencia / Tarjeta
        </div>
    </div>

    <table class="productos">
        <thead>
            <tr>
                <th>Descripción del Producto</th>
                <th>Cant.</th>
                <th>Precio Unit.</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $subtotal_general = 0;
            if(!empty($detalles)): 
                foreach($detalles as $d): 
                    $sub = $d['cantidad'] * $d['precio'];
                    $subtotal_general += $sub;
            ?>
            <tr>
                <td><?= htmlspecialchars($d['nombre']) ?></td>
                <td><?= $d['cantidad'] ?></td>
                <td>$<?= number_format($d['precio'], 2) ?></td>
                <td>$<?= number_format($sub, 2) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="4" style="text-align:center; padding:20px;">Detalles no especificados (Compra general)</td>
            </tr>
            <?php $subtotal_general = $pedido['total'] ?? 0; endif; ?>
        </tbody>
    </table>

    <div class="totales">
        <table>
            <tr>
                <td>Subtotal:</td>
                <td style="text-align:right;">$<?= number_format($subtotal_general, 2) ?></td>
            </tr>
            <tr>
                <td>IVA (13%):</td>
                <td style="text-align:right; color:#64748b;">Incluido</td>
            </tr>
            <tr>
                <td>Costo de Envío:</td>
                <td style="text-align:right; color:#10b981; font-weight:bold;">Gratis</td>
            </tr>
            <tr>
                <td class="gran-total">Total a Pagar:</td>
                <td class="gran-total" style="text-align:right;">$<?= number_format($pedido['total'] ?? $subtotal_general, 2) ?></td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Gracias por su preferencia. Si tiene alguna duda con esta factura, contáctenos.
    </div>
</body>
</html>