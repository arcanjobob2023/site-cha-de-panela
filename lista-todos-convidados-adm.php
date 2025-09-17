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

// Query principal para a lista de todos os convidados
$sql = "SELECT nome_completo, presente_escolhido_id FROM convidados WHERE noivo_id = ? ORDER BY nome_completo ASC";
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
    <title>Todos os Convidados</title>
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
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <header>
        <h1>Todos os Convidados</h1>
        <p><a href="painel-noivos.php" class="btn">Voltar para o Painel</a></p>
    </header>
    <main class="container">
        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome do Convidado</th>
                        <th>Confirmação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nome_completo']); ?></td>
                        <td>
                            <?php 
                                echo ($row['presente_escolhido_id']) ? 
                                     '<span style="color: green;">Confirmou Presença</span>' : 
                                     '<span style="color: red;">Não confirmou</span>'; 
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum convidado cadastrado ainda.</p>
        <?php endif; ?>
    </main>
</body>
</html>
<?php $conn->close(); ?>