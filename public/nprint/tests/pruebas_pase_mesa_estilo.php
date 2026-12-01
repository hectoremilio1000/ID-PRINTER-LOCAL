<?php
/**
 * Pase de mesa (Pieza 50) y QR de reseña (Pieza 45) dentro de la suite de estilos (se incluye desde pruebas_estilo.php;
 * usa $ctrl, $casos, $ok, $cubiertos, correr(), contiene(), V2()). Detalle en tests/pruebas_pase_mesa_qr_resena.php.
 */
$url = 'https://api.example.com/q/Tok123';
foreach (['cuenta' => 'cuenta', 'nota_venta' => 'nota_con_pago'] as $doc => $caso) {
    $c = $casos[$caso];
    foreach ($c['jobs'] as &$j) $j['data']['qrResenaUrl'] = $url;
    unset($j);
    $ok(!str_contains(correr($ctrl, $c, null), $url), "$doc: QR de reseña apagado por defecto");
    $ok(str_contains(correr($ctrl, $c, V2([], ['qr_resena' => true])), $url), "$doc: qr_resena=true imprime el QR de reseña");
    $cubiertos[$doc]['qr_resena'] = true;
}

$pase = ['ep' => 'printPaseMesa', 'doc' => 'pase_mesa', 'jobs' => [['printerName' => 'BARRA', 'data' => [
    'restaurante' => 'RESTAURANTE LAB', 'mesa' => 'M10', 'mesero' => 'Ana', 'personas' => 4, 'hora' => '20:05',
    'origen' => 'reserva', 'nombre' => 'Laura Ruiz', 'horaReserva' => '20:00', 'motivo' => 'Aniversario',
    'nota' => 'traer pastel', 'anfitrion' => 'Karen',
]]]];
$marcas = [
    'restaurante' => 'RESTAURANTE LAB', 'mesero' => 'Mesero: Ana', 'personas' => 'Personas: 4', 'hora' => 'Hora: 20:05',
    'origen' => 'Origen: Reserva', 'nombre' => 'Cliente: Laura Ruiz', 'hora_reserva' => 'Reserva: 20:00',
    'motivo' => 'Motivo: Aniversario', 'nota' => 'Nota: traer pastel', 'anfitrion' => 'Karen',
];
$base = correr($ctrl, $pase, null);
foreach ($marcas as $key => $m) {
    $ok(contiene($base, $m), "pase_mesa: sale «{$m}»");
    $ok(!contiene(correr($ctrl, $pase, V2([], [$key => false])), $m), "pase_mesa: $key=false lo oculta");
    $cubiertos['pase_mesa'][$key] = true;
}
$todo = array_fill_keys(array_keys(\App\Support\CatalogoTicket::CAMPOS['pase_mesa']), false);
$out = correr($ctrl, $pase, V2([], $todo));
$ok(contiene($out, 'PASE DE MESA') && contiene($out, 'MESA M10'), 'pase_mesa: título y mesa son obligatorios');
$cubiertos['pase_mesa']['titulo'] = $cubiertos['pase_mesa']['mesa'] = true;
$ley = correr($ctrl, $pase, ['v' => 2, 'partes' => [], 'campos' => ['leyenda_pie' => true], 'textos' => ['leyenda_pie' => 'Gracias por su visita']]);
$ok(contiene($ley, 'Gracias por su visita'), 'pase_mesa: leyenda propia al pie');
$cubiertos['pase_mesa']['leyenda_pie'] = true;
