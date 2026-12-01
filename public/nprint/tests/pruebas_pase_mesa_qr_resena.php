<?php
/**
 * PASE DE MESA (Pieza 50) y QR DE RESEÑA (Pieza 45), spec «Reservaciones nivel OpenTable», 2026-12-01.
 *   php tests/pruebas_pase_mesa_qr_resena.php [--ver]
 */
error_reporting(E_ALL & ~E_DEPRECATED);
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/support/arnes.php';
date_default_timezone_set('America/Mexico_City');

$ctrl = cargarControlador(__DIR__ . '/../controllers/PrinterController.php');
$fallas = 0;
$ok = function (bool $c, string $msg) use (&$fallas) {
    echo ($c ? 'PASS ' : 'FAIL ') . $msg . "\n";
    if (!$c) $fallas++;
};
$texto = fn(string $b) => preg_replace('/[\x00-\x09\x0B-\x1F][\x00-\xFF]?[\x00-\x03]?/', '', $b);
$ver = in_array('--ver', $argv, true);

// ── Pase de mesa ─────────────────────────────────────────────
$pase = ['printerName' => 'BARRA', 'data' => [
    'restaurante' => 'La Llorona', 'mesa' => '10', 'mesasUnidas' => ['11'], 'mesero' => 'Mesero 3',
    'personas' => 4, 'hora' => '20:05', 'origen' => 'reserva', 'nombre' => 'Laura Ruiz', 'horaReserva' => '20:00',
    'motivo' => 'Cumpleaños', 'nota' => 'traer pastel al final', 'anfitrion' => 'Karen',
]];
$b = imprimirEndpoint($ctrl, 'printPaseMesa', [$pase]);
$t = $texto($b);
if ($ver) echo $t, "\n";
$ok(str_contains($t, 'PASE DE MESA'), 'título');
$ok(str_contains($b, 'MESA 10 + 11'), 'mesa con la unida');
$ok(str_contains($t, 'Mesero: Mesero 3'), 'mesero');
$ok(str_contains($t, 'Origen: Reserva'), 'origen legible');
$ok(str_contains($t, 'Reserva: 20:00'), 'hora de la reserva');
$ok(str_contains($t, 'Nota: traer pastel al final'), 'nota');
$ok(substr_count($b, "\x1dV") >= 1, 'corta el papel');

$sinMesero = $pase;
unset($sinMesero['data']['mesero']);
$t2 = $texto(imprimirEndpoint($ctrl, 'printPaseMesa', [$sinMesero]));
$ok(str_contains($t2, 'Mesero: Sin mesero'), 'sin mesero se dice');

$conEstilo = $pase;
$conEstilo['data']['style'] = ['v' => 2, 'columnas' => 42, 'partes' => [], 'campos' => ['nota' => false, 'motivo' => false]];
$t3 = $texto(imprimirEndpoint($ctrl, 'printPaseMesa', [$conEstilo]));
$ok(!str_contains($t3, 'Nota:') && !str_contains($t3, 'Motivo:'), 'el estilo apaga nota y motivo');
$ok(str_contains(imprimirEndpoint($ctrl, 'printPaseMesa', [$conEstilo]), 'MESA 10'), 'la mesa siempre sale (obligatoria)');
foreach (explode("\n", $t) as $l) {
    if (strlen($l) > 48) { $ok(false, "renglón demasiado largo: «$l»"); break; }
}

// ── QR de reseña en la cuenta ───────────────────────────────
$cuenta = function (array $extra) {
    return ['printerName' => 'CAJA', 'data' => array_merge([
        'restaurante' => ['nombre' => 'La Llorona'],
        'orden' => ['mesa' => '10', 'folio' => 123],
        'items' => [['nombre' => 'Taco', 'cantidad' => 1, 'precio' => 30, 'importe' => 30]],
        'totales' => ['subtotal' => 30, 'total' => 30],
    ], $extra)];
};
$url = 'https://api.example.com/q/AbC123';
$sinEstilo = imprimirEndpoint($ctrl, 'printConsumo', [$cuenta(['qrResenaUrl' => $url])]);
$ok(!str_contains($sinEstilo, $url), 'sin estilo que lo encienda, no sale el QR');
$encendido = imprimirEndpoint($ctrl, 'printConsumo', [$cuenta([
    'qrResenaUrl' => $url,
    'style' => ['v' => 2, 'columnas' => 42, 'partes' => [], 'campos' => ['qr_resena' => true]],
])]);
$ok(str_contains($encendido, $url), 'con el campo encendido sale el QR con la URL');
$ok(str_contains($texto($encendido), 'reseña en Google') || str_contains($encendido, 'rese'), 'texto de la reseña');
$sinUrl = imprimirEndpoint($ctrl, 'printConsumo', [$cuenta([
    'style' => ['v' => 2, 'columnas' => 42, 'partes' => [], 'campos' => ['qr_resena' => true]],
])]);
$ok(!str_contains($sinUrl, 'Escanea este codigo'), 'sin URL no imprime nada');

echo $fallas ? "\n$fallas FALLAS\n" : "\nTODO OK\n";
exit($fallas ? 1 : 0);
