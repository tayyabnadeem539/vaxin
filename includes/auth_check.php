<?php
// Session Auth Guard
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('/auth/login.php');
}

// Function to enforce specific role
function check_role($allowed_roles) {
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles, true)) {
        // Redirect to their appropriate dashboard if logged in
        if (isset($_SESSION['role'])) {
            redirect('/' . $_SESSION['role'] . '/index.php');
        } else {
            redirect('/auth/login.php');
        }
    }
}
