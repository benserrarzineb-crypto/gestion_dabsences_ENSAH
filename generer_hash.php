<?php
$hash = password_hash('password', PASSWORD_BCRYPT);
echo '<pre>';
echo "Hash pour 'password' : " . $hash . "\n";
echo "Vérification : " . (password_verify('password', $hash) ? 'OK' : 'FAIL') . "\n";
echo '</pre>';
