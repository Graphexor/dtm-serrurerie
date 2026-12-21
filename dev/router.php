<?php
// Routeur du serveur PHP intégré (test local) : reproduit les protections du .htaccess.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/app(/|$)#', $path) || preg_match('#/\.#', $path)) { http_response_code(403); exit('Interdit'); }
if (substr($path, -1) === '/' && is_file(__DIR__ . '/../site' . $path . 'index.php')) {
    chdir(__DIR__ . '/../site' . $path);
    require __DIR__ . '/../site' . $path . 'index.php';
    return true;
}
return false;
