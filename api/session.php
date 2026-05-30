<?php
require __DIR__ . '/_bootstrap.php';

jsonResponse([
    'ok' => true,
    'user' => publicUser(currentUser()),
]);
