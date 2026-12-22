<?php
declare(strict_types=1);
/* Identifiant de mesure Google Analytics (public), demandé par le site après accord du visiteur. */
require __DIR__ . '/../app/bootstrap.php';
$id = (string)cfg('ga_measurement_id', '');
json_out(['id' => preg_match('/^G-[A-Z0-9]{6,14}$/', $id) ? $id : null]);
