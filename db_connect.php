<?php
$servername = "localhost";
$username = "cha_panela_user"; // Altere se o seu usuário for diferente
$password = "#@!321EwQdsaCxz"; // Altere se você tiver uma senha
$dbname = "cha_panela";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Checa a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}
?>