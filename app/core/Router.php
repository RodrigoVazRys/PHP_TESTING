<?php
declare(strict_types=1);

/**
 * Router.php - Enrutador HTTP (GET, POST, PUT, DELETE)
 *
 * Soporta parametros dinamicos: /users/{id}
 * PUT/DELETE se tunean via _method en formularios o header X-HTTP-Method-Override.
 */
namespace App\Core;

class Router
{
    /** @var array<string, array{controller: string, action: string}> */
    private array $routes = [];

    public function get(string $path, string $cm): void    { $this->addRoute('GET',    $path, $cm); }
    public function post(string $path, string $cm): void   { $this->addRoute('POST',   $path, $cm); }
    public function put(string $path, string $cm): void    { $this->addRoute('PUT',    $path, $cm); }
    public function delete(string $path, string $cm): void { $this->addRoute('DELETE', $path, $cm); }

    private function addRoute(string $method, string $path, string $cm): void
    {
        [$controller, $action] = explode('@', $cm);
        $this->routes[$method . ':' . $path] = [
            'controller' => $controller,
            'action'     => $action,
        ];
    }

    public function dispatch(): void
    {
        $method     = $_SERVER['REQUEST_METHOD'];
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Soporte _method para PUT/DELETE desde formularios y AJAX
        if ($method === 'POST') {
            $override = $_POST['_method']
                ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']
                ?? null;
            if ($override && in_array(strtoupper($override), ['PUT', 'DELETE'], true)) {
                $method = strtoupper($override);
            }
        }

        // Normalizar path si la app no esta en la raiz
        $basePath = parse_url(BASE_URL, PHP_URL_PATH);
        if (!empty($basePath) && $basePath !== '/') {
            $requestUri = str_replace($basePath, '', (string)$requestUri);
        }
        $requestUri = '/' . ltrim((string)$requestUri, '/');

        $params = [];

        foreach ($this->routes as $routeKey => $routeInfo) {
            [$routeMethod, $routePath] = explode(':', $routeKey, 2);

            if ($routeMethod !== $method) {
                continue;
            }

            // Convertir {param} a grupo de captura regex
            $pattern = preg_replace('/\{(\w+)\}/', '([^/]+)', $routePath);
            $pattern = '@^' . $pattern . '$@';

            if (preg_match($pattern, $requestUri, $matches)) {
                array_shift($matches);
                $params = $matches;
                $this->callAction($routeInfo, $params);
                return;
            }
        }

        http_response_code(404);
        echo json_encode(['success' => false, 'error' => '404 - Ruta no encontrada']);
    }

    private function callAction(array $routeInfo, array $params): void
    {
        $controllerClass = 'App\\Controllers\\' . $routeInfo['controller'];
        $action          = $routeInfo['action'];

        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controlador [{$controllerClass}] no encontrado.");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $action)) {
            throw new \RuntimeException("Metodo [{$action}] no existe en [{$controllerClass}].");
        }

        call_user_func_array([$controller, $action], $params);
    }
}