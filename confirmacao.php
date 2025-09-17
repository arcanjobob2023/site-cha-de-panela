<?php
include 'db_connect.php';

$presente_id = isset($_GET['presente_id']) ? intval($_GET['presente_id']) : 0;
$url_slug = isset($_GET['url']) ? trim($_GET['url']) : '';
$mensagem = '';

if (empty($url_slug)) {
    die("Link inválido. Por favor, use o link exclusivo do casal.");
}

$sql_noivo = "SELECT id, cor_fundo, cor_fonte, imagem_fundo, cor_header_fundo, cor_header_fonte, header_transparente FROM noivos WHERE url_slug = ?";
$stmt_noivo = $conn->prepare($sql_noivo);
$stmt_noivo->bind_param("s", $url_slug);
$stmt_noivo->execute();
$result_noivo = $stmt_noivo->get_result();
$noivos_data = $result_noivo->fetch_assoc();
$noivo_id = $noivos_data['id'];
$config = $noivos_data; // A variável $config agora é a mesma que noivos_data

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome_completo = trim($_POST['nome_completo']);
    $presente_id_form = intval($_POST['presente_id']);

    $conn->begin_transaction();
    
    try {
        // Passo 1: Verificar se o convidado já existe
        $sql_check = "SELECT id FROM convidados WHERE nome_completo = ? AND noivo_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("si", $nome_completo, $noivo_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        $id_convidado = null;

        if ($result_check->num_rows > 0) {
            // O convidado existe, então pegue o ID dele para atualizar
            $row_check = $result_check->fetch_assoc();
            $id_convidado = $row_check['id'];
            
            // Passo 2a: Fazer um UPDATE no registro existente
            $sql_convidado = "UPDATE convidados SET presente_escolhido_id = ?, data_confirmacao = NOW() WHERE id = ?";
            $stmt_convidado = $conn->prepare($sql_convidado);
            $stmt_convidado->bind_param("ii", $presente_id_form, $id_convidado);
            $stmt_convidado->execute();
            
        } else {
            // O convidado NÃO existe, então faça um INSERT
            // Passo 2b: Fazer um INSERT para o novo convidado
            $sql_convidado = "INSERT INTO convidados (nome_completo, presente_escolhido_id, data_confirmacao, noivo_id) VALUES (?, ?, NOW(), ?)";
            $stmt_convidado = $conn->prepare($sql_convidado);
            $stmt_convidado->bind_param("sii", $nome_completo, $presente_id_form, $noivo_id);
            $stmt_convidado->execute();
            $id_convidado = $stmt_convidado->insert_id;
        }

        // Passo 3: Atualizar o status do presente para 'reservado'
        $sql_presente = "UPDATE presentes SET status = 'reservado', reservado_por_id = ? WHERE id = ? AND noivo_id = ?";
        $stmt_presente = $conn->prepare($sql_presente);
        $stmt_presente->bind_param("iii", $id_convidado, $presente_id_form, $noivo_id);
        $stmt_presente->execute();

        $conn->commit();
        $mensagem = "Obrigado, " . htmlspecialchars($nome_completo) . "! Sua presença e presente foram confirmados com sucesso. O presente foi reservado.";
    } catch (Exception $e) {
        $conn->rollback();
        $mensagem = "Ocorreu um erro ao processar sua confirmação. Por favor, tente novamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação</title>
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
        <h1>Confirmação de Presença</h1>
    </header>
    <main class="container">
        <?php if ($mensagem): ?>
            <p style="color: green; font-weight: bold;"><?php echo $mensagem; ?></p>
            <p><a href="lista-presentes.php?url=<?php echo $url_slug; ?>" class="btn">Voltar para a lista de presentes</a></p>
        <?php else: ?>
            <p>Você está prestes a reservar este presente.</p>
            <form action="confirmacao.php?url=<?php echo $url_slug; ?>" method="POST">
                <input type="hidden" name="presente_id" value="<?php echo $presente_id; ?>">
                
                <label for="nome_completo">Seu Nome Completo:</label>
                <input type="text" id="nome_completo" name="nome_completo" placeholder="Digite seu nome..." required>
                
                <button type="submit" class="btn">Confirmar Presente e Presença</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>

<?php $conn->close(); ?>