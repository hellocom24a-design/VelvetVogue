<?php
// Session Management Wrapper

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the logged-in user is an admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['admin_id']);
}

/**
 * Require login for a page
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $loginUrl = 'pages/login.php';
        if (file_exists('login.php')) {
            $loginUrl = 'login.php';
        } elseif (file_exists('../pages/login.php')) {
            $loginUrl = '../pages/login.php';
        }
        header("Location: " . $loginUrl);
        exit;
    }
}

/**
 * Require admin access for a page
 */
function requireAdmin() {
    if (!isAdmin()) {
        $loginUrl = 'admin/index.php';
        if (file_exists('../admin/index.php')) {
            $loginUrl = '../admin/index.php';
        } elseif (file_exists('../../admin/index.php')) {
            $loginUrl = '../../admin/index.php';
        }
        header("Location: " . $loginUrl);
        exit;
    }
}

/**
 * Set a flash message (success/error)
 * @param string $type 'success' or 'error'
 * @param string $message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
