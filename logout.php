<?php
require_once __DIR__ . '/log.php';
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit();
