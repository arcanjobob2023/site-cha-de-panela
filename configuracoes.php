<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

include 'db_connect.php';

$mensagem = '';
$noivo_id = $_SESSION['noivo_id'];

// Lógica para salvar as configurações
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cor_fundo = trim($_POST['cor_fundo']);
    $cor_fonte = trim($_POST['cor_fonte']);
    $cor_header_fundo = trim($_POST['cor_header_fundo']);
    $cor_header_fonte = trim($_POST['cor_header_fonte']);
    $header_transparente = isset($_POST['header_transparente']) ? 1 : 0;
    
    $imagem_fundo = '';
    if (!empty($_POST['imagem_predefinida'])) {
        $imagem_fundo = 'img/' . $_POST['imagem_predefinida'];
    } elseif (!empty($_POST['imagem_url'])) {
        $imagem_fundo = trim($_POST['imagem_url']);
    }

    $sql = "UPDATE noivos SET cor_fundo = ?, cor_fonte = ?, imagem_fundo = ?, cor_header_fundo = ?, cor_header_fonte = ?, header_transparente = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssii", $cor_fundo, $cor_fonte, $imagem_fundo, $cor_header_fundo, $cor_header_fonte, $header_transparente, $noivo_id);

    if ($stmt->execute()) {
        $mensagem = "Configurações salvas com sucesso!";
    } else {
        $mensagem = "Erro ao salvar as configurações: " . $conn->error;
    }
    $stmt->close();
}

// Lógica para carregar as configurações atuais
$sql = "SELECT cor_fundo, cor_fonte, imagem_fundo, cor_header_fundo, cor_header_fonte, header_transparente, url_slug FROM noivos WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $noivo_id);
$stmt->execute();
$result = $stmt->get_result();
$config = $result->fetch_assoc();
$stmt->close();

// Ler as imagens da pasta 'img'
$imagens_predefinidas = [];
if (is_dir('img')) {
    $arquivos = scandir('img');
    foreach ($arquivos as $arquivo) {
        if ($arquivo !== '.' && $arquivo !== '..' && is_file('img/' . $arquivo)) {
            $imagens_predefinidas[] = $arquivo;
        }
    }
}

// Monta o link exclusivo para exibição
$link_exclusivo = "http://localhost/cha_panela/lista-presentes.php?url=" . $config['url_slug'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações do Site</title>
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

        .config-list {
            list-style-type: none;
            padding: 0;
            margin: 20px 0;
        }
        .config-list li {
            margin-bottom: 25px;
        }
        .config-list label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .config-list p.descricao {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }
        .config-list input[type="color"], 
        .config-list input[type="url"],
        .config-list input[type="text"] {
            display: block;
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .config-list input[type="color"] {
            height: 40px;
            width: 100px;
            padding: 2px;
        }
        .input-group {
            display: flex;
            gap: 10px;
        }
        .input-group input, .input-group select, .input-group button {
            flex-grow: 1;
        }
        #link-exclusivo {
            flex-grow: 1;
        }
    </style>
</head>
<body>
    <header>
        <h1>Configurações do Site</h1>
        <p><a href="painel-noivos.php" class="btn">Voltar para o Painel</a></p>
    </header>
    <main class="container">
        <?php if ($mensagem): ?>
            <p style="color: green; font-weight: bold;"><?php echo $mensagem; ?></p>
        <?php endif; ?>
        
        <form action="configuracoes.php" method="POST">
            <ul class="config-list">
                <li>
                    <label for="link-exclusivo">Link Exclusivo para Convidados:</label>
                    <p class="descricao">Copie e compartilhe este link para que seus convidados possam acessar a lista.</p>
                    <div class="input-group">
                        <input type="text" id="link-exclusivo" value="<?php echo htmlspecialchars($link_exclusivo); ?>" readonly>
                        <button type="button" class="btn" onclick="copiarLink()">Copiar</button>
                    </div>
                </li>
                <li>
                    <label for="cor_header_fundo">Cor de Fundo da Barra Superior:</label>
                    <p class="descricao">Muda a cor da área do cabeçalho, onde o título e o botão "Sair" ficam.</p>
                    <input type="color" id="cor_header_fundo" name="cor_header_fundo" value="<?php echo htmlspecialchars($config['cor_header_fundo']); ?>">
                </li>
                <li>
                    <label>
                        <input type="checkbox" name="header_transparente" <?php echo $config['header_transparente'] ? 'checked' : ''; ?>>
                        Deixar a barra superior transparente?
                    </label>
                    <p class="descricao">A barra de cabeçalho ficará transparente, exibindo a imagem de fundo. Esta opção ignora a "Cor de Fundo da Barra Superior".</p>
                </li>
                <li>
                    <label for="cor_header_fonte">Cor da Fonte da Barra Superior:</label>
                    <p class="descricao">Muda a cor do texto na barra do cabeçalho, incluindo o título e o botão.</p>
                    <input type="color" id="cor_header_fonte" name="cor_header_fonte" value="<?php echo htmlspecialchars($config['cor_header_fonte']); ?>">
                </li>
                <li>
                    <label for="cor_fundo">Cor de Fundo da Área de Conteúdo:</label>
                    <p class="descricao">Muda a cor de fundo da caixa principal que contém o conteúdo da página.</p>
                    <input type="color" id="cor_fundo" name="cor_fundo" value="<?php echo htmlspecialchars($config['cor_fundo']); ?>">
                </li>
                <li>
                    <label for="cor_fonte">Cor da Fonte da Área de Conteúdo:</label>
                    <p class="descricao">Muda a cor do texto e dos títulos dentro da área de conteúdo.</p>
                    <input type="color" id="cor_fonte" name="cor_fonte" value="<?php echo htmlspecialchars($config['cor_fonte']); ?>">
                </li>
                <li>
                    <label for="imagem_fundo_origem">Imagem de Fundo:</label>
                    <p class="descricao">Escolha entre uma imagem pré-carregada ou uma URL externa.</p>
                    <div class="input-group">
                        <select id="imagem_predefinida" name="imagem_predefinida">
                            <option value="">-- Escolher Imagem Pré-carregada --</option>
                            <?php foreach ($imagens_predefinidas as $imagem): ?>
                                <option value="<?php echo htmlspecialchars($imagem); ?>" 
                                    <?php echo (basename($config['imagem_fundo']) == $imagem) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($imagem); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="url" id="imagem_url" name="imagem_url" placeholder="Ou insira uma URL externa aqui" value="<?php echo (!empty($config['imagem_fundo']) && strpos($config['imagem_fundo'], 'img/') === false) ? htmlspecialchars($config['imagem_fundo']) : ''; ?>">
                    </div>
                </li>
            </ul>
            
            <button type="submit" class="btn">Salvar Configurações</button>
        </form>
    </main>
    <script>
        function copiarLink() {
            const linkInput = document.getElementById('link-exclusivo');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999); // Para dispositivos móveis
            navigator.clipboard.writeText(linkInput.value)
                .then(() => {
                    alert("Link copiado para a área de transferência!");
                })
                .catch(err => {
                    alert("Erro ao copiar o link. Por favor, copie-o manualmente.");
                });
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>