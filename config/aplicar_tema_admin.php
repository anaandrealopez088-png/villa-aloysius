<?php

if (isset($_SESSION['admin_id']) && isset($pdo)) {
    if (!isset($_SESSION['tema_admin'])) {
        try {
            $stmtTema = $pdo->prepare("SELECT tema FROM administradores WHERE id = :id");
            $stmtTema->execute(['id' => $_SESSION['admin_id']]);
            $tema = $stmtTema->fetchColumn();
            $_SESSION['tema_admin'] = $tema ?: 'pastel';
        } catch (PDOException $e) {
            $_SESSION['tema_admin'] = 'pastel';
        }
    }
    $clase_tema = 'tema-' . $_SESSION['tema_admin'];
} else {
    $clase_tema = 'tema-pastel';
}
?>