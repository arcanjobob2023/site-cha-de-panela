<?php
include 'db_connect.php';

// Obtém o URL slug da URL
$url_slug = isset($_GET['url']) ? trim($_GET['url']) : '';

if (empty($url_slug)) {
    die("Link inválido. Por favor, use o link exclusivo do casal.");
}

// Busca o ID do noivo com base no URL slug
$sql_noivo = "SELECT id, nome_noivo, nome_noiva FROM noivos WHERE url_slug = ?";
$stmt_noivo = $conn->prepare($sql_noivo);
$stmt_noivo->bind_param("s", $url_slug);
$stmt_noivo->execute();
$result_noivo = $stmt_noivo->get_result();

if ($result_noivo->num_rows == 0) {
    die("Casal não encontrado.");
}
$noivos_data = $result_noivo->fetch_assoc();
$noivo_id = $noivos_data['id'];

// Busca as configurações de estilo do casal
$sql_config = "SELECT cor_fundo, cor_fonte, imagem_fundo FROM noivos WHERE id = ?";
$stmt_config = $conn->prepare($sql_config);
$stmt_config->bind_param("i", $noivo_id);
$stmt_config->execute();
$result_config = $stmt_config->get_result();
$config = $result_config->fetch_assoc();
$stmt_config->close();

// Agora, busca os presentes vinculados ao noivo_id
$sql = "SELECT id, nome_presente, descricao, imagem_presente, status FROM presentes WHERE noivo_id = ? AND status = 'disponivel' ORDER BY nome_presente ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $noivo_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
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
        <h1>Presentes para <?php echo htmlspecialchars($noivos_data['nome_noivo']); ?> e <?php echo htmlspecialchars($noivos_data['nome_noiva']); ?></h1>
        <p>Escolha um presente com carinho para nos ajudar a montar a nossa casinha!</p>
    </header>
    <main class="container">
        <?php
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
        ?>
        <div class="presente">
            <img src="<?php echo htmlspecialchars($row['imagem_presente']); ?>" alt="<?php echo htmlspecialchars($row['nome_presente']); ?>">
            <h3><?php echo htmlspecialchars($row['nome_presente']); ?></h3>
            <p><?php echo htmlspecialchars($row['descricao']); ?></p>
            <a href="confirmacao.php?presente_id=<?php echo $row['id']; ?>&url=<?php echo $url_slug; ?>" class="btn-escolher">Escolher</a>
        </div>
        <?php
            }
        } else {
            echo "<p>Todos os presentes já foram selecionados. Muito obrigado pela sua generosidade!</p>";
        }
        $conn->close();
        ?>
    </main>
</body>
</html>