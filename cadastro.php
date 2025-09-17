<?php
include 'db_connect.php';

$mensagem = '';
$sucesso = false;
$link_exclusivo = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_noivo = trim($_POST['nome_noivo']);
    $nome_noiva = trim($_POST['nome_noiva']);
    $email_login = trim($_POST['email']);
    $senha_bruta = $_POST['senha'];
    $senha_confirmacao = $_POST['confirmar_senha'];

    if (empty($nome_noivo) || empty($nome_noiva) || empty($email_login) || empty($senha_bruta) || empty($senha_confirmacao)) {
        $mensagem = "Por favor, preencha todos os campos.";
    } elseif ($senha_bruta !== $senha_confirmacao) {
        $mensagem = "As senhas não coincidem.";
    } else {
        $sql_check = "SELECT id FROM noivos WHERE login_email = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $email_login);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $mensagem = "Este e-mail já está cadastrado. Por favor, use outro.";
        } else {
            $senha_hash = password_hash($senha_bruta, PASSWORD_DEFAULT);

            // Gerar o link único (uma string aleatória de 32 caracteres)
            $url_slug = bin2hex(random_bytes(16));

            $sql_insert = "INSERT INTO noivos (nome_noivo, nome_noiva, login_email, senha_hash, url_slug) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("sssss", $nome_noivo, $nome_noiva, $email_login, $senha_hash, $url_slug);

            if ($stmt_insert->execute()) {
                $link_exclusivo = "http://172.233.28.75/cha_panela/lista-presentes.php?url=" . $url_slug;
                $mensagem = "Cadastro realizado com sucesso! Compartilhe o link abaixo com seus convidados:";
                $sucesso = true;
            } else {
                $mensagem = "Ocorreu um erro no cadastro. Por favor, tente novamente.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Noivos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Cadastro dos Noivos</h1>
    </header>
    <main class="container">
        <?php if ($mensagem): ?>
            <p style="color: <?php echo $sucesso ? 'green' : 'red'; ?>; font-weight: bold;"><?php echo $mensagem; ?></p>
        <?php endif; ?>
        
        <?php if ($sucesso): ?>
            <p><strong>Link exclusivo:</strong></p>
            <textarea style="width: 100%; height: 60px;"><?php echo $link_exclusivo; ?></textarea>
            <p><a href="<?php echo $link_exclusivo; ?>" class="btn" target="_blank">Acessar a Lista</a></p>
        <?php else: ?>
            <form action="cadastro.php" method="POST">
                <label for="nome_noivo">Nome do Noivo:</label>
                <input type="text" id="nome_noivo" name="nome_noivo" required>
                
                <label for="nome_noiva">Nome da Noiva:</label>
                <input type="text" id="nome_noiva" name="nome_noiva" required>
                
                <label for="email">E-mail de Login:</label>
                <input type="email" id="email" name="email" required>
                
                <label for="senha">Senha:</label>
                <input type="password" id="senha" name="senha" required>
                
                <label for="confirmar_senha">Confirmar Senha:</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                
                <button type="submit" class="btn">Cadastrar</button>
            </form>
        <?php endif; ?>
        
        <div class="opcoes-login">
            <p>Já tem uma conta? <a href="login.php">Faça login aqui</a></p>
        </div>
    </main>
</body>
</html>