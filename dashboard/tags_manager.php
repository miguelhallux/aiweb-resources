<?php
// dashboard/tags_manager.php
include 'includes/sidebar.php';
include '../includes/db_connection.php';

// Buscar categorias existentes
default:
$categories = [];
$sql = "SELECT id, name FROM categories ORDER BY name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Buscar tags globais
default:
$global_tags = [];
$sql = "SELECT id, name FROM tags WHERE category_id IS NULL ORDER BY name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $global_tags[] = $row;
    }
}

// Buscar tags por categoria
default:
$category_tags = [];
$sql = "SELECT t.id, t.name, t.category_id, c.name as category_name FROM tags t LEFT JOIN categories c ON t.category_id = c.id WHERE t.category_id IS NOT NULL ORDER BY c.name, t.name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $category_tags[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tags Manager</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <?php include 'includes/sidebar.php'; ?>
    <div class="dashboard-content">
        <h1>Tags Manager</h1>
        <section>
            <h2>Criar Tag Global</h2>
            <form action="tags_manager.php" method="post">
                <input type="text" name="global_tag_name" placeholder="Nome da tag" required>
                <button type="submit" name="create_global_tag">Criar Tag Global</button>
            </form>
            <ul>
                <?php foreach ($global_tags as $tag): ?>
                    <li><?= htmlspecialchars($tag['name']) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section>
            <h2>Criar Tag para Categoria</h2>
            <form action="tags_manager.php" method="post">
                <input type="text" name="category_tag_name" placeholder="Nome da tag" required>
                <select name="category_id" required>
                    <option value="">Selecione a categoria</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="create_category_tag">Criar Tag para Categoria</button>
            </form>
            <ul>
                <?php foreach ($category_tags as $tag): ?>
                    <li><?= htmlspecialchars($tag['name']) ?> <span style="color: #888;">(<?= htmlspecialchars($tag['category_name']) ?>)</span></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>
</body>
</html>
<?php
// Processar criação de tags
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_global_tag']) && !empty($_POST['global_tag_name'])) {
        $name = $conn->real_escape_string($_POST['global_tag_name']);
        $conn->query("INSERT INTO tags (name, category_id) VALUES ('$name', NULL)");
        header('Location: tags_manager.php');
        exit;
    }
    if (isset($_POST['create_category_tag']) && !empty($_POST['category_tag_name']) && !empty($_POST['category_id'])) {
        $name = $conn->real_escape_string($_POST['category_tag_name']);
        $cat_id = intval($_POST['category_id']);
        $conn->query("INSERT INTO tags (name, category_id) VALUES ('$name', $cat_id)");
        header('Location: tags_manager.php');
        exit;
    }
}
?>
