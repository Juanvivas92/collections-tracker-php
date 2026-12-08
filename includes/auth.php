<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isColLoggedIn(): bool {
    return !empty($_SESSION['col_user_id']);
}

function requireColLogin(): void {
    if (!isColLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}