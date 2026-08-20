<?php
try {
    $pdo1 = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '');
    echo "Root success!\n";
} catch (Exception $e) {
    echo "Root failed: " . $e->getMessage() . "\n";
}

try {
    $pdo2 = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'delivery_user', 'delivery123');
    echo "Delivery_user success!\n";
} catch (Exception $e) {
    echo "Delivery_user failed: " . $e->getMessage() . "\n";
}
