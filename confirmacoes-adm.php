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

// Query principal para a lista de confirmações
// AQUI ESTÁ A CORREÇÃO: ADICIONAMOS c.presente_escolhido_id
$sql = "SELECT c.nome_completo, c.presente_escolhido_id, p.nome_presente, c.data_confirmacao 
        FROM convidados c
        LEFT JOIN presentes p ON c.presente_escolhido_id = p.id
        WHERE c.noivo_id = ?
        ORDER BY c.data_confirmacao DESC";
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
    <title>Confirmações e Presentes</title>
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
        
        /* Estilos da tabela (fixos) */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <header>
        <h1>Confirmações e Presentes</h1>
        <p><a href="painel-noivos.php" class="btn">Voltar para o Painel</a></p>
    </header>
    <main class="container">
        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome do Convidado</th>
                        <th>Presente Escolhido</th>
                        <th>Data da Escolha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nome_completo']); ?></td>
                        <td>
                            <?php 
                                if ($row['presente_escolhido_id'] !== null) {
                                    echo htmlspecialchars($row['nome_presente']);
                                } else {
                                    echo "Ainda não escolheu";
                                }
                            ?>
                        </td>
                        <td>
                            <?php 
                                if (!empty($row['data_confirmacao'])) {
                                    echo date('d/m/Y H:i', strtotime($row['data_confirmacao']));
                                } else {
                                    echo "Não Confirmado";
                                }
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum convidado confirmou presença ainda.</p>
        <?php endif; ?>
    </main>
</body>
</html>
<?php $conn->close(); ?>