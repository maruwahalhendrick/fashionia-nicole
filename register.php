<?php
// Entry point: loads the registration controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/register.php';
require __DIR__ . '/views/store/register.view.php';
