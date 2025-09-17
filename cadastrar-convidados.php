<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

include 'db_connect.php';

// Carregar as configurações de estilo do noivo logado
$noivo_id = $_SESSION['noivo_id'];
$sql_config = "SELECT cor_fundo, cor_fonte, imagem_fundo, cor_header_fundo, cor_header_fonte, header_transparente FROM noivos WHERE id = ?";
$stmt_config = $conn->prepare($sql_config);
$stmt_config->bind_param("i", $noivo_id);
$stmt_config->execute();
$result_config = $stmt_config->get_result();
$config = $result_config->fetch_assoc();
$stmt_config->close();

$mensagem = '';
$sucesso = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_completo = trim($_POST['nome_completo']);

    if (empty($nome_completo)) {
        $mensagem = "Por favor, digite o nome completo do convidado.";
    } else {
        $sql = "INSERT INTO convidados (nome_completo, noivo_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nome_completo, $noivo_id);

        if ($stmt->execute()) {
            $mensagem = "Convidado '{$nome_completo}' cadastrado com sucesso!";
            $sucesso = true;
        } else {
            $mensagem = "Erro ao cadastrar convidado: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Convidado</title>
    <link rel="stylesheet" href="style.css">

    <style>
        body {
            background-color: <?php echo htmlspecialchars($config['cor_fundo']); ?>;
            color: <?php echo htmlspecialchars($config['cor_fonte']); ?>;
        }
        <?php if (!empty($config['imagem_fundo'])): ?>
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('<?php echo htmlspecialchars($config['imagem_fundo']); ?>');
            background-size: cover;
            background-position: center;
            opacity: 0.15;
            z-index: -1;
        }
        <?php endif; ?>
        header {
            <?php if ($config['header_transparente']): ?>
                background-color: transparent;
            <?php else: ?>
                background-color: <?php echo htmlspecialchars($config['cor_header_fundo']); ?>;
            <?php endif; ?>
            color: <?php echo htmlspecialchars($config['cor_header_fonte']); ?>;
            border-bottom: 2px solid <?php echo htmlspecialchars($config['cor_header_fonte']); ?>;
        }
        header h1, header p, header a {
            color: <?php echo htmlspecialchars($config['cor_header_fonte']); ?>;
        }
        .btn {
            color: white;
        }
    </style>
</head>
<body>
    <header>
        <h1>Área Administrativa</h1>
        <p>Cadastrar Novo Convidado</p>
    </header>
    <main class="container">
        <?php if ($mensagem): ?>
            <p style="color: <?php echo $sucesso ? 'green' : 'red'; ?>; font-weight: bold;"><?php echo $mensagem; ?></p>
        <?php endif; ?>
        
        <form action="cadastrar-convidados.php" method="POST">
            <label for="nome_completo">Nome Completo do Convidado:</label>
            <input type="text" id="nome_completo" name="nome_completo" placeholder="Ex: Ana Souza" required>
            
            <button type="submit" class="btn">Adicionar Convidado</button>
        </form>
        
        <p><a href="painel-noivos.php" class="btn-link">Voltar para o Painel</a></p>
    </main>
</body>
</html>
<?php $conn->close(); ?>