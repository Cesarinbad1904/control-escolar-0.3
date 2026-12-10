<?php

if (! defined('GRUPO_LETRA_MAXIMA_ESCUELA')) {
    // Límite por escuela (ej. 'C', 'D', 'F'). No importa el grado.
    define('GRUPO_LETRA_MAXIMA_ESCUELA', 'F');
}

if (! defined('GRUPO_SIN_ASIGNAR')) {
    define('GRUPO_SIN_ASIGNAR', 'sin asignar');
}

if (! function_exists('letras_grupo_escuela')) {
    /**
     * Devuelve las letras permitidas para la escuela desde 'A' hasta la letra máxima.
     */
    function letras_grupo_escuela(?string $maxLetra = null): array
    {
        $tope = strtoupper(trim($maxLetra ?? GRUPO_LETRA_MAXIMA_ESCUELA));

        if (! preg_match('/^[A-Z]$/', $tope)) {
            $tope = 'F';
        }

        return range('A', $tope);
    }
}

if (! function_exists('normalizar_grupo')) {
    /**
     * Normaliza el valor del grupo para alumnos_base y alumnos_inscritos.
     * Si está vacío o es 'sin asignar', devuelve 'sin asignar'.
     * Si es letra de grupo, devuelve la letra en mayúscula (ej. 'A'..'F').
     */
    function normalizar_grupo(?string $grupo): string
    {
        $valor = trim((string) $grupo);

        if ($valor === '' || mb_strtolower($valor, 'UTF-8') === GRUPO_SIN_ASIGNAR) {
            return GRUPO_SIN_ASIGNAR;
        }

        return mb_strtoupper($valor, 'UTF-8');
    }
}

if (! function_exists('grupo_es_valido')) {
    /**
     * Verifica si el grupo es 'sin asignar' (cuando se permite) o una letra válida de A..tope.
     */
    function grupo_es_valido(?string $grupo, ?string $maxLetra = null, bool $permitirSinAsignar = true): bool
    {
        $normalizado = normalizar_grupo($grupo);

        if ($normalizado === GRUPO_SIN_ASIGNAR) {
            return $permitirSinAsignar;
        }

        return in_array($normalizado, letras_grupo_escuela($maxLetra), true);
    }
}

if (! function_exists('opciones_grupo_select')) {
    /**
     * Genera las etiquetas <option> para <select> en formularios, modales o filtros.
     */
    function opciones_grupo_select(
        ?string $seleccionado = null,
        ?string $maxLetra = null,
        bool $incluirSinAsignar = true,
        string $textoSinAsignar = 'Sin asignar'
    ): string {
        $sel  = normalizar_grupo($seleccionado);
        $html = '';

        if ($incluirSinAsignar) {
            $selectedAttr = ($sel === GRUPO_SIN_ASIGNAR) ? ' selected' : '';
            $html .= '<option value="' . esc(GRUPO_SIN_ASIGNAR) . '"' . $selectedAttr . '>'
                . esc($textoSinAsignar)
                . "</option>\n";
        }

        foreach (letras_grupo_escuela($maxLetra) as $letra) {
            $selectedAttr = ($sel === $letra) ? ' selected' : '';
            $html .= '<option value="' . esc($letra) . '"' . $selectedAttr . '>'
                . esc($letra)
                . "</option>\n";
        }

        return $html;
    }
}