<?php

function dd($value) {
    echo "<pre>";
    var_dump($value);
    echo "</pre>";

    die();
}

function urlIs($value) {
    return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === $value;
}

function base_path($path) {
    return BASE_PATH . $path;
}

function home_path($path) {
    return HOME_PATH . $path;
}

function view($path, $attributes = []) {
    extract($attributes);
    require base_path('app/views/' . $path);
}

function hasAuthenticatedIdentity(): bool {
    return isset($_SESSION['user_id'], $_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function hasValidUserSession(): bool {
    if (!hasAuthenticatedIdentity()) {
        return false;
    }

    try {
        $sessionService = new \App\Services\UserSessionService();
        return $sessionService->isCurrentValid((int) $_SESSION['user_id']);
    } catch (\Throwable $exception) {
        error_log('[SESSION VALIDATION ERROR] ' . $exception::class . ': ' . $exception->getMessage());
        return false;
    }
}

function clearAuthenticationState(): void {
    // Remove authenticated and legacy flash messages.
    \Core\Flash::clearAuthenticatedMessages();

    // Remove authenticated identity and temporary operational state.
    unset(
        $_SESSION['user_id'],
        $_SESSION['logged_in'],
        $_SESSION['first_name'],
        $_SESSION['role'],
        $_SESSION['user_name'],
        $_SESSION['birth_date'],
        $_SESSION['timesheet_review'],
        $_SESSION['signature_required']
    );
}

function requireLoginAjax(?string $requiredRole = null): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    header('Content-Type: application/json; charset=utf-8');

    // 1. Verify the PHP session and database session registry.
    if (!hasValidUserSession()) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Your session is invalid or has expired. Please sign in again.'
        ]);
        exit();
    }

    // 2. Verify role authorization when required.
    if ($requiredRole !== null && ($_SESSION['role'] ?? null) !== $requiredRole) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Access denied.'
        ]);
        exit();
    }

    // 3. Require the expected AJAX request header.
    if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Direct access not allowed.'
        ]);
        exit();
    }
}

function routeSwitcher(\Core\Router $router, ?string $role): void {
    switch($role) {
        case 'driver':
            require base_path('app/routes/driver.php');
            break;

        case 'dispatch':
            require base_path('app/routes/dispatch.php');
            break;

        case 'admin':
            require base_path('app/routes/admin.php');
            break;

        default:
            http_response_code(403);
            exit();
    }
}

function preserveMessengerLoginDestination(string $uri, string $method): void {
    if (strtoupper($method) !== 'GET' || $uri !== '/message-center') {
        return;
    }

    $destination = '/message-center';

    $conversationId = filter_var($_GET['conversation'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    $recipientId = filter_var($_GET['recipient'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($conversationId !== false && $conversationId !== null) {
        $destination .= '?conversation=' . (int) $conversationId;
    } elseif ($recipientId !== false && $recipientId !== null) {
        $destination .= '?recipient=' . (int) $recipientId;
    }

    $_SESSION['messenger_login_destination'] = $destination;
}

?>