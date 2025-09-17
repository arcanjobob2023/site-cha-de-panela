<?php
// Inclui o arquivo de conexão
include 'db_connect.php';

// Exemplo: Buscar o nome dos noivos no banco de dados para exibir dinamicamente
$sql = "SELECT nome_noivo, nome_noiva FROM noivos LIMIT 1";
$result = $conn->query($sql);

$nome_noivo = "Noivo";
$nome_noiva = "Noiva";

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $nome_noivo = $row['nome_noivo'];
    $nome_noiva = $row['nome_noiva'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chá de Panela de <?php echo $nome_noivo; ?> e <?php echo $nome_noiva; ?></title>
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
        color: white; /* Ou outra cor fixa para manter o contraste */
    }
</style>
</head>
<body>
    <header>
        <h1>Bem-vindos ao Chá de Panela de <?php echo $nome_noivo; ?> e <?php echo $nome_noiva; ?>!</h1>
        <p>Mal podemos esperar para celebrar com vocês.</p>
    </header>
    <main class="container">
        <a href="lista-presentes.php" class="btn">Ver Lista de Presentes</a>
    </main>
</body>
</html>