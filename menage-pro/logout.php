<?php
require_once 'config/database.php';
session_destroy();
header("Location: /MSM2/menage-pro/index.php");
exit;
