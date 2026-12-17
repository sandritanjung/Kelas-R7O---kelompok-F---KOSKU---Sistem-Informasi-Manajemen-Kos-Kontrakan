<?php
require __DIR__ . '/app/bootstrap.php';
if (is_post()) {
    csrf_verify();
    logout_user();
}
header('Location: ' . url('login.php'));
exit;
