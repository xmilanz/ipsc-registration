<?php
include "./header.php";

require_once './handlers/_common.php';

$action = $_POST['action'] ?? '';

$handlers = [
    'shooter_register'   => './handlers/shooter_register.php',
    'shooter_cancel'  => './handlers/shooter_cancel.php',
    'change_password' => './handlers/change_password.php',
];

if (isset($handlers[$action])) {
    require $handlers[$action];
} else {
    http_response_code(400);
    exit('Neznámá akce.');
}