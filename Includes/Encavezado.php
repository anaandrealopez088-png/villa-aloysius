
<?php
if (!isset($tituloPagina)) {
    $tituloPagina = "Villa Aloysius";
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="stylesheet" href="../Estilos/Estilos.css">
</head>
<body>
