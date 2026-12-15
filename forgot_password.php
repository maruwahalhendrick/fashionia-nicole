<?php
// LOCKED ENTRY-POINT: Do not edit directly. Edit app/controllers/ (Backend) or views/store/ (Frontend).
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/forgot_password.php';
require __DIR__ . '/views/store/forgot_password.view.php';
