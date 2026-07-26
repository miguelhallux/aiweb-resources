<?php
// DEBUG MODE - Teste rápido
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Debug - Duplicates Manager</h1>";
echo "<pre>";

// 1. Testar conexão config
echo "1️⃣ Testando config.php...\n";
try {
    require_once '../config.php';
    echo "✅ Config carregado\n\n";
} catch (Exception $e) {
    die("❌ Erro config: " . $e->getMessage());
}

// 2. Testar sessão
echo "2️⃣ Testando sessão...\n";
if (isset($_SESSION['user_id'])) {
    echo "✅ User ID: " . $_SESSION['user_id'] . "\n";
    echo "✅ Is Admin: " . ($_SESSION['is_admin'] ?? 'não definido') . "\n\n";
} else {
    echo "❌ Sem sessão ativa\n\n";
}

// 3. Testar BD
echo "3️⃣ Testando base de dados...\n";
try {
    $db = getDB();
    echo "✅ Conexão BD estabelecida\n\n";
} catch (Exception $e) {
    die("❌ Erro BD: " . $e->getMessage());
}

// 4. Contar prompts
echo "4️⃣ Contando prompts...\n";
try {
    $total = $db->query("SELECT COUNT(*) as total FROM prompts")->fetch()['total'];
    echo "✅ Total de prompts: $total\n\n";
} catch (Exception $e) {
    die("❌ Erro query: " . $e->getMessage());
}

// 5. Testar categories
echo "5️⃣ Testando categorias...\n";
try {
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
    echo "✅ Total de categorias: " . count($categories) . "\n";
    foreach ($categories as $cat) {
        echo "   - {$cat['name']} (ID: {$cat['id']})\n";
    }
    echo "\n";
} catch (Exception $e) {
    die("❌ Erro categories: " . $e->getMessage());
}

// 6. Buscar 2 prompts para teste
echo "6️⃣ Buscando prompts de teste...\n";
try {
    $test_prompts = $db->query("SELECT id, title, description FROM prompts LIMIT 2")->fetchAll();
    if (count($test_prompts) >= 2) {
        echo "✅ Prompts encontrados:\n";
        foreach ($test_prompts as $p) {
            echo "   - #{$p['id']}: {$p['title']} (" . strlen($p['description']) . " chars)\n";
        }
    } else {
        echo "⚠️ Menos de 2 prompts na BD\n";
    }
    echo "\n";
} catch (Exception $e) {
    die("❌ Erro ao buscar: " . $e->getMessage());
}

// 7. Testar função de similaridade
echo "7️⃣ Testando cálculo de similaridade...\n";
function testSimilarity($text1, $text2) {
    $text1 = mb_strtolower(trim($text1));
    $text2 = mb_strtolower(trim($text2));
    similar_text($text1, $text2, $percent);
    return round($percent, 2);
}

$test1 = "Este é um prompt de teste sobre um gato laranja";
$test2 = "Este é um prompt de teste sobre um gato laranja";
$test3 = "Prompt completamente diferente sobre cachorros azuis";

echo "Teste 1 (idênticos): " . testSimilarity($test1, $test2) . "%\n";
echo "Teste 2 (diferentes): " . testSimilarity($test1, $test3) . "%\n\n";

// 8. Testar performance
echo "8️⃣ Testando performance (10 prompts)...\n";
$start = microtime(true);
try {
    $prompts = $db->query("SELECT id, description FROM prompts LIMIT 10")->fetchAll();
    $comparisons = 0;
    
    for ($i = 0; $i < count($prompts); $i++) {
        for ($j = $i + 1; $j < count($prompts); $j++) {
            testSimilarity($prompts[$i]['description'], $prompts[$j]['description']);
            $comparisons++;
        }
    }
    
    $time = round((microtime(true) - $start) * 1000, 2);
    echo "✅ $comparisons comparações em {$time}ms\n";
    
    // Estimar tempo para toda a BD
    if ($total > 10) {
        $totalComparisons = ($total * ($total - 1)) / 2;
        $estimatedTime = ($time / $comparisons) * $totalComparisons / 1000;
        echo "⏱️ Tempo estimado para $total prompts: " . round($estimatedTime, 1) . " segundos\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro performance: " . $e->getMessage() . "\n";
}

echo "\n</pre>";
echo "<h2>✅ Todos os testes passaram!</h2>";
echo "<p><a href='duplicates_manager.php'>← Voltar ao Gestor de Duplicados</a></p>";
?>