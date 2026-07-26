<?php
require_once '_load_config.php';
$db = getDB();

// Buscar 1 cartoon para testar
$stmt = $db->prepare("
    SELECT p.*, c.slug as category_slug
    FROM prompts p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE c.slug = 'cartoons' AND p.status = 'approved'
    LIMIT 1
");
$stmt->execute();
$prompt = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Images</title>
    <style>
        body { font-family: monospace; padding: 20px; }
        .test { border: 2px solid #000; padding: 20px; margin: 20px 0; }
        img { max-width: 300px; border: 1px solid red; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🔍 IMAGE DEBUG TEST</h1>
    
    <?php if ($prompt): ?>
        <div class="test">
            <h2>Prompt encontrado:</h2>
            <div class="info">
                <strong>ID:</strong> <?php echo $prompt['id']; ?><br>
                <strong>Title:</strong> <?php echo $prompt['title']; ?><br>
                <strong>Category Slug:</strong> <?php echo $prompt['category_slug']; ?><br>
                <strong>Image URL:</strong> <?php echo $prompt['image_url']; ?><br>
                <strong>Is Premium:</strong> <?php echo $prompt['is_premium']; ?><br>
            </div>
            
            <h3>TEST 1: URL da BD</h3>
            <img src="<?php echo $prompt['image_url']; ?>" alt="Test 1">
            <p>URL: <code><?php echo $prompt['image_url']; ?></code></p>
            
            <h3>TEST 2: Imagem de referência</h3>
            <img src="assets/images/cartoons/img_cartoons_reference.png" alt="Test 2">
            <p>URL: <code>assets/images/cartoons/img_cartoons_reference.png</code></p>
            
            <h3>TEST 3: Fallback logic</h3>
            <?php
            $imgSrc = $prompt['image_url'];
            if (empty($imgSrc)) {
                $imgSrc = 'assets/images/' . $prompt['category_slug'] . '/img_' . str_replace('-', '_', $prompt['category_slug']) . '_reference.png';
                echo '<p style="color:orange">⚠️ URL vazia, usando fallback</p>';
            } else {
                echo '<p style="color:green">✓ URL existe</p>';
            }
            ?>
            <img src="<?php echo $imgSrc; ?>" alt="Test 3" 
                 onerror="console.error('FAILED:', this.src); this.style.border='3px solid red';">
            <p>Final URL: <code><?php echo $imgSrc; ?></code></p>
            
            <h3>TEST 4: Verificar se ficheiro existe</h3>
            <?php
            $refPath = $_SERVER['DOCUMENT_ROOT'] . '/assets/images/cartoons/img_cartoons_reference.png';
            if (file_exists($refPath)) {
                echo '<p style="color:green">✓ Reference image EXISTS at: ' . $refPath . '</p>';
            } else {
                echo '<p style="color:red">✗ Reference image NOT FOUND at: ' . $refPath . '</p>';
                echo '<p>Document root: ' . $_SERVER['DOCUMENT_ROOT'] . '</p>';
            }
            ?>
        </div>
    <?php else: ?>
        <div class="test">
            <h2 style="color:red">❌ Nenhum prompt encontrado!</h2>
            <p>Verifica:</p>
            <ul>
                <li>Se tens prompts com status='approved'</li>
                <li>Se a categoria 'cartoons' existe</li>
                <li>Se os prompts têm category_id correto</li>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="test">
        <h2>📊 Database Info</h2>
        <?php
        $total = $db->query("SELECT COUNT(*) FROM prompts")->fetchColumn();
        $approved = $db->query("SELECT COUNT(*) FROM prompts WHERE status='approved'")->fetchColumn();
        $cartoons = $db->query("SELECT COUNT(*) FROM prompts p LEFT JOIN categories c ON p.category_id = c.id WHERE c.slug='cartoons' AND p.status='approved'")->fetchColumn();
        ?>
        <p>Total prompts: <?php echo $total; ?></p>
        <p>Approved prompts: <?php echo $approved; ?></p>
        <p>Approved cartoons: <?php echo $cartoons; ?></p>
    </div>
    
    <script>
    console.log('=== IMAGE TEST ===');
    document.querySelectorAll('img').forEach((img, i) => {
        console.log(`Image ${i+1}:`, img.src);
        img.addEventListener('load', () => console.log(`✓ Image ${i+1} loaded`));
        img.addEventListener('error', () => console.error(`✗ Image ${i+1} FAILED:`, img.src));
    });
    </script>
</body>
</html>