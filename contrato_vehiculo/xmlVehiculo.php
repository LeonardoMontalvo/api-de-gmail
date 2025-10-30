<?php

include '../../procesos/base.php';

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['rows']) ? intval($_GET['rows']) : 20;
$sidx = isset($_GET['sidx']) ? $_GET['sidx'] : 'id_vehiculo';
$sord = isset($_GET['sord']) ? $_GET['sord'] : 'asc';
$search = isset($_GET['_search']) ? $_GET['_search'] : 'false';

if (!$sidx) $sidx = 'id_vehiculo';

// Contar total registros activos
$result = pg_query("SELECT COUNT(*) AS count FROM contrato_vehiculo WHERE estado='Activo'");
$row = pg_fetch_assoc($result);
$count = $row['count'];

$total_pages = ($count > 0 && $limit > 0) ? ceil($count / $limit) : 0;
if ($page > $total_pages) $page = $total_pages;
$start = $limit * $page - $limit;
if ($start < 0) $start = 0;

if ($search == 'false') {
    $SQL = "SELECT contrato_vehiculo.id_vehiculo, contrato_vehiculo.placa,
            contrato_tipo_vehiculo.nombre AS tipo,
            contrato_marca_vehiculo.nombre AS marca,
            contrato_vehiculo.anio, contrato_vehiculo.modelo, contrato_vehiculo.capacidad_pasajeros
            FROM contrato_vehiculo
            INNER JOIN contrato_tipo_vehiculo ON contrato_vehiculo.id_tipo_vehiculo = contrato_tipo_vehiculo.id_tipo_vehiculo
            INNER JOIN contrato_marca_vehiculo ON contrato_vehiculo.id_marca = contrato_marca_vehiculo.id_marca
            WHERE contrato_vehiculo.estado = 'Activo'
            ORDER BY $sidx $sord
            OFFSET $start LIMIT $limit";
} else {
    $campo = $_GET['searchField'];
    $searchString = pg_escape_string($_GET['searchString']);
    if ($_GET['searchOper'] == 'eq') {
        $SQL = "SELECT contrato_vehiculo.id_vehiculo, contrato_vehiculo.placa,
                contrato_tipo_vehiculo.nombre AS tipo,
                contrato_marca_vehiculo.nombre AS marca,
                contrato_vehiculo.anio, contrato_vehiculo.modelo, contrato_vehiculo.capacidad_pasajeros
                FROM contrato_vehiculo
                INNER JOIN contrato_tipo_vehiculo ON contrato_vehiculo.id_tipo_vehiculo = contrato_tipo_vehiculo.id_tipo_vehiculo
                INNER JOIN contrato_marca_vehiculo ON contrato_vehiculo.id_marca = contrato_marca_vehiculo.id_marca
                WHERE contrato_vehiculo.estado = 'Activo' AND UPPER($campo) = UPPER('$searchString')
                ORDER BY $sidx $sord
                OFFSET $start LIMIT $limit";
    } elseif ($_GET['searchOper'] == 'cn') {
        $SQL = "SELECT contrato_vehiculo.id_vehiculo, contrato_vehiculo.placa,
                contrato_tipo_vehiculo.nombre AS tipo,
                contrato_marca_vehiculo.nombre AS marca,
                contrato_vehiculo.anio, contrato_vehiculo.modelo, contrato_vehiculo.capacidad_pasajeros
                FROM contrato_vehiculo
                INNER JOIN contrato_tipo_vehiculo ON contrato_vehiculo.id_tipo_vehiculo = contrato_tipo_vehiculo.id_tipo_vehiculo
                INNER JOIN contrato_marca_vehiculo ON contrato_vehiculo.id_marca = contrato_marca_vehiculo.id_marca
                WHERE contrato_vehiculo.estado = 'Activo' AND UPPER($campo) LIKE UPPER('%$searchString%')
                ORDER BY $sidx $sord
                OFFSET $start LIMIT $limit";
    } else {
        // Operador no soportado, devolver sin filtro
        $SQL = "SELECT contrato_vehiculo.id_vehiculo, contrato_vehiculo.placa,
                contrato_tipo_vehiculo.nombre AS tipo,
                contrato_marca_vehiculo.nombre AS marca,
                contrato_vehiculo.anio, contrato_vehiculo.modelo, contrato_vehiculo.capacidad_pasajeros
                FROM contrato_vehiculo
                INNER JOIN contrato_tipo_vehiculo ON contrato_vehiculo.id_tipo_vehiculo = contrato_tipo_vehiculo.id_tipo_vehiculo
                INNER JOIN contrato_marca_vehiculo ON contrato_vehiculo.id_marca = contrato_marca_vehiculo.id_marca
                WHERE contrato_vehiculo.estado = 'Activo'
                ORDER BY $sidx $sord
                OFFSET $start LIMIT $limit";
    }
}

$result = pg_query($SQL);

$rows = [];
if ($result && pg_num_rows($result) > 0) {
    while ($row = pg_fetch_assoc($result)) {
        $rows[] = $row;
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($rows);
?>