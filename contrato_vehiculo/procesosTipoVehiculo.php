<?php
session_start();
include '../../procesos/base.php';
// Auditoria
require_once '../../procesos/auditoria.php';
conectarse();

// Forzar salida JSON
header('Content-Type: application/json; charset=utf-8');
while (ob_get_level()) ob_end_clean();

$nombreTV = isset($_POST['nombre_tv']) ? mb_strtoupper(str_replace("'", "''", trim($_POST['nombre_tv']))) : '';
$operacion = isset($_POST['oper']) ? $_POST['oper'] : '';

try {
    switch ($operacion) {
        case 'buscartodo':
            echo json_encode(buscarTodo());
            break;
        case 'buscarxid':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            echo json_encode(buscarPorId($id));
            break;
        case 'add':
            echo json_encode(agregarTipoVehiculo($nombreTV));
            break;
        case 'del':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            echo json_encode(eliminarTipo($id));
            break;
        default:
            echo json_encode(['success' => false, 'error' => 'Operación no válida']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/* FUNCIONES */
function buscarTodo() {
    // Ajusta tabla y campos según tu esquema real
    $sql = "SELECT id_tipo_vehiculo, nombre FROM contrato_tipo_vehiculo ORDER BY nombre;";
    $consulta = pg_query($sql);
    $rows = pg_fetch_all($consulta);
    return $rows ? $rows : [];
}

function buscarPorId($id) {
    if ($id <= 0) return [];
    $sql = "SELECT id_tipo_vehiculo, nombre FROM contrato_tipo_vehiculo WHERE id_tipo_vehiculo = $id;";
    $consulta = pg_query($sql);
    $rows = pg_fetch_all($consulta);
    return $rows ? $rows : [];
}

function agregarTipoVehiculo($nombreTV) {
    if (empty($nombreTV)) {
        return ['success' => false, 'error' => 'Nombre vacío'];
    }

    $idExist = existeTipoVehiculo($nombreTV);
    if ($idExist) {
        return ['success' => true, 'id' => intval($idExist), 'nombre' => $nombreTV, 'existed' => true];
    }

    $consulta = pg_query("SELECT COALESCE(MAX(id_tipo_vehiculo),0)+1 as next_id FROM contrato_tipo_vehiculo;");
    $row = pg_fetch_assoc($consulta);
    $cont = intval($row['next_id']);

    $sql = "INSERT INTO contrato_tipo_vehiculo (id_tipo_vehiculo, nombre) VALUES ($cont, '$nombreTV');";
    $res = pg_query($sql);
    if ($res) {
        insert_registro('CREACION TIPO VEHICULO: ' . $nombreTV);
        return ['success' => true, 'id' => $cont, 'nombre' => $nombreTV, 'existed' => false];
    } else {
        return ['success' => false, 'error' => 'Error al insertar tipo'];
    }
}

function eliminarTipo($id) {
    if ($id <= 0) return ['success' => false, 'error' => 'ID inválido'];
    // Revisa dependencias si existen claves foráneas antes de eliminar
    $sql = "DELETE FROM contrato_tipo_vehiculo WHERE id_tipo_vehiculo = $id;";
    $res = pg_query($sql);
    if ($res && pg_affected_rows($res) >= 0) {
        insert_registro('ELIMINACION TIPO VEHICULO ID: ' . $id);
        return ['success' => true, 'id' => $id];
    } else {
        return ['success' => false, 'error' => 'No se pudo eliminar el tipo o no existe'];
    }
}

function existeTipoVehiculo($nombre) {
    $sql = "SELECT id_tipo_vehiculo FROM contrato_tipo_vehiculo WHERE nombre = '$nombre' LIMIT 1;";
    $consulta = pg_query($sql);
    if ($consulta && pg_num_rows($consulta) > 0) {
        return pg_fetch_row($consulta)[0];
    }
    return false;
}