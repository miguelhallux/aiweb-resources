<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('Location: ../login.php?redirect=dashboard/export-csv');
    exit;
}

if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();

// Handle ChatGPT Adapter download
if (isset($_GET['action']) && $_GET['action'] === 'chatgpt_adapter') {
    $category = $_GET['category'] ?? 'logos';
    
    // Get category info
    $cat_stmt = $db->prepare("SELECT * FROM categories WHERE slug = ?");
    $cat_stmt->execute([$category]);
    $category_info = $cat_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$category_info) {
        die("Category not found");
    }
    
    // Get tags for this category
    $tags_stmt = $db->prepare("
        SELECT tag_type, GROUP_CONCAT(tag_value ORDER BY tag_value SEPARATOR ', ') as tag_values
        FROM tags
        WHERE category_id = ?
        GROUP BY tag_type
        ORDER BY tag_type
    ");
    $tags_stmt->execute([$category_info['id']]);
    $category_tags = $tags_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get 3 real examples from this category  
    $examples_stmt = $db->prepare("
        SELECT p.title, p.description, p.image_url, p.ai_model, p.is_premium,
               GROUP_CONCAT(DISTINCT CONCAT(t.tag_type, ':', t.tag_value) SEPARATOR '|') as all_tags
        FROM prompts p
        LEFT JOIN prompt_tags pt ON p.id = pt.prompt_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        WHERE p.category_id = ? AND p.status = 'approved'
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT 3
    ");
    $examples_stmt->execute([$category_info['id']]);
    $examples = $examples_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate markdown instructions - SET HEADERS FIRST!
    header('Content-Type: text/markdown; charset=utf-8');
    header('Content-Disposition: attachment; filename="ChatGPT_CSV_Adapter_' . $category . '_' . date('Ymd') . '.md"');
    
    // NO ob_start() - output directly
    echo "# 🔄 CSV Adapter for ChatGPT\n";
    echo "**Category:** {$category_info['icon']} {$category_info['name']} (`{$category_info['slug']}`)\n";
    echo "**Generated:** " . date('Y-m-d H:i:s') . "\n\n";
    echo "---\n\n";
    
    echo "## 🎯 Your Mission\n\n";
    echo "I have exported a CSV from Notion with {$category_info['name']} prompts. The Notion CSV has this structure:\n";
    echo "```\nName, Categoria, Prompt\n```\n\n";
    echo "I need you to **convert it** to match my website's import format.\n\n";
    echo "---\n\n";
    
    echo "## 📋 Required CSV Structure (EXACT)\n\n";
    echo "```csv\ntitle,description,category_slug,image_url,ai_model,tags,is_premium,status\n```\n\n";
    
    echo "### Column Mapping:\n\n";
    echo "| Notion Column | → | My Website Column | Rule |\n";
    echo "|--------------|---|------------------|------|\n";
    echo "| **Name** | → | **title** | Use as-is |\n";
    echo "| **Prompt** | → | **description** | Use as-is |\n";
    echo "| **Categoria** | → | *(ignore)* | Not needed |\n";
    echo "| *(new)* | → | **category_slug** | ALWAYS use `{$category_info['slug']}` |\n";
    echo "| *(new)* | → | **image_url** | Use `https://via.placeholder.com/800x600` |\n";
    echo "| *(new)* | → | **ai_model** | Leave empty or use `midjourney` if relevant |\n";
    echo "| *(new)* | → | **tags** | Convert Categoria to tags (see below) |\n";
    echo "| *(new)* | → | **is_premium** | Always `0` |\n";
    echo "| *(new)* | → | **status** | Always `approved` |\n\n";
    echo "---\n\n";
    
    echo "## 🏷️ Available Tags for {$category_info['name']}\n\n";
    if ($category_tags) {
        foreach ($category_tags as $tag_group) {
            echo "**" . ucfirst(str_replace('_', ' ', $tag_group['tag_type'])) . ":**\n";
            echo "```\n{$tag_group['tag_values']}\n```\n\n";
        }
        
        echo "### Tag Conversion Examples:\n\n";
        echo "**Notion Categoria** → **My Tags Format**\n\n";
        echo "- `Minimalista & Vetorial` → `design_style:minimalist|format:vector`\n";
        echo "- `3D & CGI Trendy` → `design_style:3d-render|style_trend:modern`\n";
        echo "- `Luxo` → `mood_tone:elegant|target_audience:luxury`\n";
        echo "- `Tech/Startup` → `usage:tech-startup|design_style:modern`\n\n";
        echo "**IMPORTANT:** Match tags to available options above. If Notion category doesn't match exactly, pick the closest available tags.\n\n";
    } else {
        echo "*No specific tags defined for this category - leave tags column empty*\n\n";
    }
    
    echo "---\n\n";
    echo "## ✅ Real Examples from My Database\n\n";
    if ($examples) {
        foreach ($examples as $i => $ex) {
            echo "### Example " . ($i + 1) . ":\n\n";
            echo "**Input (like your Notion):**\n```\n";
            echo "Name: " . substr($ex['title'], 0, 60) . "...\n";
            echo "Prompt: " . substr($ex['description'], 0, 100) . "...\n```\n\n";
            
            echo "**Output (what I need):**\n```csv\n";
            echo "title,description,category_slug,image_url,ai_model,tags,is_premium,status\n";
            
            $title = str_replace('"', '""', $ex['title']);
            $desc = str_replace('"', '""', substr($ex['description'], 0, 200)) . '...';
            $tags = $ex['all_tags'] ?? '';
            $premium = $ex['is_premium'] ? '1' : '0';
            
            echo "\"{$title}\",\"{$desc}\",\"{$category_info['slug']}\",\"{$ex['image_url']}\",\"\",\"{$tags}\",\"{$premium}\",\"approved\"\n";
            echo "```\n\n";
        }
    }
    
    echo "---\n\n";
    echo "## 🔧 Step-by-Step Conversion Process\n\n";
    echo "When I paste my Notion CSV:\n\n";
    echo "### Step 1: Parse Notion CSV\n";
    echo "- Read columns: `Name`, `Categoria`, `Prompt`\n\n";
    echo "### Step 2: Convert Tags\n";
    echo "- Look at `Categoria` column value\n";
    echo "- Match to available tags listed above\n";
    echo "- Format as: `tag_type:value|tag_type:value`\n";
    echo "- Example: \"Minimalista & Vetorial\" → `design_style:minimalist|format:vector`\n\n";
    echo "### Step 3: Set Fixed Values\n";
    echo "- `category_slug`: **{$category_info['slug']}** (for ALL rows)\n";
    echo "- `image_url`: `https://via.placeholder.com/800x600`\n";
    echo "- `ai_model`: empty or `midjourney`\n";
    echo "- `is_premium`: `0`\n";
    echo "- `status`: `approved`\n\n";
    echo "### Step 4: Build CSV\n";
    echo "- Header: `title,description,category_slug,image_url,ai_model,tags,is_premium,status`\n";
    echo "- Data rows: properly escape quotes (use `\"\"` inside quoted fields)\n";
    echo "- One prompt per line\n\n";
    echo "---\n\n";
    
    echo "## 📤 Output Format Rules\n\n";
    echo "✅ **DO:**\n";
    echo "- Start with header row\n";
    echo "- Wrap text fields in quotes: `\"text here\"`\n";
    echo "- Escape internal quotes: `\"He said \"\"hello\"\"\"`\n";
    echo "- Use proper tag format: `type:value|type:value`\n";
    echo "- Set category_slug to `{$category_info['slug']}` for ALL rows\n\n";
    echo "❌ **DON'T:**\n";
    echo "- Add extra text or explanations\n";
    echo "- Include Notion's \"Categoria\" column\n";
    echo "- Use wrong category slugs\n";
    echo "- Forget to escape quotes\n";
    echo "- Add empty rows\n\n";
    echo "---\n\n";
    
    echo "## 🎯 What I Need From You\n\n";
    echo "1. I'll paste my Notion CSV below\n";
    echo "2. You convert it following the rules above\n";
    echo "3. Output ONLY the clean CSV\n";
    echo "4. No explanations, just the data\n";
    echo "5. Ready to save as .csv and import\n\n";
    echo "---\n\n";
    
    echo "## 🚀 Example Conversion\n\n";
    echo "**My Notion CSV:**\n```csv\n";
    echo "Name,Categoria,Prompt\n";
    echo "Geométrico Tech,Minimalista & Vetorial,\"[REF], Create minimalist logo...\"\n";
    echo "Chrome Luxo,3D & CGI Trendy,\"[REF], Create chrome metal logo...\"\n";
    echo "```\n\n";
    echo "**Your Output:**\n```csv\n";
    echo "title,description,category_slug,image_url,ai_model,tags,is_premium,status\n";
    echo "\"Geométrico Tech\",\"[REF], Create minimalist logo...\",\"{$category_info['slug']}\",\"https://via.placeholder.com/800x600\",\"\",\"design_style:minimalist|format:vector\",\"0\",\"approved\"\n";
    echo "\"Chrome Luxo\",\"[REF], Create chrome metal logo...\",\"{$category_info['slug']}\",\"https://via.placeholder.com/800x600\",\"\",\"design_style:3d-render|material:chrome\",\"0\",\"approved\"\n";
    echo "```\n\n";
    echo "---\n\n";
    
    echo "## 📥 Ready! Paste Your Notion CSV Below:\n\n";
    echo "*(I will paste my CSV here and you'll convert it)*\n";
    
    exit;
}

// Original export functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export'])) {
    $category = $_POST['category'] ?? 'all';
    $status = $_POST['status'] ?? 'all';
    $export_type = $_POST['export_type'] ?? 'full';
    
    // Build query with NEW tag system
    $where = [];
    $params = [];
    
    if ($category !== 'all') {
        $where[] = "c.slug = ?";
        $params[] = $category;
    }
    
    if ($status !== 'all') {
        $where[] = "p.status = ?";
        $params[] = $status;
    }
    
    $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $query = "
        SELECT p.*, 
               c.name as category_name, 
               c.slug as category_slug, 
               u.username,
               GROUP_CONCAT(DISTINCT CONCAT(t.tag_type, ':', t.tag_value) SEPARATOR '|') as all_tags
        FROM prompts p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN prompt_tags pt ON p.id = pt.prompt_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        $where_sql
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate CSV
    $filename = 'prompts_export_' . date('Y-m-d_His') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // BOM for Excel UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers based on export type
    if ($export_type === 'notion') {
        // Notion-optimized format
        fputcsv($output, [
            'Title',
            'Image',
            'Description',
            'Category',
            'AI Model',
            'Tags',
            'Status',
            'Likes',
            'Views',
            'Premium',
            'Created',
            'Author'
        ]);
        
        foreach ($prompts as $p) {
            // Parse tags from new system
            $tags_display = [];
            if (!empty($p['all_tags'])) {
                $tag_pairs = explode('|', $p['all_tags']);
                foreach ($tag_pairs as $pair) {
                    list($type, $value) = explode(':', $pair, 2);
                    $tags_display[] = $value;
                }
            }
            
            fputcsv($output, [
                $p['title'],
                $p['image_url'],
                $p['description'],
                $p['category_name'],
                $p['ai_model'] ?? '',
                implode(', ', $tags_display),
                ucfirst($p['status']),
                $p['likes_count'],
                $p['views_count'],
                $p['is_premium'] ? 'Yes' : 'No',
                date('Y-m-d', strtotime($p['created_at'])),
                $p['username']
            ]);
        }
    } else {
        // Full export with NEW tag structure
        fputcsv($output, [
            'id',
            'title',
            'description',
            'category_slug',
            'image_url',
            'ai_model',
            'is_premium',
            'tags',
            'status',
            'likes_count',
            'views_count',
            'created_at',
            'username'
        ]);
        
        foreach ($prompts as $p) {
            $tags_export = $p['all_tags'] ?? '';
            
            fputcsv($output, [
                $p['id'],
                $p['title'],
                $p['description'],
                $p['category_slug'],
                $p['image_url'],
                $p['ai_model'] ?? '',
                $p['is_premium'] ? '1' : '0',
                $tags_export,
                $p['status'],
                $p['likes_count'],
                $p['views_count'],
                $p['created_at'],
                $p['username']
            ]);
        }
    }
    
    fclose($output);
    exit;
}

// Get categories
$categories = $db->query("SELECT id, name, slug, icon FROM categories WHERE is_active = 1 ORDER BY display_order")->fetchAll();

// Get stats
$total_prompts = $db->query("SELECT COUNT(*) FROM prompts")->fetchColumn();
$approved_prompts = $db->query("SELECT COUNT(*) FROM prompts WHERE status = 'approved'")->fetchColumn();
$pending_prompts = $db->query("SELECT COUNT(*) FROM prompts WHERE status = 'pending'")->fetchColumn();

$pageTitle = 'Export CSV - Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .export-card {
            background: white;
            border-radius: 16px;
            padding: 32px;
            border: 1px solid #e0e8f0;
            margin-bottom: 24px;
        }
        
        .export-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .export-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }
        
        .export-info h2 {
            font-size: 24px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .export-info p {
            color: #64748b;
            font-size: 14px;
        }
        
        .tabs-container {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            border-bottom: 2px solid #e0e8f0;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-size: 15px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: -2px;
        }
        
        .tab-btn:hover {
            color: #0b1220;
        }
        
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .adapter-section {
            background: linear-gradient(135deg, #667eea15, #764ba215);
            border: 2px solid #667eea;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .adapter-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }
        
        .adapter-icon {
            font-size: 48px;
        }
        
        .adapter-title {
            font-size: 20px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .adapter-desc {
            font-size: 14px;
            color: #64748b;
        }
        
        .category-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .category-card {
            background: white;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .category-card:hover {
            border-color: #667eea;
            background: #f7fafc;
            transform: translateY(-2px);
        }
        
        .category-card-icon {
            font-size: 32px;
        }
        
        .category-card-info {
            flex: 1;
        }
        
        .category-card-name {
            font-size: 16px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 2px;
        }
        
        .category-card-slug {
            font-size: 12px;
            color: #64748b;
            font-family: 'Courier New', monospace;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 650;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .select-wrapper {
            position: relative;
        }
        
        .select-wrapper::after {
            content: '▼';
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            font-size: 12px;
            color: #64748b;
        }
        
        .form-group select {
            width: 100%;
            padding: 14px 40px 14px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            background: white;
            appearance: none;
            color: #0b1220;
            transition: all 0.2s;
        }
        
        .form-group select:hover {
            border-color: #cbd5e1;
            background: #f7fafc;
        }
        
        .form-group select:focus {
            outline: none;
            border-color: #0b1220;
            box-shadow: 0 0 0 3px rgba(11, 18, 32, 0.1);
        }
        
        .export-type-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .export-type-option {
            position: relative;
        }
        
        .export-type-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .export-type-label {
            display: block;
            padding: 20px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .export-type-option input:checked + .export-type-label {
            border-color: #0b1220;
            background: #f7fafc;
        }
        
        .export-type-title {
            font-size: 16px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .export-type-desc {
            font-size: 13px;
            color: #64748b;
        }
        
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .stat-mini {
            background: #f7fafc;
            padding: 16px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-mini-value {
            font-size: 28px;
            font-weight: 800;
            color: #0b1220;
        }
        
        .stat-mini-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin-top: 4px;
        }
        
        .btn-export {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 9999px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
        }
        
        .info-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 16px;
            margin-top: 24px;
        }
        
        .info-box h4 {
            font-size: 14px;
            font-weight: 700;
            color: #0369a1;
            margin-bottom: 8px;
        }
        
        .info-box ul {
            margin: 0;
            padding-left: 20px;
            color: #0c4a6e;
            font-size: 13px;
        }
        
        .info-box li {
            margin-bottom: 4px;
        }
        
        .workflow-steps {
            display: grid;
            gap: 16px;
            margin-top: 20px;
        }
        
        .workflow-step {
            display: flex;
            gap: 16px;
            align-items: start;
        }
        
        .step-number {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-title {
            font-size: 15px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .step-desc {
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <?php 
    $pending_count = $db->query("SELECT COUNT(*) FROM prompts WHERE status = 'pending'")->fetchColumn();
    include 'sidebar.php'; 
    ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>Export & Import CSV</h1>
            <a href="index.php" class="btn-primary">← Back to Dashboard</a>
        </div>
        
        <div class="tabs-container">
            <button class="tab-btn active" onclick="switchTab('export')">📥 Export</button>
            <button class="tab-btn" onclick="switchTab('adapter')">🔄 Notion Adapter</button>
        </div>
        
        <!-- TAB 1: EXPORT -->
        <div id="tab-export" class="tab-content active">
            <div class="export-card">
                <div class="export-header">
                    <div class="export-icon">📥</div>
                    <div class="export-info">
                        <h2>Export Prompts to CSV</h2>
                        <p>Download your prompts data in CSV format for backup or external use</p>
                    </div>
                </div>
                
                <div class="stats-mini">
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?php echo number_format($total_prompts); ?></div>
                        <div class="stat-mini-label">Total Prompts</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?php echo number_format($approved_prompts); ?></div>
                        <div class="stat-mini-label">Approved</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?php echo number_format($pending_prompts); ?></div>
                        <div class="stat-mini-label">Pending</div>
                    </div>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="export" value="1">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>📁 Category</label>
                            <div class="select-wrapper">
                                <select name="category">
                                    <option value="all">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['slug']; ?>"><?php echo $cat['icon'] . ' ' . $cat['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>📊 Status</label>
                            <div class="select-wrapper">
                                <select name="status">
                                    <option value="all">All Status</option>
                                    <option value="approved">✓ Approved</option>
                                    <option value="pending">⏳ Pending</option>
                                    <option value="rejected">✗ Rejected</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Export Format</label>
                        <div class="export-type-selector">
                            <div class="export-type-option">
                                <input type="radio" name="export_type" value="notion" id="type-notion" checked>
                                <label for="type-notion" class="export-type-label">
                                    <div class="export-type-title">📋 Notion / Google Sheets</div>
                                    <div class="export-type-desc">Clean format with tags as readable text</div>
                                </label>
                            </div>
                            
                            <div class="export-type-option">
                                <input type="radio" name="export_type" value="full" id="type-full">
                                <label for="type-full" class="export-type-label">
                                    <div class="export-type-title">💾 Full Database Export</div>
                                    <div class="export-type-desc">Complete data with structured tags for re-import</div>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-export">
                        📥 Download CSV Export
                    </button>
                </form>
                
                <div class="info-box">
                    <h4>💡 About Image URLs</h4>
                    <ul>
                        <li><strong>Notion:</strong> Paste the CSV and images will appear automatically in Image columns!</li>
                        <li><strong>Google Sheets:</strong> Use <code>=IMAGE(B2)</code> formula to display images from URL column</li>
                        <li><strong>Excel:</strong> Images URLs are clickable links</li>
                        <li><strong>Airtable:</strong> Images display automatically in Attachment fields</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- TAB 2: NOTION ADAPTER -->
        <div id="tab-adapter" class="tab-content">
            <div class="export-card">
                <div class="adapter-section">
                    <div class="adapter-header">
                        <div class="adapter-icon">🔄</div>
                        <div>
                            <div class="adapter-title">Notion CSV Adapter for ChatGPT</div>
                            <div class="adapter-desc">Convert your Notion prompts to the correct import format</div>
                        </div>
                    </div>
                    
                    <div class="workflow-steps">
                        <div class="workflow-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <div class="step-title">Choose Category</div>
                                <div class="step-desc">Select the category you're importing prompts for</div>
                            </div>
                        </div>
                        
                        <div class="workflow-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <div class="step-title">Download Adapter Instructions</div>
                                <div class="step-desc">Get customized instructions with available tags and examples</div>
                            </div>
                        </div>
                        
                        <div class="workflow-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <div class="step-title">Paste to ChatGPT</div>
                                <div class="step-desc">Give ChatGPT the instructions + your Notion CSV</div>
                            </div>
                        </div>
                        
                        <div class="workflow-step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <div class="step-title">Import Result</div>
                                <div class="step-desc">Use the adapted CSV in your import-csv page</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h3 style="font-size: 18px; font-weight: 700; color: #0b1220; margin-bottom: 16px;">
                    Select Category to Adapt:
                </h3>
                
                <div class="category-selector">
                    <?php foreach ($categories as $cat): ?>
                        <a href="?action=chatgpt_adapter&category=<?php echo $cat['slug']; ?>" class="category-card">
                            <div class="category-card-icon"><?php echo $cat['icon']; ?></div>
                            <div class="category-card-info">
                                <div class="category-card-name"><?php echo $cat['name']; ?></div>
                                <div class="category-card-slug"><?php echo $cat['slug']; ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <div class="info-box">
                    <h4>🎯 How It Works</h4>
                    <ul>
                        <li>Click a category above to download customized ChatGPT instructions</li>
                        <li>The instructions include available tags, real examples, and exact CSV format</li>
                        <li>ChatGPT will convert your Notion CSV to match your website's structure</li>
                        <li>No manual work needed - ChatGPT handles all the mapping and formatting</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function switchTab(tab) {
            // Remove active from all tabs
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            // Add active to clicked tab
            event.target.classList.add('active');
            document.getElementById('tab-' + tab).classList.add('active');
        }
    </script>
</body>
</html>