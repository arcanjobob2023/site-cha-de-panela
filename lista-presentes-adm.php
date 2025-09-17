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

// Query principal para a lista de presentes
$sql = "SELECT nome_presente, descricao, imagem_presente, status FROM presentes WHERE noivo_id = ? ORDER BY status DESC, nome_presente ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $noivo_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presentes</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilos dinâmicos do corpo da página */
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

        /* Estilos dinâmicos do cabeçalho */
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

        /* Estilos da lista (fixos) */
        .lista-presentes-adm .presente {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .lista-presentes-adm .presente img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Lista de Presentes</h1>
        <p><a href="painel-noivos.php" class="btn">Voltar para o Painel</a></p>
    </header>
    <main class="container">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="lista-presentes-adm">
                <?php while($row = $result->fetch_assoc()): ?>
                <div class="presente">
                    <img src="<?php echo htmlspecialchars($row['imagem_presente']); ?>" alt="<?php echo htmlspecialchars($row['nome_presente']); ?>">
                    <div>
                        <h3><?php echo htmlspecialchars($row['nome_presente']); ?></h3>
                        <p><?php echo htmlspecialchars($row['descricao']); ?></p>
                        <p><strong>Status:</strong> <?php echo ($row['status'] == 'reservado') ? 'Já foi escolhido' : 'Disponível'; ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>Nenhum presente cadastrado ainda.</p>
        <?php endif; ?>
    </main>
</body>
</html>
<?php $conn->close(); ?>