<?php
require __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['user_id'], $_SESSION['cart']);
flash('You have been logged out.');
redirect('login.php');
