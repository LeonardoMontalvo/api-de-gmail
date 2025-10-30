<?php
session_start();
include '../../procesos/base.php';
require_once '../../procesos/auditoria.php';
conectarse();

$operaicon = $_POST['oper'] ?? '';

if (!empty($operaicon)) {
    switch ($operaicon) {
        case 'add':
            agregarVehiculo();
            break;
        case 'edit':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            modificarVehiculo($id);
            break;
        case 'del':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            cambiarEstadoVehiculo('Inactivo', $id);
            break;
        case 'buscarxid':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            buscarPorId($id);
            break;
        case 'buscartodopaginado':
            echo json_encode(buscarTodoPaginado());
            break;
        default:
            echo json_encode(['success' => false, 'error' => 'Operación no reconocida.']);
            exit();
    }
}

function buscarPorId($id) {
    $id = intval($id);
    if ($id <= 0) {
        echo json_encode([]);
        exit();
    }

    $sql = "SELECT id_vehiculo, placa, capacidad_pasajeros, id_tipo_vehiculo, id_marca, anio, modelo
            FROM contrato_vehiculo
            WHERE id_vehiculo = $1
            LIMIT 1";
    $res = pg_query_params($sql, array($id));
    if ($res && pg_num_rows($res) > 0) {
        $row = pg_fetch_assoc($res);
        echo json_encode([$row]);
    } else {
        echo json_encode([]);
    }
    exit();
}

function agregarVehiculo() {
    $conexion = conectarse();

    // Entrada y saneamiento básico
    $placa = mb_strtoupper(trim($_POST['placa'] ?? ''));
    $placa_esc = str_replace("'", "''", $placa);

    // Validaciones server-side
    if ($placa === '') {
        echo json_encode(['success' => false, 'error' => 'Placa vacía.']);
        exit();
    }

    if (!preg_match('/^[A-Z]{3}-\d{4}$/', $placa)) {
        echo json_encode(['success' => false, 'error' => 'Placa inválida. Formato requerido AAA-9999.']);
        exit();
    }

    $cap_raw = $_POST['capacidad_pasajeros'] ?? '';
    if ($cap_raw === '') $cap_raw = '0';
    if (!is_numeric($cap_raw)) {
        echo json_encode(['success' => false, 'error' => 'Capacidad inválida. Debe ser un número entero.']);
        exit();
    }
    $cap = intval($cap_raw);
    if ($cap < 0) {
        echo json_encode(['success' => false, 'error' => 'Capacidad no puede ser negativa.']);
        exit();
    }

    $id_tipo = intval($_POST['id_tipo_vehiculo'] ?? 0);
    $id_marca = intval($_POST['id_marca'] ?? 0);
    $anio = intval(trim($_POST['anio'] ?? 0));
    $modelo = trim($_POST['modelo'] ?? '');
    $modelo_esc = str_replace("'", "''", $modelo);

    // Si ya existe activo con esa placa -> error, si existe inactivo -> reactivar
    if (existeVehiculoPorPlaca($placa, 'Activo')) {
        echo json_encode(['success' => false, 'error' => "La placa $placa ya está registrada."]);
        exit();
    }

    if (existeVehiculoPorPlaca($placa, 'Inactivo')) {
        // Reactivar y actualizar datos
        $react = reactivarVehiculoPorPlaca($conexion, $placa, $cap, $id_tipo, $id_marca, $anio, $modelo_esc);
        if ($react['success']) {
            echo json_encode(['success' => true, 'id' => $react['id']]);
            exit();
        } else {
            echo json_encode(['success' => false, 'error' => $react['error']]);
            exit();
        }
    }

    // Iniciar transacción
    if (!@pg_query($conexion, 'BEGIN')) {
        $err = pg_last_error($conexion);
        echo json_encode(['success' => false, 'error' => "No se pudo iniciar transacción: $err"]);
        exit();
    }

    // Calcular id_vehiculo: preferir secuencia si existe, sino MAX+1
    $cont = null;

    $seqCheck = @pg_query($conexion, "SELECT to_regclass('contrato_vehiculo_id_vehiculo_seq') AS seq");
    if ($seqCheck && pg_num_rows($seqCheck) > 0 && pg_fetch_result($seqCheck, 0, 'seq') !== null) {
        $seqQ = @pg_query($conexion, "SELECT nextval('contrato_vehiculo_id_vehiculo_seq') AS nextid");
        if ($seqQ && pg_num_rows($seqQ) > 0) {
            $cont = intval(pg_fetch_result($seqQ, 0, 'nextid'));
        }
    }

    if (!$cont) {
        $maxQ = @pg_query($conexion, "SELECT COALESCE(MAX(id_vehiculo), 0) + 1 AS nextid FROM contrato_vehiculo");
        if ($maxQ && pg_num_rows($maxQ) > 0) {
            $cont = intval(pg_fetch_result($maxQ, 0, 'nextid'));
        } else {
            $err = pg_last_error($conexion);
            @pg_query($conexion, 'ROLLBACK');
            echo json_encode(['success' => false, 'error' => 'No se pudo calcular id_vehiculo: ' . $err]);
            exit();
        }
    }

    // Insert con id calculado (parámetros)
    $sqlInsert = "INSERT INTO contrato_vehiculo
        (id_vehiculo, placa, estado, capacidad_pasajeros, id_tipo_vehiculo, id_marca, anio, modelo)
        VALUES ($1, $2, 'Activo', $3, $4, $5, $6, $7);";
    $params = array($cont, $placa, $cap, $id_tipo, $id_marca, $anio, $modelo);

    $resInsert = @pg_query_params($conexion, $sqlInsert, $params);
    if (!($resInsert)) {
        $err = pg_last_error($conexion);
        @pg_query($conexion, 'ROLLBACK');
        echo json_encode(['success' => false, 'error' => 'No se pudo guardar el vehículo: ' . $err]);
        exit();
    }

    insert_registro('CREACION VEHICULO: ID=' . $cont . ' ' . $modelo_esc . ' CON PLACA: ' . $placa_esc);

    if (!@pg_query($conexion, 'COMMIT')) {
        $err = pg_last_error($conexion);
        @pg_query($conexion, 'ROLLBACK');
        echo json_encode(['success' => false, 'error' => 'No se pudo confirmar transacción: ' . $err]);
        exit();
    }

    echo json_encode(['success' => true, 'id' => $cont]);
    exit();
}

/**
 * Modificar vehículo por id (uso de parámetros para evitar inyección)
 */
function modificarVehiculo($id) {
    $id = intval($id);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'ID inválido.']);
        exit();
    }

    $placa_raw = mb_strtoupper(trim($_POST['placa'] ?? ''));
    if ($placa_raw === '') {
        echo json_encode(['success' => false, 'error' => 'Placa vacía.']);
        exit();
    }
    if (!preg_match('/^[A-Z]{3}-\d{4}$/', $placa_raw)) {
        echo json_encode(['success' => false, 'error' => 'Placa inválida. Formato requerido AAA-9999.']);
        exit();
    }
    $placa = str_replace("'", "''", $placa_raw);

    $cap_raw = $_POST['capacidad_pasajeros'] ?? '';
    if ($cap_raw === '') $cap_raw = '0';
    if (!is_numeric($cap_raw)) {
        echo json_encode(['success' => false, 'error' => 'Capacidad inválida.']);
        exit();
    }
    $cap = intval($cap_raw);
    if ($cap < 0) {
        echo json_encode(['success' => false, 'error' => 'Capacidad no puede ser negativa.']);
        exit();
    }

    $id_tipo = intval($_POST['id_tipo_vehiculo'] ?? 0);
    $id_marca = intval($_POST['id_marca'] ?? 0);
    $anio = intval(trim($_POST['anio'] ?? 0));
    $modelo = str_replace("'", "''", trim($_POST['modelo'] ?? ''));

    $sql = "UPDATE contrato_vehiculo
            SET placa = $1,
                capacidad_pasajeros = $2,
                id_tipo_vehiculo = $3,
                id_marca = $4,
                anio = $5,
                modelo = $6
            WHERE id_vehiculo = $7";
    $params = array($placa, $cap, $id_tipo, $id_marca, $anio, $modelo, $id);

    $consulta = pg_query_params($sql, $params);
    insert_registro('MODIFICACION VEHICULO: ' . $modelo . ' CON PLACA: ' . $placa);

    if (!$consulta) {
        echo json_encode(['success' => false, 'error' => 'No se pudo modificar el registro.']);
        exit();
    } else {
        echo json_encode(['success' => true]);
        exit();
    }
}

/**
 * Cambiar estado (eliminación lógica) por id
 */
function cambiarEstadoVehiculo($estado, $id) {
    $id = intval($id);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'ID inválido.']);
        exit();
    }

    $sql = "UPDATE contrato_vehiculo
            SET estado = $1
            WHERE id_vehiculo = $2";
    $params = array($estado, $id);

    $consulta = pg_query_params($sql, $params);
    insert_registro(strtoupper($estado) . ' VEHICULO ID=' . $id);

    if (!$consulta) {
        echo json_encode(['success' => false, 'error' => 'No se pudo eliminar el registro.']);
        exit();
    } else {
        echo json_encode(['success' => true]);
        exit();
    }
}

/**
 * Verifica existencia por placa y estado (usa parámetros)
 */
function existeVehiculoPorPlaca($placa, $estado = 'Activo') {
    $sql = "SELECT estado FROM contrato_vehiculo 
            WHERE estado = $1
            AND placa = $2
            LIMIT 1";
    $res = pg_query_params($sql, array($estado, $placa));
    return ($res && pg_num_rows($res) > 0);
}

/**
 * Reactiva vehículo por placa (si existe inactivo). Retorna array con success y id o error.
 */
function reactivarVehiculoPorPlaca($conexion, $placa, $cap, $id_tipo, $id_marca, $anio, $modelo_esc) {
    // Encontrar id del registro inactivo
    $q = pg_query_params($conexion, "SELECT id_vehiculo FROM contrato_vehiculo WHERE placa = $1 AND estado = 'Inactivo' LIMIT 1", array($placa));
    if (!($q) || pg_num_rows($q) == 0) {
        return ['success' => false, 'error' => 'Registro inactivo no encontrado para reactivar.'];
    }
    $id = intval(pg_fetch_result($q, 0, 'id_vehiculo'));

    if (!@pg_query($conexion, 'BEGIN')) {
        return ['success' => false, 'error' => pg_last_error($conexion)];
    }

    $sql = "UPDATE contrato_vehiculo SET estado='Activo', capacidad_pasajeros=$1, id_tipo_vehiculo=$2, id_marca=$3, anio=$4, modelo=$5 WHERE id_vehiculo=$6";
    $params = array($cap, $id_tipo, $id_marca, $anio, $modelo_esc, $id);
    $res = pg_query_params($conexion, $sql, $params);
    if (!$res) {
        @pg_query($conexion, 'ROLLBACK');
        return ['success' => false, 'error' => pg_last_error($conexion)];
    }
    insert_registro('REACTIVACION VEHICULO ID=' . $id . ' ' . $modelo_esc . ' PLACA: ' . $placa);
    if (!@pg_query($conexion, 'COMMIT')) {
        @pg_query($conexion, 'ROLLBACK');
        return ['success' => false, 'error' => pg_last_error($conexion)];
    }
    return ['success' => true, 'id' => $id];
}

function buscarTodoPaginado() {
    $texto = isset($_POST['search']) ? trim($_POST['search']) : '';
    $pagina = isset($_POST['page']) ? intval($_POST['page']) : 1;
    if ($pagina < 1) $pagina = 1;
    $limit = 10;
    $offset = $limit * ($pagina - 1);

    $like = '%' . strtolower($texto) . '%';

    $consultaTotal = pg_query_params("SELECT COUNT(*) FROM contrato_vehiculo
        WHERE estado='Activo' AND LOWER(placa) LIKE $1", array($like));
    $totalRegistros = $consultaTotal ? intval(pg_fetch_result($consultaTotal, 0, 0)) : 0;

    $sql = "SELECT * FROM contrato_vehiculo
        WHERE estado='Activo' AND LOWER(placa) LIKE $1
        LIMIT $2 OFFSET $3";
    $consulta = pg_query_params($sql, array($like, $limit, $offset));

    if ($consulta && pg_num_rows($consulta) > 0) {
        return array('registros' => pg_fetch_all($consulta), 'totalRegistros' => $totalRegistros);
    }
    return array('registros' => [], 'totalRegistros' => $totalRegistros);
}