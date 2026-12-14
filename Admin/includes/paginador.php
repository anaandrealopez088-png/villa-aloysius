<?php
/**
 * Paginador reutilizable para todas las tablas del admin
 * Uso: echo renderPaginador($pagina_actual, $total_paginas, 'gestionar_reservaciones.php', ['tab' => $pestaña, 'buscar' => $filtro_busqueda]);
 */
function renderPaginador($pagina_actual, $total_paginas, $url_base, $params = []) {
    if ($total_paginas <= 1) return '';
    
    // Construir URL base con parámetros
    $query_params = $params;
    
    $html = '<div class="paginador-container">';
    $html .= '<div class="paginador-info">Página <strong>' . $pagina_actual . '</strong> de <strong>' . $total_paginas . '</strong></div>';
    $html .= '<div class="paginador-botones">';
    
    // Botón Anterior
    if ($pagina_actual > 1) {
        $query_params['pagina'] = $pagina_actual - 1;
        $html .= '<a href="' . $url_base . '?' . http_build_query($query_params) . '" class="pag-btn pag-prev">← Anterior</a>';
    } else {
        $html .= '<span class="pag-btn pag-disabled">← Anterior</span>';
    }
    
    // Números de página (mostrar máximo 5 alrededor de la actual)
    $inicio = max(1, $pagina_actual - 2);
    $fin = min($total_paginas, $pagina_actual + 2);
    
    if ($inicio > 1) {
        $query_params['pagina'] = 1;
        $html .= '<a href="' . $url_base . '?' . http_build_query($query_params) . '" class="pag-btn">1</a>';
        if ($inicio > 2) $html .= '<span class="pag-puntos">...</span>';
    }
    
    for ($i = $inicio; $i <= $fin; $i++) {
        $query_params['pagina'] = $i;
        if ($i == $pagina_actual) {
            $html .= '<span class="pag-btn pag-activa">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $url_base . '?' . http_build_query($query_params) . '" class="pag-btn">' . $i . '</a>';
        }
    }
    
    if ($fin < $total_paginas) {
        if ($fin < $total_paginas - 1) $html .= '<span class="pag-puntos">...</span>';
        $query_params['pagina'] = $total_paginas;
        $html .= '<a href="' . $url_base . '?' . http_build_query($query_params) . '" class="pag-btn">' . $total_paginas . '</a>';
    }
    
    // Botón Siguiente
    if ($pagina_actual < $total_paginas) {
        $query_params['pagina'] = $pagina_actual + 1;
        $html .= '<a href="' . $url_base . '?' . http_build_query($query_params) . '" class="pag-btn pag-next">Siguiente →</a>';
    } else {
        $html .= '<span class="pag-btn pag-disabled">Siguiente →</span>';
    }
    
    $html .= '</div></div>';
    return $html;
}
?>