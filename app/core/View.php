<?php
declare(strict_types=1);

/**
 * View.php - Motor de vistas y renderizado Handlebars isomorfico (servidor)
 *
 * DECISION DE DISENO: Se implementa el renderizado isomorfico de Handlebars
 * usando LightnCandy (composer require zordius/lightncandy).
 * La misma plantilla .hbs se usa tanto en PHP (servidor) como en el
 * navegador (handlebars.js), garantizando consistencia visual.
 *
 * Si LightnCandy no esta disponible, se usa un renderer PHP fallback
 * que interpola las variables del contexto directamente.
 */
namespace App\Core;

class View
{
    /**
     * Renderiza un layout PHP envolviendo el contenido de una vista.
     *
     * @param string $viewFile  Ruta relativa desde VIEWS_PATH (sin .php)
     * @param array  $data      Variables disponibles en la vista
     * @param string $layout    Archivo de layout (por defecto layout.php)
     */
    public static function render(string $viewFile, array $data = [], string $layout = 'layout'): void
    {
        extract($data, EXTR_SKIP);   // Exponer variables al scope de la vista

        // Capturar el contenido de la vista interna
        ob_start();
        $viewPath = VIEWS_PATH . '/' . $viewFile . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista no encontrada: {$viewPath}");
        }
        require $viewPath;
        $viewContent = ob_get_clean();

        // Renderizar el layout con el contenido capturado
        $layoutPath = VIEWS_PATH . '/' . $layout . '.php';
        require $layoutPath;
    }

    /**
     * Renderiza una plantilla Handlebars (.hbs) con PHP en el servidor.
     *
     * ISOMORFICO: Este metodo usa LightnCandy si esta disponible.
     * De lo contrario aplica un reemplazo simple de {{variable}}.
     * El cliente usara handlebars.js con la MISMA plantilla .hbs,
     * garantizando la misma salida HTML sin recargar la pagina.
     *
     * @param string $templateName  Nombre del archivo .hbs (sin extension)
     * @param array  $context       Datos para la plantilla
     * @return string               HTML renderizado
     */
    public static function renderHandlebars(string $templateName, array $context): string
    {
        $templatePath = TEMPLATES_PATH . '/' . $templateName . '.hbs';

        if (!file_exists($templatePath)) {
            throw new \RuntimeException("Template Handlebars no encontrado: {$templatePath}");
        }

        $templateSource = file_get_contents($templatePath);

        // --- Intento con LightnCandy (renderizado nativo Handlebars) ---
        if (class_exists('\LightnCandy\LightnCandy')) {
            $flags = \LightnCandy\LightnCandy::FLAG_HANDLEBARS
                    | \LightnCandy\LightnCandy::FLAG_BESTPERFORMANCE
                    | \LightnCandy\LightnCandy::FLAG_NAMEDARG;

            $phpCode  = \LightnCandy\LightnCandy::compile($templateSource, ['flags' => $flags]);
            $renderer = \LightnCandy\LightnCandy::prepare($phpCode);
            return $renderer($context);
        }

        // --- Fallback: reemplazo simple para desarrollo sin Composer ---
        // Soporta {{variable}}, {{#if}}, {{/if}}, {{#each}}, {{/each}}
        return self::simpleMustache($templateSource, $context);
    }

    /**
     * Renderizado Mustache/Handlebars minimo como fallback.
     * Soporta: {{var}}, {{#if var}}...{{/if}}, {{#each arr}}...{{/each}}
     */
    private static function simpleMustache(string $template, array $context): string
    {
        // {{#each items}} ... {{/each}}
        $template = preg_replace_callback(
            '/\{\{#each\s+(\w+)\}\}(.*?)\{\{\/each\}\}/s',
            function($m) use ($context) {
                $key    = $m[1];
                $block  = $m[2];
                $output = '';
                if (!empty($context[$key]) && is_array($context[$key])) {
                    foreach ($context[$key] as $item) {
                        $output .= self::simpleMustache($block, $item);
                    }
                }
                return $output;
            },
            $template
        );

        // {{#if var}} ... {{/if}}
        $template = preg_replace_callback(
            '/\{\{#if\s+(\w+)\}\}(.*?)\{\{\/if\}\}/s',
            function($m) use ($context) {
                return !empty($context[$m[1]]) ? self::simpleMustache($m[2], $context) : '';
            },
            $template
        );

        // {{variable}} - con htmlspecialchars para XSS
        $template = preg_replace_callback(
            '/\{\{([^}]+)\}\}/',
            function($m) use ($context) {
                $key = trim($m[1]);
                // Triple-stache {{{var}}} = sin escapar (HTML crudo)
                if (str_starts_with($key, '{') && str_ends_with($key, '}')) {
                    $innerKey = trim($key, '{}');
                    return $context[$innerKey] ?? '';
                }
                return htmlspecialchars((string)($context[$key] ?? ''), ENT_QUOTES, 'UTF-8');
            },
            $template
        );

        return $template;
    }

    /**
     * Responde con JSON (para endpoints AJAX/API).
     * Establece los headers correctos y termina la ejecucion.
     */
    public static function json(mixed $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}