<?php
/**
 * api/auth.php
 * POST { "password": "..." } -> logs in as the survey owner
 * POST { "action": "logout" } -> clears the session
 * GET  -> { "is_admin": true } or 401
 */

require __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (empty($_SESSION['is_admin'])) {
        json_response(['error' => 'Not logged in.'], 401);
    }
    json_response(['is_admin' => true]);
}

if ($method === 'POST') {
    $body = json_body();

    if (($body['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        json_response(['message' => 'Logged out.']);
    }

    if (empty($body['password'])) {
        json_response(['error' => 'Password is required.'], 422);
    }

    if (!password_verify($body['password'], ADMIN_PASSWORD_HASH)) {
        json_response(['error' => 'Incorrect password.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['is_admin'] = true;
    json_response(['message' => 'Logged in.']);
}

json_response(['error' => 'Method not allowed.'], 405);
