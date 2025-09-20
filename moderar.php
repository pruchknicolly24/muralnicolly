<?php
include "conexao.php";

// Função para deletar imagem do Cloudinary
function deletarImagemCloudinary($public_id, $cloud_name, $api_key, $api_secret) {
    $timestamp = time();
    $string_to_sign = "public_id=$public_id&timestamp=$timestamp$api_secret";
    $signature = sha1($string_to_sign);

    $data = [
        'public_id' => $public_id,
        'timestamp' => $timestamp,
        'api_key' => $api_key,
        'signature' => $signature
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.cloudinary.com/v1_1/$cloud_name/image/destroy");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Excluir produto
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    $res = mysqli_query($conexao, "SELECT imagem_url FROM produtos WHERE id = $id");
    $dados = mysqli_fetch_assoc($res);

    if ($dados && !empty($dados['imagem_url'])) {
        $url = $dados['imagem_url'];
        $parts = explode("/", $url);
        $filename = end($parts);
        $public_id = pathinfo($filename, PATHINFO_FILENAME);
        deletarImagemCloudinary($public_id, $cloud_name, $api_key, $api_secret);
    }

    mysqli_query($conexao, "DELETE FROM produtos WHERE id = $id") or die("Erro ao excluir: " . mysqli_error($conexao));
    header("Location: moderar.php");
    exit;
}

// Editar produto
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nome = mysqli_real_escape_string($conexao, $_POST['nome']);
    $descricao = mysqli_real_escape_string($conexao, $_POST['descricao']);
    $preco = floatval($_POST['preco']);

    $update_sql = "UPDATE produtos SET nome='$nome', descricao='$descricao', preco=$preco WHERE id=$id";
    mysqli_query($conexao, $update_sql) or die("Erro ao atualizar: " . mysqli_error($conexao));
    header("Location: moderar.php");
    exit;
}

$editar_id = isset($_GET['editar']) ? intval($_GET['editar']) : 0;
$produtos = mysqli_query($conexao, "SELECT * FROM produtos ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8"/>
<title>Moderar Produtos</title>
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
    font-size: 13px;
  }

  #main {
    background: #fff0f6;
    border-radius: 15px;
    width: 900px;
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

  table {
    width: 100%;
    border-collapse: collapse;
    background: #fff0f6;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 6px 16px rgba(255, 77, 133, 0.15);
    font-size: 13px;
  }

  thead {
    background: #ff4d85;
    color: white;
  }

  thead th {
    padding: 10px 8px;
    font-weight: 600;
    text-align: left;
  }

  tbody tr {
    border-bottom: 1px solid #ffb3d9;
    transition: background-color 0.3s ease;
  }

  tbody tr:hover {
    background-color: #ffe6f0;
  }

  tbody td {
    padding: 8px 6px;
    color: #80004d;
    font-weight: 500;
    vertical-align: middle;
  }

  tbody td img {
    max-width: 80px;
    border-radius: 6px;
    box-shadow: 0 3px 8px rgba(255, 77, 133, 0.2);
  }

  .btn-excluir, .btn-editar, .btn-salvar, .btn-cancelar {
    background: #ff3366;
    color: white;
    border: none;
    padding: 6px 10px;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s ease;
    text-decoration: none;
    display: inline-block;
    margin: 1px;
    font-size: 12px;
  }

  .btn-editar { background: #ff66b2; }
  .btn-salvar { background: #00c853; }
  .btn-cancelar { background: #bdbdbd; color: #333; }

  .btn-excluir:hover { background: #b3003a; }
  .btn-editar:hover { background: #cc0052; }
  .btn-salvar:hover { background: #009624; }
  .btn-cancelar:hover { background: #9e9e9e; }

  input[type="text"], input[type="number"], textarea {
    width: 100%;
    padding: 5px;
    border-radius: 6px;
    border: 1px solid #ff99c2;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
    margin-bottom: 4px;
  }

  textarea { resize: vertical; }
</style>
</head>
<body>
<div id="main">
  <div id="header">
    <h1>Moderar Produtos</h1>
  </div>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Descrição</th>
        <th>Preço</th>
        <th>Imagem</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($res = mysqli_fetch_assoc($produtos)): ?>
        <tr>
          <td><?= $res['id'] ?></td>

          <?php if ($editar_id == $res['id']): ?>
            <form method="post" action="moderar.php">
              <input type="hidden" name="id" value="<?= $res['id'] ?>">
              <td><input type="text" name="nome" value="<?= htmlspecialchars($res['nome']) ?>" required></td>
              <td><textarea name="descricao" required><?= htmlspecialchars($res['descricao']) ?></textarea></td>
              <td><input type="number" step="0.01" name="preco" value="<?= $res['preco'] ?>" required></td>
              <td><img src="<?= htmlspecialchars($res['imagem_url']) ?>" alt=""></td>
              <td>
                <input type="submit" name="editar" value="Salvar" class="btn-salvar">
                <a href="moderar.php" class="btn-cancelar">Cancelar</a>
              </td>
            </form>
          <?php else: ?>
            <td><?= htmlspecialchars($res['nome']) ?></td>
            <td><?= nl2br(htmlspecialchars($res['descricao'])) ?></td>
            <td>R$ <?= number_format($res['preco'], 2, ',', '.') ?></td>
            <td><img src="<?= htmlspecialchars($res['imagem_url']) ?>" alt=""></td>
            <td>
              <a href="moderar.php?editar=<?= $res['id'] ?>" class="btn-editar">Editar</a>
              <a href="moderar.php?excluir=<?= $res['id'] ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto?')">Excluir</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>
