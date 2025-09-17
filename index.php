<?php
include 'db_connect.php';

$mensagem_erro = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $senha = $_POST['senha'];

    $sql = "SELECT id, login_email, senha_hash FROM noivos WHERE login_email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        // Use password_verify para checar a senha criptografada
        if (password_verify($senha, $row['senha_hash'])) {
            // Inicia a sessão e redireciona para o painel
            session_start();
            $_SESSION['loggedin'] = true;
            $_SESSION['noivo_id'] = $row['id'];
            header("Location: painel-noivos.php");
            exit;
        } else {
            $mensagem_erro = "Senha incorreta.";
        }
    } else {
        $mensagem_erro = "E-mail não encontrado.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Noivos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="pagina-login">
    <header>
        <h1>Área dos Noivos</h1>
    </header>
    <main class="container">
        <?php if ($mensagem_erro): ?>
            <p style="color: red;"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" required>
            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" required>
            <button type="submit" class="btn">Entrar</button>
        </form>
        <div class="opcoes-login">
            <p>Não tem uma conta? <a href="cadastro.php">Cadastre-se aqui</a></p>
        </div>
    </main>
</body>
</html>