<?php
// admin/logout.php - Super simple logout
session_start();
session_destroy();
header('Location: ../login_admin.php');
exit;
