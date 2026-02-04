<?php
include 'config.php';

 $password_plain = '123';

 $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

 $sql = "INSERT INTO admin (username, password) VALUES (?, ?)";
 $stmt = $pdo->prepare($sql);
 $stmt->execute(['admin', $password_hash]);

echo "User Admin berhasil dibuat!<br>";
echo "Username: admin<br>";
echo "Password: 123<br>";
echo "Hash DB: " . $password_hash;
?>