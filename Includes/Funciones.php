
<?php
function escapar($texto)
{
    return htmlspecialchars(
        (string) $texto,
        ENT_QUOTES,
        "UTF-8"
    );
}
function administradorAutenticado()
{
    return isset($_SESSION["admin_id"]);
}
