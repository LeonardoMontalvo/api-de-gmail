<?php
session_start();
include '../../procesos/base.php';
// Auditoria
require_once '../../procesos/auditoria.php';
conectarse();

// Forzar salida JSON
header('Content-Type: application/json; charset=utf-8');
while (ob_get_level()) ob_end_clean();

$nombreM = isset($_POST['nombre_m']) ? mb_strtoupper(str_replace("'", "''", trim($_POST['nombre_m']))) : '';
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
            echo json_encode(agregarMarcaVehiculo($nombreM));
            break;
        case 'del':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            echo json_encode(eliminarMarca($id));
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
    $sql = "SELECT id_marca, nombre FROM contrato_marca_vehiculo ORDER BY nombre;";
    $consulta = pg_query($sql);
    $rows = pg_fetch_all($consulta);
    return $rows ? $rows : [];
}

function buscarPorId($id) {
    if ($id <= 0) return [];
    $sql = "SELECT id_marca, nombre FROM contrato_marca_vehiculo WHERE id_marca = $id;";
    $consulta = pg_query($sql);
    $rows = pg_fetch_all($consulta);
    return $rows ? $rows : [];
}

function agregarMarcaVehiculo($nombreM) {
    if (empty($nombreM)) {
        return ['success' => false, 'error' => 'Nombre vacío'];
    }

    $idExist = existeMarca($nombreM);
    if ($idExist) {
        // Ya existe
        return ['success' => true, 'id' => intval($idExist), 'nombre' => $nombreM, 'existed' => true];
    }

    // Obtener siguiente id (si tu tabla tiene secuencia, reemplázalo por nextval)
    $consulta = pg_query("SELECT COALESCE(MAX(id_marca),0)+1 as next_id FROM contrato_marca_vehiculo;");
    $row = pg_fetch_assoc($consulta);
    $cont = intval($row['next_id']);

    $sql = "INSERT INTO contrato_marca_vehiculo (id_marca, nombre) VALUES ($cont, '$nombreM');";
    $res = pg_query($sql);
    if ($res) {
        insert_registro('CREACION MARCA VEHICULO: ' . $nombreM);
        return ['success' => true, 'id' => $cont, 'nombre' => $nombreM, 'existed' => false];
    } else {
        return ['success' => false, 'error' => 'Error al insertar marca'];
    }
}

function eliminarMarca($id) {
    if ($id <= 0) return ['success' => false, 'error' => 'ID inválido'];
    // Si tienes restricciones de FK, comprueba dependencias antes de eliminar
    $sql = "DELETE FROM contrato_marca_vehiculo WHERE id_marca = $id;";
    $res = pg_query($sql);
    if ($res && pg_affected_rows($res) >= 0) {
        insert_registro('ELIMINACION MARCA VEHICULO ID: ' . $id);
        return ['success' => true, 'id' => $id];
    } else {
        return ['success' => false, 'error' => 'No se pudo eliminar la marca o no existe'];
    }
}

function existeMarca($nombre) {
    $sql = "SELECT id_marca FROM contrato_marca_vehiculo WHERE nombre = '$nombre' LIMIT 1;";
    $consulta = pg_query($sql);
    if ($consulta && pg_num_rows($consulta) > 0) {
        return pg_fetch_row($consulta)[0];
    }
    return false;
}