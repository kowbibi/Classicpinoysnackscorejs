<?php
session_start();

function require_login() {
  if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
  }
}

function require_role($role) {
  require_login();
  $user = $_SESSION['user'];
  if (($user['role'] ?? '') !== $role) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
  }
}

function current_user() {
  return $_SESSION['user'] ?? null;
}
?>
