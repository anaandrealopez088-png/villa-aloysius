<?php
// config/aplicar_tema.php
// Este archivo lee el tema del usuario y lo guarda en la sesión para usarlo en el <body>

if (isset($_SESSION['usuario_id']) && isset($pdo)) {
    // Si no tenemos el tema en la sesión, lo buscamos en la BD
    if (!isset($_SESSION['tema_usuario'])) {
        try {
            $stmtTema = $pdo->prepare("SELECT tema FROM usuarios WHERE id = :id");
            $stmtTema->execute(['id' => $_SESSION['usuario_id']]);
            $tema = $stmtTema->fetchColumn();
            $_SESSION['tema_usuario'] = $tema ?: 'pastel';
        } catch (PDOException $e) {
            $_SESSION['tema_usuario'] = 'pastel';
        }
    }
    // Creamos la clase CSS (ej: "tema-oscuro", "tema-claro", "tema-pastel")
    $clase_tema = 'tema-' . $_SESSION['tema_usuario'];
} else {
    $clase_tema = 'tema-pastel'; // Por defecto si no hay sesión
}
?>