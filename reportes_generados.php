<?php
include '../procesos/base.php';
conectarse();
session_start();

$sql = "SELECT id, nombre_reporte, fecha_inicio, fecha_fin, placa, correo_destinatario, archivo, estado, creado_en
        FROM reportes_generados
        ORDER BY creado_en DESC
        LIMIT 200";
$res = pg_query($sql);

function estado_a_es($estado_raw) {
    $e = trim(strtolower((string)$estado_raw));
    $map = [
        'pending' => 'Pendiente',
        'pendiente' => 'Pendiente',
        'sent' => 'Enviado',
        'enviado' => 'Enviado',
        'failed' => 'Fallido',
        'fail' => 'Fallido',
        'fallido' => 'Fallido',
        'error' => 'Fallido'
    ];
    return $map[$e] ?? ucfirst($estado_raw);
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reportes Generados</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            padding: 20px;
            background: #f9f9f9;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        table.dataTable tbody td {
            padding: 8px 10px;
        }
        .estado-pendiente { color: #b8860b; font-weight: bold; } 
        .estado-enviado { color: #1e7e34; font-weight: bold; } 
        .estado-fallido { color: #c82333; font-weight: bold; } 
        .dataTables_wrapper {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h2>Reportes generados</h2>
    <table id="reportesTable" class="table table-striped table-bordered" style="width:100%">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre reporte</th>
                <th>Desde</th>
                <th>Hasta</th>
                <th>Placa</th>
                <th>Destinatario</th>
                <th>Archivo</th>
                <th>Estado</th>
                <th>Creado</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = pg_fetch_assoc($res)) {
                $estado_es = estado_a_es($row['estado']);
                $cls = '';
                if ($estado_es === 'Pendiente') $cls = 'estado-pendiente';
                if ($estado_es === 'Enviado') $cls = 'estado-enviado';
                if ($estado_es === 'Fallido') $cls = 'estado-fallido';
            ?>
            <tr>
                <td><?php echo htmlspecialchars($row['id']); ?></td>
                <td><?php echo htmlspecialchars($row['nombre_reporte']); ?></td>
                <td><?php echo htmlspecialchars($row['fecha_inicio']); ?></td>
                <td><?php echo htmlspecialchars($row['fecha_fin']); ?></td>
                <td><?php echo htmlspecialchars($row['placa']); ?></td>
                <td><?php echo htmlspecialchars($row['correo_destinatario']); ?></td>
                <td>
                    <?php if (!empty($row['archivo'])): ?>
                        <a href="<?php echo htmlspecialchars($row['archivo']); ?>" target="_blank">Abrir PDF</a>
                    <?php endif; ?>
                </td>
                <td class="<?php echo $cls; ?>"><?php echo htmlspecialchars($estado_es); ?></td>
                <td><?php echo htmlspecialchars($row['creado_en']); ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#reportesTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json"
                },
                "order": [[0, "desc"]],
                "pageLength": 25,
                "responsive": true,
                "columnDefs": [
                    { "width": "5%", "targets": 0 }, 
                    { "width": "15%", "targets": 1 }, 
                    { "width": "10%", "targets": [2,3] }, 
                    { "width": "10%", "targets": 4 }, 
                    { "width": "15%", "targets": 5 }, 
                    { "width": "15%", "targets": 6 }, 
                    { "width": "10%", "targets": 7 }, 
                    { "width": "10%", "targets": 8 }  
                ]
            });
        });
    </script>
</body>
</html>