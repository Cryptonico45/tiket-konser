<?php
// logout.php
require_once 'config/session.php';

session_unset();
session_destroy();

redirect('index.php');
?>
