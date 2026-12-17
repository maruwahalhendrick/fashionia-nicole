<?php
// Entry point: loads the forgot-password controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/forgot_password.php';
require __DIR__ . '/views/store/forgot_password.view.php';
