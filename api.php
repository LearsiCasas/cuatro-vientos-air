<?php
header('Content-Type: application/json; charset=utf-8');

$pdo = new PDO("mysql:host=127.0.0.1;dbname=cuatro_vientos_db;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$accion = $_GET['accion'] ?? '';
$datos = json_decode(file_get_contents('php://input'), true);

function obtenerImagenDestino($destino) {
    $dest = mb_strtolower($destino, 'UTF-8');
    if (strpos($dest, 'cancun') !== false || strpos($dest, 'cancún') !== false) return 'img/cancun.jpg';
    if (strpos($dest, 'guadalajara') !== false) return 'img/guadalajara.jpg';
    if (strpos($dest, 'monterrey') !== false) return 'img/monterrey.jpg';
    if (strpos($dest, 'cdmx') !== false || strpos($dest, 'méxico') !== false) return 'img/cdmx.jpg';
    if (strpos($dest, 'mérida') !== false || strpos($dest, 'merida') !== false) return 'img/merida.jpg';
    return 'img/mexico.jpg';
}

// 1. Listar vuelos ordenados por fecha y hora más próxima
if ($accion === 'vuelos') {
    $vuelos = $pdo->query("SELECT * FROM vuelos ORDER BY fecha_salida ASC, STR_TO_DATE(REPLACE(hora_salida, ' hrs', ''), '%H:%i') ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($vuelos as &$v) {
        $stmt = $pdo->prepare("SELECT asiento FROM reservaciones WHERE id_vuelo = ?");
        $stmt->execute([$v['id_vuelo']]);
        $v['ocupados'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    echo json_encode($vuelos);
    exit;
}

// 2. Comprar múltiples boletos en una sola operación
if ($accion === 'comprar_multiple') {
    try {
        $pdo->beginTransaction();
        $claves = [];
        $stmt = $pdo->prepare("INSERT INTO reservaciones (clave_pnr, id_vuelo, nombre_pasajero, correo_pasajero, telefono_pasajero, asiento) VALUES (?, ?, ?, ?, ?, ?)");

        foreach ($datos['pasajeros'] as $p) {
            $pnr = 'CV-' . rand(1000, 9999);
            $stmt->execute([
                $pnr,
                $datos['id_vuelo'],
                mb_substr(trim($p['nombre']), 0, 30, 'UTF-8'),
                strtolower(trim($p['correo'])),
                preg_replace('/\D/', '', $p['telefono']),
                $p['asiento']
            ]);
            $claves[] = $pnr . ' (' . $p['asiento'] . ')';
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'claves' => implode(', ', $claves)]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'error' => 'Uno de los asientos seleccionados ya fue ocupado. Intenta de nuevo.']);
    }
    exit;
}

// 3. Buscar reservaciones por Correo Electrónico
if ($accion === 'buscar_correo') {
    $correo = strtolower(trim($datos['correo'] ?? ''));
    $stmt = $pdo->prepare("
        SELECT r.*, v.origen, v.destino, v.fecha_salida, v.hora_salida 
        FROM reservaciones r 
        JOIN vuelos v ON r.id_vuelo = v.id_vuelo 
        WHERE r.correo_pasajero = ?
        ORDER BY r.id_reservacion DESC
    ");
    $stmt->execute([$correo]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// 4. Confirmar Check-in
if ($accion === 'checkin') {
    $stmt = $pdo->prepare("UPDATE reservaciones SET checkin_realizado = 1 WHERE clave_pnr = ?");
    $stmt->execute([$datos['pnr']]);
    echo json_encode(['ok' => true]);
    exit;
}

// 5. Panel Operativo: Listar pasajeros
if ($accion === 'admin_lista') {
    $sql = "SELECT r.*, v.origen, v.destino, v.fecha_salida 
            FROM reservaciones r 
            JOIN vuelos v ON r.id_vuelo = v.id_vuelo 
            ORDER BY r.id_reservacion DESC";
    echo json_encode($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// 6. Agregar Vuelo (Desde Panel Operativo o Buscador)
if ($accion === 'agregar_vuelo') {
    $hoy = date('Y-m-d');
    if ($datos['fecha'] < $hoy) {
        echo json_encode(['ok' => false, 'error' => 'No puedes crear vuelos en fechas que ya pasaron.']);
        exit;
    }

    $img = obtenerImagenDestino($datos['destino']);
    $stmt = $pdo->prepare("INSERT INTO vuelos (origen, destino, fecha_salida, hora_salida, tarifa, imagen_url) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$datos['origen'], $datos['destino'], $datos['fecha'], $datos['hora'] . ' hrs', $datos['tarifa'], $img]);
    echo json_encode(['ok' => true, 'id_vuelo' => $pdo->lastInsertId()]);
    exit;
}

// 7. Eliminar Vuelo
if ($accion === 'eliminar_vuelo') {
    $stmt = $pdo->prepare("DELETE FROM vuelos WHERE id_vuelo = ?");
    $stmt->execute([$datos['id_vuelo']]);
    echo json_encode(['ok' => true]);
    exit;
}

// 8. Marcar Abordaje
if ($accion === 'abordar') {
    $stmt = $pdo->prepare("UPDATE reservaciones SET abordado = 1 WHERE clave_pnr = ? AND checkin_realizado = 1");
    $stmt->execute([$datos['pnr']]);
    echo json_encode(['ok' => $stmt->rowCount() > 0, 'error' => 'El pasajero debe realizar Check-in antes de abordar.']);
    exit;
}
// 9. Cancelar o eliminar reservación (Borra el registro y libera el asiento automáticamente)
if ($accion === 'cancelar_reserva') {
    $stmt = $pdo->prepare("DELETE FROM reservaciones WHERE clave_pnr = ?");
    $stmt->execute([$datos['pnr']]);
    echo json_encode(['ok' => $stmt->rowCount() > 0]);
    exit;
}
// 10. Registrar nuevo usuario
if ($accion === 'registrar_usuario') {
    try {
        $nombre = trim($datos['nombre'] ?? '');
        $correo = strtolower(trim($datos['correo'] ?? ''));
        $pass = password_hash($datos['password'] ?? '', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, password) VALUES (?, ?, ?)");
        $stmt->execute([$nombre, $correo, $pass]);
        echo json_encode(['ok' => true, 'nombre' => $nombre, 'correo' => $correo]);
    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'error' => 'Ese correo ya está registrado. Intenta iniciar sesión.']);
    }
    exit;
}

// 11. Iniciar sesión de usuario
if ($accion === 'login_usuario') {
    $correo = strtolower(trim($datos['correo'] ?? ''));
    $pass = $datos['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario && password_verify($pass, $usuario['password'])) {
        echo json_encode(['ok' => true, 'nombre' => $usuario['nombre'], 'correo' => $usuario['correo']]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Correo o contraseña incorrectos.']);
    }
    exit;
}
?>
