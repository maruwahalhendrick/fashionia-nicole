<?php
// Entry point: loads the admin store preview controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/store_preview.php';
require dirname(__DIR__) . '/views/admin/store_preview.view.php';
