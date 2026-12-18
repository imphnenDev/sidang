<?php

set_exception_handler(function (Throwable $exception) {
    if (!class_exists('ActivityLogger') && is_file(__DIR__ . '/core/ActivityLogger.php')) {
        @require_once __DIR__ . '/config/database.php';
        @require_once __DIR__ . '/core/ActivityLogger.php';
    }
    if (class_exists('ActivityLogger')) {
        $reqPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
        ActivityLogger::logError(
            $reqPath !== '' ? $reqPath : 'sistem',
            'Error sistem (500): ' . $exception->getMessage(),
            $exception,
            500
        );
    }
    http_response_code(500);
    require __DIR__ . '/views/errors/crash.php';
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!class_exists('ActivityLogger') && is_file(__DIR__ . '/core/ActivityLogger.php')) {
            @require_once __DIR__ . '/config/database.php';
            @require_once __DIR__ . '/core/ActivityLogger.php';
        }
        if (class_exists('ActivityLogger')) {
            $reqPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
            ActivityLogger::logError(
                $reqPath !== '' ? $reqPath : 'sistem',
                'Fatal error: ' . ($err['message'] ?? 'Unknown fatal error'),
                [
                    'type' => $err['type'] ?? 0,
                    'message' => $err['message'] ?? '',
                    'file' => $err['file'] ?? '',
                    'line' => $err['line'] ?? 0,
                ],
                500
            );
        }
    }
});

// Core runner
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $requestedFile = __DIR__ . $reqPath;

    // Hanya izinkan file statis di dalam /assets/ (cegah eksposur .env, .sql, .log, dll.)
    if (strpos($reqPath, '/assets/') === 0 && is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Loader.php';
require_once __DIR__ . '/core/AccessControl.php';
require_once __DIR__ . '/core/ActivityLogger.php';
require_once __DIR__ . '/core/KegiatanGuard.php';

// URL parser
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

define('BASE_URL', $base === '' ? '' : '/' . $base);

function renderForbidden($message)
{
    if (class_exists('ActivityLogger')) {
        $reqPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
        ActivityLogger::logError(
            $reqPath !== '' ? $reqPath : 'akses',
            'Akses ditolak (403): ' . $message,
            [
                'status' => 403,
                'message' => $message,
            ],
            403
        );
    }
    http_response_code(403);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => '403 - ' . $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $userRole = strtolower((string) ($_SESSION['user_tipe'] ?? ''));
    $homeRoutes = [
        'komite' => 'komite',
        'superadmin' => 'komite',
        'dosen' => 'dosen/dasbor-pembimbing',
        'mahasiswa' => 'mahasiswa',
    ];
    $menuKey = $userRole === 'superadmin'
        ? 'komite'
        : (isset($homeRoutes[$userRole]) ? $userRole : '');
    $forbiddenHomeUrl = $homeRoutes[$userRole] ?? 'auth';
    $slug = $forbiddenHomeUrl;
    $breadcrumb = 'Akses Ditolak';
    $forbiddenMessage = $message;

    require __DIR__ . '/views/errors/403.php';
    exit;
}

if ($base !== '' && ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0)) {
    $uri = substr($uri, strlen('/' . $base));
}

$path = trim($uri, '/');
$segments = explode('/', $path);

$roleDir = '';
while (isset($segments[1]) && preg_match('/^[a-z]+$/', $segments[0])) {
    $dir    = __DIR__ . '/controllers/' . $roleDir . $segments[0];
    $wanted = strtolower(str_replace('-', '', $segments[1]));
    $found  = false;

    foreach (glob($dir . '/*.php') ?: [] as $file) {
        if (strtolower(basename($file, '.php')) === $wanted) { $found = true; break; }
    }
    // bukan controller? mungkin sub-folder (hanya huruf kecil, mencegah ../)
    if (!$found && preg_match('/^[a-z]+$/', $segments[1]) && is_dir($dir . '/' . $segments[1])) {
        $found = true;
    }
    if (!$found) break;

    $roleDir .= $segments[0] . '/';
    array_shift($segments);
}

// URL berhenti di folder -> pakai controller Dasbor di folder itu
if (count($segments) === 1 && preg_match('/^[a-z]+$/', $segments[0])
    && is_dir(__DIR__ . '/controllers/' . $roleDir . $segments[0])) {
    $roleDir .= $segments[0] . '/';
    $segments = ['dasbor'];
}

// Default controller
$noIdActions = ['create', 'store', 'approval', 'login', 'logout', 'change-password', 'export', 'template', 'import', 'generateAkun', 'generate-akun', 'preview', 'submit', 'responUndangan', 'respon-undangan'];
$page = $segments[0] ?: 'landing';

if (!isset($segments[1]) || $segments[1] === '') {
    $id = null;
    $action = 'index';
} elseif (in_array($segments[1], $noIdActions, true)) {
    $id = null;
    $action = $segments[1];
} else {
    $id = $segments[1];
    $action = $segments[2] ?? 'detail';
}

$method = $_SERVER['REQUEST_METHOD'];

// POST-only actions
$postOnlyActions = ['store', 'approval', 'update', 'delete', 'login', 'accept', 'reject', 'revision', 'import', 'generateAkun', 'generate-akun', 'finalize', 'status', 'preview', 'submit'];
$expectsPost = in_array($action, $postOnlyActions, true);

// Find controller
$controllerFile = null;
$controllerName = null;
$squashedPage = strtolower(str_replace('-', '', $page));

foreach (glob(__DIR__ . '/controllers/' . $roleDir . '*.php') as $candidate) {
    $candidateName = basename($candidate, '.php');

    if (strtolower($candidateName) === $squashedPage) {
        $controllerFile = $candidate;
        $controllerName = $candidateName;
        break;
    }
}

if ($controllerFile === null) {
    http_response_code(404);
    if ($method === 'GET') {
        // Beri tahu view halaman mana yang dicari (untuk breadcrumb)
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Page not found']);
    }
    exit;
}

// Canonical URL
$canonicalPage = strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $controllerName));

if ($page !== $canonicalPage) {
    $rest = implode('/', array_slice($segments, 1));
    $location = BASE_URL . '/' . $roleDir . $canonicalPage . ($rest !== '' ? '/' . $rest : '');

    if (!empty($_SERVER['QUERY_STRING'])) {
        $location .= '?' . $_SERVER['QUERY_STRING'];
    }

    header('Location: ' . $location, true, $method === 'GET' ? 301 : 307);
    exit;
}

// Load controller
require_once $controllerFile;

if (!class_exists($controllerName)) {
    http_response_code(404);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Page not found']);
    }
    exit;
}

$methodAllowed = $action === 'logout'
    || ($action === 'change-password' && in_array($method, ['GET', 'POST'], true))
    || (in_array($action, ['respon-undangan', 'responUndangan'], true) && in_array($method, ['GET', 'POST'], true))
    || ($expectsPost ? $method === 'POST' : $method === 'GET');

// Validate HTTP method
if (!$methodAllowed) {
    http_response_code(405);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '405 - Method not allowed']);
    }
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['user_id']) && empty($_SESSION['password_change_state_checked'])) {
    require_once __DIR__ . '/models/AuthModel.php';
    $authModel = new AuthModel();
    $_SESSION['password_must_change'] = $authModel->requiresPasswordChange($_SESSION['user_id']) ? 1 : 0;
    $_SESSION['password_change_state_checked'] = 1;
}
$isPasswordChangePage = $page === 'auth' && $action === 'change-password';
$isLogoutRequest = $page === 'auth' && $action === 'logout';
if (!empty($_SESSION['user_id']) && !empty($_SESSION['password_must_change'])
    && !$isPasswordChangePage && !$isLogoutRequest) {
    header('Location: ' . BASE_URL . '/auth/change-password');
    exit;
}

// Role-based access control untuk folder role (komite/, dosen/, mahasiswa/)
$requiredRole = trim($roleDir, '/');
$isSignedInvitationRequest = $requiredRole === 'mahasiswa'
    && $canonicalPage === 'pengajuan-materi'
    && in_array($action, ['respon-undangan', 'responUndangan'], true)
    && (
        ($method === 'GET' && !empty($_GET['sig']) && !empty($_GET['id']))
        || ($method === 'POST' && !empty($_POST['sig']) && !empty($_POST['anggota_kelompok_id']))
    );
if ($requiredRole !== '' && in_array($requiredRole, ['komite', 'dosen', 'mahasiswa'], true)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $accessModule = $requiredRole . '/' . $canonicalPage;
    if (!$isSignedInvitationRequest || !empty($_SESSION['user_id'])) {
        if (empty($_SESSION['user_id'])) {
            if ($method === 'GET') {
                header('Location: ' . BASE_URL . '/auth');
            } else {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => '401 - Silakan login terlebih dahulu']);
            }
            exit;
        }

        $requiredPermission = AccessControl::permissionForRequest($method, $action);
        if (!AccessControl::allows(
            $_SESSION['user_id'],
            $_SESSION['user_tipe'] ?? '',
            $accessModule,
            $requiredPermission
        )) {
            renderForbidden('Role Anda belum diberikan izin untuk halaman atau tindakan ini.');
        }
    }

    if ($method === 'POST') {
        $kegiatanCheck = KegiatanGuard::checkModule($accessModule);
        if (!$kegiatanCheck['allowed']) {
            ActivityLogger::logError(
                $accessModule,
                'Diblokir jadwal kegiatan: ' . $kegiatanCheck['message'],
                [
                    'status' => 403,
                    'jenis_kegiatan' => $kegiatanCheck['jenis_kegiatan'] ?? null,
                    'pesan' => $kegiatanCheck['message'],
                ],
                403
            );
            $acceptsJson = strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
                || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            if ($acceptsJson) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => $kegiatanCheck['message'], 'message' => $kegiatanCheck['message']], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => $kegiatanCheck['message'] . ' Aksi tidak dapat diproses di luar jadwal kegiatan.',
            ];
            $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
            $fallback = BASE_URL . '/' . $accessModule;
            header('Location: ' . ($referer !== '' ? $referer : $fallback));
            exit;
        }
    }
}

$controller = new $controllerName();

// Support kebab-case action (mis. generate-akun -> generateAkun)
if (!method_exists($controller, $action)) {
    $camelAction = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $action))));
    if (method_exists($controller, $camelAction)) {
        $action = $camelAction;
    }
}

if (!method_exists($controller, $action)) {
    http_response_code(404);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Action not found']);
    }
    exit;
}

// Execute action
if ($requiredRole !== '' && $method === 'POST' && !empty($_SESSION['user_id'])) {
    $loggedPermission = AccessControl::permissionForRequest($method, $action);
    $targetDesc = $id !== null ? (' (ID: ' . $id . ')') : '';
    ActivityLogger::log(
        $loggedPermission,
        $requiredRole . '/' . $canonicalPage,
        'Menjalankan aksi ' . $action . ' pada ' . $requiredRole . '/' . $canonicalPage . $targetDesc
    );
}

if ($id === null) {
    $controller->$action();
} else {
    $controller->$action($id);
}
