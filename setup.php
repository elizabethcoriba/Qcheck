<?php
require __DIR__.'/config.php';
$admin=password_hash('Admin123!',PASSWORD_DEFAULT);
$vendor=password_hash('Vendor123!',PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password_hash=? WHERE username='admin'")->execute([$admin]);
$pdo->prepare("UPDATE users SET password_hash=? WHERE username='vendor'")->execute([$vendor]);
echo "Demo passwords configured. Delete setup.php now, then sign in using admin/Admin123! or vendor/Vendor123!.";
