<?php
// includes/functions.php

// ── BASE_PATH ────────────────────────────────────────────────────────────────
// Detecta automáticamente el subdirectorio donde está instalado el proyecto.
// Ej: si el proyecto vive en htdocs/coffe_app, BASE_PATH = "/coffe_app"
// Así todas las redirecciones funcionan sin importar el nombre de la carpeta.
if (!defined('BASE_PATH')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']); // /coffe_app/pages/login.php
    $parts      = explode('/', trim($scriptName, '/'));             // ['coffe_app','pages','login.php']
    $docRoot    = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);

    // El primer segmento es el proyecto solo si es una carpeta real en htdocs
    $candidate  = '/' . $parts[0];
    define('BASE_PATH', is_dir($docRoot . $candidate) ? $candidate : '');
    // Resultado: "/coffe_app"  (o "" si el proyecto está directo en htdocs)
}

// Configuración de seguridad
define('SESSION_LIFETIME', 7200); // 2 horas
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutos

// Iniciar sesión de forma segura (no falla si ya está activa)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => BASE_PATH . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Sanitiza input de usuario
 */
function sanitize($data)
{
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Genera token CSRF
 */
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica token CSRF
 */
function verifyCSRFToken($token)
{
    if (empty($token) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    if (!isset($_SESSION['csrf_token_time'])) {
        unset($_SESSION['csrf_token']);
        return false;
    }
    if (time() - $_SESSION['csrf_token_time'] > 3600) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }
    return true;
}

/**
 * Redirección segura — antepone BASE_PATH automáticamente.
 * Usa siempre rutas relativas al proyecto: redirect('/pages/login.php')
 */
function redirect($url)
{
    // Si la URL ya es absoluta (http/https) o ya incluye BASE_PATH, no tocar
    if (strpos($url, 'http') === 0 || strpos($url, BASE_PATH) === 0) {
        header("Location: " . $url);
    } else {
        header("Location: " . BASE_PATH . $url);
    }
    exit();
}

/**
 * Verifica si usuario está autenticado
 */
function isAuthenticated()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Verifica rol de usuario
 */
function hasRole($role)
{
    return isAuthenticated() && $_SESSION['user_role'] === $role;
}

/**
 * Requiere autenticación
 */
function requireAuth()
{
    if (!isAuthenticated()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('/pages/login.php');  // redirect() ya antepone BASE_PATH
    }
}

/**
 * Requiere rol específico
 */
function requireRole($role)
{
    requireAuth();
    if (!hasRole($role)) {
        $_SESSION['error'] = "No tienes permisos para acceder a esta sección";
        redirect('/index.php');
    }
}

/**
 * Registra log de auditoría
 */
function logAudit($accion, $tabla = null, $registro_id = null, $datos_anteriores = null, $datos_nuevos = null)
{
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO logs_auditoria 
        (usuario_id, accion, tabla_afectada, registro_id, datos_anteriores, datos_nuevos, ip_address) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $accion,
        $tabla,
        $registro_id,
        $datos_anteriores ? json_encode($datos_anteriores) : null,
        $datos_nuevos ? json_encode($datos_nuevos) : null,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

/**
 * Obtiene preferencias de café del usuario
 */
function getUserCoffeePreferences($userId)
{
    $db = getDB();
    $stmt = $db->prepare("SELECT preferencias_cafe FROM usuarios WHERE id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();

    return $result['preferencias_cafe'] ? json_decode($result['preferencias_cafe'], true) : [];
}

/**
 * Actualiza preferencias de café
 */
function updateCoffeePreferences($userId, $preferences)
{
    $db = getDB();
    $stmt = $db->prepare("UPDATE usuarios SET preferencias_cafe = ? WHERE id = ?");
    return $stmt->execute([json_encode($preferences), $userId]);
}

/**
 * Mensajes flash
 */
function setFlashMessage($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>