<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require APP_ROOT . '/app/controllers/admin/reviews.php';
require APP_ROOT . '/views/admin/reviews.view.php';
