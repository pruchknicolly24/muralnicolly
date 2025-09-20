<?php
include "conexao.php"; // conexão + variáveis Cloudinary

if (isset($_POST['cadastra'])) {
    $nome = mysqli_real_escape_string($conexao, $_POST['nome']);
    $descricao = mysqli_real_escape_string($conexao, $_POST['descricao']);
    $preco = floatval($_POST['preco']);
    $imagem_url = "";

    // Upload para Cloudinary
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] == 0) {
        $cfile = new CURLFile($_FILES['imagem']['tmp_name'], $_FILES['imagem']['type'], $_FILES['imagem']['name']);

        $timestamp = time();
        $string_to_sign = "timestamp=$timestamp$api_secret";
        $signature = sha1($string_to_sign);

        $data = [
            'file' => $cfile,
            'timestamp' => $timestamp,
            'api_key' => $api_key,
            'signature' => $signature
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.cloudinary.com/v1_1/$cloud_name/image/upload");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        if (isset($result['secure_url'])) {
            $imagem_url = $result['secure_url'];
        } else {
            die("Erro no upload da imagem.");
        }
    }

    if ($imagem_url != "") {
        $sql = "INSERT INTO produtos (nome, descricao, preco, imagem_url) VALUES ('$nome', '$descricao', $preco, '$imagem_url')";
        mysqli_query($conexao, $sql) or die("Erro ao inserir: " . mysqli_error($conexao));
    }

    header("Location: mural.php");
    exit;
}

$produtos = mysqli_query($conexao, "SELECT * FROM produtos ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Mural de Produtos</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ff87ab, #ff4d85);
            margin: 0;
            min-height: 100vh;
            padding: 30px 15px;
            color: #3d003d;
            display: flex;
            justify-content: center;
            font-size: 14px;
        }

        #main {
            background: #fff0f6;
            border-radius: 15px;
            width: 700px;
            box-shadow: 0 6px 18px rgba(255, 77, 133, 0.3);
            padding: 25px 30px;
        }

        #header {
            text-align: center;
            margin-bottom: 25px;
        }

        #header h1 {
            font-weight: 700;
            font-size: 2rem;
            color: #b30059;
            text-shadow: 1px 1px 4px #ffb3d9;
        }

        #formulario_mural {
            text-align: center;
            background: #ffd9ec;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 0 6px #ff99cc;
        }

        #formulario_mural label {
            display: block;
            margin: 10px 0 5px;
            font-weight: 600;
            color: #80004d;
        }

        #formulario_mural input[type="text"],
        #formulario_mural input[type="number"],
        #formulario_mural textarea {
            width: 150px;
            padding: 6px;
            border-radius: 6px;
            border: 1px solid #ff66b2;
            background: #fff0f6;
            color: #660033;
            margin-bottom: 5px;
        }

        #formulario_mural textarea {
            width: 140px;
            height: 80px;
        }

        #formulario_mural input[type="file"] {
            width: 150px;
            padding: 6px;
            border-radius: 6px;
            border: 1px solid #ff66b2;
            background: #fff0f6;
            color: transparent; /* Oculta o nome do arquivo */
            position: relative;
            cursor: pointer;
            margin-bottom: 5px;
        }

        #formulario_mural input[type="file"]::file-selector-button {
            color: white;
            background: #ff66b2;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        #formulario_mural input[type="file"]::file-selector-button:hover {
            background: #cc0052;
        }

        #formulario_mural .btn {
            margin-top: 10px;
            background: #ff66b2;
            border: none;
            color: white;
            padding: 8px 16px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 14px;
        }

        #formulario_mural .btn:hover {
            background: #cc0052;
        }

        .produtos-container {
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: flex-start;
        }

        .produto {
            background: #fff0f6;
            border-radius: 12px;
            box-shadow: 0 6px 16px rgba(255, 77, 133, 0.15);
            width: 220px;
            padding: 12px;
            display: flex;
            gap: 12px;
            color: #80004d;
            font-weight: 500;
        }

        .produto img {
            width: 75px;
            height: 75px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 3px 8px rgba(255, 77, 133, 0.2);
        }

        .produto-content p {
            margin: 3px 0;
            font-size: 12px;
        }

        .produto-content strong {
            font-weight: 600;
        }

        #footer {
            margin-top: 40px;
            text-align: center;
            font-size: 0.9rem;
            color: #b30059;
        }
    </style>
</head>
<body>
<div id="main">
    <div id="header">
        <h1>Mural de Produtos</h1>
    </div>

    <div id="formulario_mural">
        <form id="mural" method="post" enctype="multipart/form-data">
            <label>Nome do produto:</label>
            <input type="text" name="nome" required>

            <label>Descrição:</label>
            <textarea name="descricao" required></textarea>

            <label>Preço:</label>
            <input type="number" step="0.01" name="preco" required>

            <label>Imagem:</label>
            <input type="file" name="imagem" accept="image/*" required>

            <input type="submit" value="Cadastrar Produto" name="cadastra" class="btn">
        </form>
    </div>

    <div class="produtos-container">
        <?php while ($res = mysqli_fetch_assoc($produtos)): ?>
            <div class="produto">
                <img src="<?= htmlspecialchars($res['imagem_url']) ?>" alt="<?= htmlspecialchars($res['nome']) ?>">
                <div class="produto-content">
                    <p><strong>ID:</strong> <?= $res['id'] ?></p>
                    <p><strong>Nome:</strong> <?= htmlspecialchars($res['nome']) ?></p>
                    <p><strong>Preço:</strong> R$ <?= number_format($res['preco'], 2, ',', '.') ?></p>
                    <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($res['descricao'])) ?></p>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <div id="footer">
        <p>&copy; Mural de Produtos</p>
    </div>
</div>
</body>
</html>
