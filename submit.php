<?php 
require_once '_load_config.php';
$page = 'submit'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Your Prompt | Aiweb.pt</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;850&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .submit-page {
            padding: 60px 0 80px;
            background: #f7fafc;
            min-height: 100vh;
        }
        
        .submit-header {
            text-align: center;
            margin-bottom: 48px;
        }
        
        .submit-tag {
            display: inline-block;
            background: rgba(11, 18, 32, 0.08);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 16px;
        }
        
        .submit-title {
            font-size: 40px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 12px;
            color: #0b1220;
        }
        
        .submit-subtitle {
            font-size: 18px;
            color: #64748b;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .submit-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 28px;
        }
        
        .submit-form-wrapper {
            background: white;
            border-radius: 24px;
            padding: 48px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
        }
        
        /* Tabs */
        .submit-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 40px;
        }
        
        .tab-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 9999px;
            font-size: 14px;
            font-weight: 650;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #f7fafc;
            color: #64748b;
        }
        
        .tab-btn.active {
            background: #0b1220;
            color: white;
        }
        
        .tab-btn:hover:not(.active) {
            background: #e2e8f0;
        }
        
        /* Form Layout */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }
        
        .form-column {
            display: flex;
            flex-direction: column;
            gap: 28px;
        }
        
        /* Dynamic Tags - Full Width */
        #dynamic-tags-container {
            grid-column: 1 / -1; /* Ocupa as 2 colunas */
            display: flex;
            flex-direction: column;
            gap: 28px;
        }
        
        /* Form Groups */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #64748b;
        }
        
        .form-label.required::after {
            content: ' *';
            color: #ef4444;
        }
        
        /* Upload Area with Preview */
        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            background: #f7fafc;
            padding: 60px 32px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            min-height: 300px;
        }
        
        .upload-area:hover:not(.has-file) {
            border-color: #94a3b8;
            background: #f1f5f9;
        }
        
        .upload-area.dragover {
            border-color: #10b981;
            background: #ecfdf5;
            border-width: 3px;
        }
        
        .upload-area.has-file {
            padding: 0;
            border-color: #10b981;
            background: #fff;
            border-style: solid;
        }
        
        .upload-area input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
        }
        
        /* Upload Content (placeholder) */
        .upload-content {
            position: relative;
            z-index: 1;
            pointer-events: none;
        }
        
        .upload-area.has-file .upload-content {
            display: none;
        }
        
        .upload-icon {
            font-size: 32px;
            margin-bottom: 16px;
        }
        
        .upload-text {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 8px;
        }
        
        .upload-formats {
            font-size: 12px;
            color: #94a3b8;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        /* Image Preview */
        .image-preview {
            display: none;
            position: relative;
            width: 100%;
            height: 100%;
            min-height: 300px;
        }
        
        .upload-area.has-file .image-preview {
            display: block;
        }
        
        .preview-image {
            width: 100%;
            height: 100%;
            max-height: 400px;
            object-fit: contain;
            border-radius: 14px;
        }
        
        .preview-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 0 0 14px 14px;
        }
        
        .preview-info {
            color: white;
        }
        
        .preview-filename {
            font-size: 14px;
            font-weight: 650;
            margin-bottom: 4px;
        }
        
        .preview-size {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .preview-remove {
            background: rgba(239, 68, 68, 0.9);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 650;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 10;
            pointer-events: auto;
        }
        
        .preview-remove:hover {
            background: #ef4444;
            transform: scale(1.05);
        }
        
        .upload-success-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: #10b981;
            color: white;
            padding: 8px 16px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            z-index: 5;
        }
        
        /* Inputs */
        .form-input,
        .form-textarea {
            padding: 14px 16px;
            border: 1px solid #e0e8f0;
            border-radius: 12px;
            font-size: 15px;
            color: #0b1220;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        
        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #0b1220;
            box-shadow: 0 0 0 3px rgba(11, 18, 32, 0.08);
        }
        
        .form-input::placeholder,
        .form-textarea::placeholder {
            color: #cbd5e1;
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 140px;
        }
        
        .char-count {
            text-align: right;
            font-size: 12px;
            color: #94a3b8;
            margin-top: -4px;
        }
        
        /* Checkbox Label */
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Checkboxes Verdes */
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
            margin-top: 12px;
        }
        
        /* Checkbox Card */
        .checkbox-card {
            position: relative;
            background: #f7fafc;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            cursor: pointer;
            transition: all 0.2s;
            min-height: 48px;
            display: flex;
            align-items: center;
        }
        
        .checkbox-card:hover {
            background: #fff;
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }
        
        .checkbox-card.selected {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            border-color: #10b981;
            color: #fff;
            box-shadow: 0 2px 10px rgba(16, 185, 129, 0.2);
        }
        
        .checkbox-card input[type="checkbox"] {
            position: absolute !important;
            opacity: 0 !important;
            pointer-events: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        
        .checkbox-text {
            flex: 1;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            transition: color 0.2s;
            padding-right: 30px;
        }
        
        .checkbox-card.selected .checkbox-text {
            color: #fff;
        }
        
        .checkbox-check {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%) scale(0);
            width: 20px;
            height: 20px;
            background: #fff;
            color: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            opacity: 0;
            transition: all 0.2s;
        }
        
        .checkbox-card.selected .checkbox-check {
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }
        
        /* Info Icon - Canto Superior Direito ABSOLUTO */
        .info-icon {
            position: absolute;
            top: 4px;
            right: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            background: rgba(100, 116, 139, 0.12);
            color: #94a3b8;
            border-radius: 50%;
            font-size: 10px;
            font-weight: 700;
            cursor: help;
            transition: all 0.2s;
            z-index: 10;
            line-height: 1;
        }
        
        .info-icon:hover {
            background: #64748b;
            color: white;
            transform: scale(1.15);
        }
        
        .checkbox-card.selected .info-icon {
            background: rgba(255, 255, 255, 0.25);
            color: white;
        }
        
        .checkbox-card.selected .info-icon:hover {
            background: white;
            color: #10b981;
            transform: scale(1.15);
        }
        
        .checkbox-card:hover {
            background: #fff;
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }
        
        .checkbox-card.selected {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            border-color: #10b981;
            color: #fff;
            box-shadow: 0 2px 10px rgba(16, 185, 129, 0.2);
        }
        
        .checkbox-card input[type="checkbox"] {
            position: absolute !important;
            opacity: 0 !important;
            pointer-events: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        
        .checkbox-text {
            flex: 1;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            transition: color 0.2s;
        }
        
        .checkbox-card.selected .checkbox-text {
            color: #fff;
        }
        
        .checkbox-check {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%) scale(0);
            width: 20px;
            height: 20px;
            background: #fff;
            color: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            opacity: 0;
            transition: all 0.2s;
        }
        
        .checkbox-card.selected .checkbox-check {
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }
        
        /* Tooltip */
        .tooltip-text {
            visibility: hidden;
            position: absolute;
            bottom: calc(100% + 8px);
            right: 0;
            background: #0b1220;
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            white-space: normal;
            width: 240px;
            text-align: left;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.2s;
            pointer-events: none;
            line-height: 1.5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .tooltip-text::after {
            content: '';
            position: absolute;
            top: 100%;
            right: 8px;
            border: 6px solid transparent;
            border-top-color: #0b1220;
        }
        
        .info-icon:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
        }
        
        /* Info Box */
        .info-box {
            background: #f7fafc;
            border: 1px solid #e0e8f0;
            border-radius: 12px;
            padding: 20px;
        }
        
        .info-box h4 {
            font-size: 14px;
            font-weight: 700;
            color: #0b1220;
            margin: 0 0 8px;
        }
        
        .info-box p {
            font-size: 14px;
            color: #64748b;
            line-height: 1.6;
            margin: 0;
        }
        
        /* Submit Button */
        .submit-btn {
            width: 100%;
            background: #0b1220;
            color: white;
            padding: 16px 32px;
            border-radius: 9999px;
            font-size: 15px;
            font-weight: 650;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .submit-btn:hover {
            background: #050a15;
            transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
            .submit-page {
                padding: 40px 0;
            }
            
            .submit-title {
                font-size: 28px;
            }
            
            .submit-subtitle {
                font-size: 16px;
            }
            
            .submit-form-wrapper {
                padding: 32px 24px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .upload-area {
                padding: 40px 24px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="submit-page">
        <div class="submit-container">
            <div class="submit-header">
                <div class="submit-tag">Share Your Prompt</div>
                <h1 class="submit-title">Share your AI-generated images<br>and videos with the community.</h1>
                <p class="submit-subtitle">Upload your AI artwork or video, share the prompt that created it, and help others learn from your techniques.</p>
            </div>
            
            <div class="submit-form-wrapper">
                <!-- Tabs -->
                <div class="submit-tabs">
                    <button class="tab-btn active" id="imageTab">
                        <span>🖼️</span> Image
                    </button>
                    <button class="tab-btn" id="videoTab">
                        <span>🎬</span> Video
                    </button>
                </div>
                
                <form id="submitForm" enctype="multipart/form-data">
                    <div class="form-grid">
                        <!-- Left Column -->
                        <div class="form-column">
                            <!-- Upload Area with Preview -->
                            <div class="form-group">
                                <label class="form-label">
                                    <span id="uploadLabel">Artwork Upload</span>
                                </label>

                                <!-- ✅ UPDATE: tabindex para permitir Ctrl+V -->
                                <div class="upload-area" id="uploadArea" tabindex="0">
                                    <input type="file" id="fileUpload" name="image" accept="image/*">
                                    
                                    <!-- Placeholder Content -->
                                    <div class="upload-content">
                                        <div class="upload-icon">📤</div>
                                        <div class="upload-text" id="uploadText">
                                            Drag an image here or click to upload<br>your AI-generated artwork.
                                        </div>
                                        <div class="upload-formats" id="uploadFormats">PNG, JPG, OR WEBP • MAX 10MB</div>
                                    </div>
                                    
                                    <!-- Image Preview -->
                                    <div class="image-preview" id="imagePreview">
                                        <img id="previewImage" class="preview-image" src="" alt="Preview">
                                        <div class="upload-success-badge">
                                            ✓ Image Uploaded
                                        </div>
                                        <div class="preview-overlay">
                                            <div class="preview-info">
                                                <div class="preview-filename" id="previewFilename"></div>
                                                <div class="preview-size" id="previewSize"></div>
                                            </div>
                                            <button type="button" class="preview-remove" id="removeImage">
                                                🗑️ Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- OR Divider -->
                            <div style="text-align:center;margin:16px 0;color:#64748b;font-size:14px;font-weight:600;position:relative">
                                <span style="background:#fff;padding:0 12px;position:relative;z-index:1">OR</span>
                                <div style="position:absolute;top:50%;left:0;right:0;height:1px;background:#e0e8f0;z-index:0"></div>
                            </div>
                            
                            <!-- External URL -->
                            <div class="form-group">
                                <label class="form-label" for="imageUrl">External Image URL</label>
                                <input 
                                    type="url" 
                                    id="imageUrl" 
                                    name="image_url"
                                    class="form-input"
                                    placeholder="https://example.com/image.jpg"
                                >
                            </div>
                            
                            <!-- Project Title -->
                            <div class="form-group">
                                <label class="form-label required" for="projectTitle">Project Title</label>
                                <input 
                                    type="text" 
                                    id="projectTitle" 
                                    name="title"
                                    class="form-input"
                                    placeholder="Add a short name for this prompt"
                                    maxlength="100"
                                    required
                                >
                                <div class="char-count">0/100</div>
                            </div>
                            
                            <!-- Category -->
                            <div class="form-group">
                                <label class="form-label required" for="category">Category</label>
                                <select id="category" name="category" class="form-input" required>
                                    <option value="">Select category</option>
                                    <option value="1">Photo Art</option>
                                    <option value="2">Cartoons</option>
                                    <option value="3">Ilustration</option>
                                    <option value="4">Digital Art</option>
                                    <option value="5">Logo Art</option>
                                    <option value="6">AD Creative</option>
                                    <option value="7">Videos</option>
                                </select>
                            </div>
                            
                            <!-- Premium -->
                            <?php if (function_exists('isAdmin') && isAdmin()): ?>
                            <div class="form-group">
                                <label class="form-label">Premium</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" id="premium" name="premium">
                                    <span>Mark as Premium</span>
                                </label>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="form-column">
                            <!-- Prompt -->
                            <div class="form-group">
                                <label class="form-label required" for="prompt">Prompt</label>
                                <textarea 
                                    id="prompt" 
                                    name="description"
                                    class="form-textarea"
                                    placeholder="Paste the exact text prompt you used, including camera notes, seeds, or guidance strength."
                                    style="min-height: 160px;"
                                    required
                                ></textarea>
                            </div>
                            
                            <!-- Story or Technical Notes -->
                            <div class="form-group">
                                <label class="form-label" for="notes">Story or Technical Notes (Optional)</label>
                                <textarea 
                                    id="notes" 
                                    name="notes"
                                    class="form-textarea"
                                    placeholder="Share settings, inspiration, or post-processing steps so others can learn faster."
                                    style="min-height: 140px;"
                                ></textarea>
                            </div>
                            
                            <!-- AI Models -->
                            <div class="form-group">
                                <label class="form-label">🤖 AI Models</label>
                                <p style="font-size:12px;color:#64748b;margin-top:4px;margin-bottom:12px">Select all AI models used</p>
                                
                                <div class="checkbox-grid">
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="nanobanana" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Nanobanana</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="copilot" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Copilot</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="midjourney" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Midjourney</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="chatgpt" onchange="toggleCard(this)">
                                        <div class="checkbox-text">ChatGPT</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="grok" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Grok</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="firefly" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Firefly</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                    
                                    <label class="checkbox-card">
                                        <input type="checkbox" name="ai_models[]" value="flux" onchange="toggleCard(this)">
                                        <div class="checkbox-text">Flux</div>
                                        <div class="checkbox-check">✓</div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dynamic Tags Container - FULL WIDTH -->
                    <div id="dynamic-tags-container" style="margin-top: 40px;"></div>
                    
                    <!-- Info Box + Submit Button - FULL WIDTH -->
                    <div style="margin-top: 40px; display: flex; flex-direction: column; gap: 24px;">
                        <div class="info-box">
                            <h4>What happens next?</h4>
                            <p>Your submission will be reviewed and published to the gallery. We'll feature the best prompts and credit you as the creator.</p>
                        </div>
                        
                        <button type="submit" class="submit-btn">Submit to gallery</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <script>
    // Upload Area Elements
    const uploadArea = document.getElementById('uploadArea');
    const fileUpload = document.getElementById('fileUpload');
    const imagePreview = document.getElementById('imagePreview');
    const previewImage = document.getElementById('previewImage');
    const previewFilename = document.getElementById('previewFilename');
    const previewSize = document.getElementById('previewSize');
    const removeImageBtn = document.getElementById('removeImage');

    // ✅ UPDATE: ao clicar na área, focar para permitir Ctrl+V
    uploadArea.addEventListener('click', () => uploadArea.focus());

    // ✅ UPDATE: PASTE (Ctrl+V) support for images/videos
    function handlePasteUpload(e) {
        const items = (e.clipboardData || window.clipboardData)?.items;
        if (!items || !items.length) return;

        // Find first image/video in clipboard
        let file = null;
        for (const item of items) {
            if (item.kind === 'file' && (item.type.startsWith('image/') || item.type.startsWith('video/'))) {
                const blob = item.getAsFile();
                if (blob) {
                    const ext = blob.type.split('/')[1] || 'bin';
                    const name = `pasted-${Date.now()}.${ext}`;
                    file = new File([blob], name, { type: blob.type });
                    break;
                }
            }
        }

        if (!file) return;

        // Respect current tab (image vs video) by checking accept
        const accept = (fileUpload.getAttribute('accept') || '').toLowerCase();
        const isImageMode = accept.includes('image/');
        const isVideoMode = accept.includes('video/');

        if (file.type.startsWith('image/') && !isImageMode) {
            alert('You are in Video mode. Switch to Image tab to paste an image.');
            return;
        }
        if (file.type.startsWith('video/') && !isVideoMode) {
            alert('You are in Image mode. Switch to Video tab to paste a video.');
            return;
        }

        // If user is typing in inputs/textareas, don't hijack paste
        const active = document.activeElement;
        const tag = (active?.tagName || '').toLowerCase();
        const isTypingField = (tag === 'textarea' || tag === 'input');
        if (isTypingField) return;

        e.preventDefault();

        // Put file into the file input programmatically
        const dt = new DataTransfer();
        dt.items.add(file);
        fileUpload.files = dt.files;

        // Optional: clear external URL
        const imageUrl = document.getElementById('imageUrl');
        if (imageUrl) imageUrl.value = '';

        // Preview using existing function
        handleFileSelect(file);

        // Small visual feedback
        uploadArea.classList.add('dragover');
        setTimeout(() => uploadArea.classList.remove('dragover'), 250);
    }

    // Paste when uploadArea is focused
    uploadArea.addEventListener('paste', handlePasteUpload);

    // Also paste globally if user isn't typing
    document.addEventListener('paste', (e) => {
        const active = document.activeElement;
        const tag = (active?.tagName || '').toLowerCase();
        const isTypingField = (tag === 'textarea' || tag === 'input');
        if (isTypingField) return;
        handlePasteUpload(e);
    });
    
    // Drag & Drop Events
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileUpload.files = files;
            handleFileSelect(files[0]);
        }
    });
    
    // File Input Change
    fileUpload.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileSelect(e.target.files[0]);
        }
    });
    
    // Handle File Selection
    function handleFileSelect(file) {
        if (!file.type.startsWith('image/') && !file.type.startsWith('video/')) {
            alert('Please select an image or video file');
            return;
        }
        
        // Show preview (image)
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImage.src = e.target.result;
            uploadArea.classList.add('has-file');
        };
        reader.readAsDataURL(file);
        
        // Show filename and size
        previewFilename.textContent = file.name;
        previewSize.textContent = formatFileSize(file.size);
    }
    
    // Remove Image
    removeImageBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        fileUpload.value = '';
        previewImage.src = '';
        uploadArea.classList.remove('has-file');
    });
    
    // Format File Size
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }
    
    // Tab Switching
    const imageTab = document.getElementById('imageTab');
    const videoTab = document.getElementById('videoTab');
    const uploadLabel = document.getElementById('uploadLabel');
    const uploadText = document.getElementById('uploadText');
    const uploadFormats = document.getElementById('uploadFormats');
    
    imageTab.addEventListener('click', () => {
        imageTab.classList.add('active');
        videoTab.classList.remove('active');
        uploadLabel.textContent = 'Artwork Upload';
        uploadText.innerHTML = 'Drag an image here or click to upload<br>your AI-generated artwork.';
        uploadFormats.textContent = 'PNG, JPG, OR WEBP • MAX 10MB';
        fileUpload.accept = 'image/*';
    });
    
    videoTab.addEventListener('click', () => {
        videoTab.classList.add('active');
        imageTab.classList.remove('active');
        uploadLabel.textContent = 'Video Upload';
        uploadText.innerHTML = 'Drag a video here or click to upload your<br>AI-generated video.';
        uploadFormats.textContent = 'MP4 • MAX 100MB';
        fileUpload.accept = 'video/*';
    });
    
    // Character Count
    const projectTitle = document.getElementById('projectTitle');
    const charCount = document.querySelector('.char-count');
    
    projectTitle.addEventListener('input', () => {
        charCount.textContent = `${projectTitle.value.length}/100`;
    });
    
    // Toggle Checkbox Card
    function toggleCard(checkbox) {
        const card = checkbox.closest('.checkbox-card');
        if (checkbox.checked) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
    }
    
    // Load Tags by Category
    const categorySelect = document.getElementById('category');
    const tagsContainer = document.getElementById('dynamic-tags-container');
    
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const categoryId = this.value;
            
            if (!categoryId) {
                tagsContainer.innerHTML = '';
                return;
            }
            
            fetch(`get-tags-by-category.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.tags) {
                        renderTags(data.tags);
                    } else {
                        tagsContainer.innerHTML = '';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    tagsContainer.innerHTML = '';
                });
        });
    }
    
    // Render Tags
    function renderTags(tags) {
        if (!tagsContainer) return;
        
        tagsContainer.innerHTML = '';
        
        Object.keys(tags).forEach(tagType => {
            const tagData = tags[tagType];
            
            if (!tagData || tagData.length === 0) return;
            
            const group = document.createElement('div');
            group.className = 'form-group';
            group.style.marginBottom = '20px';
            
            const label = document.createElement('label');
            label.className = 'form-label';
            label.textContent = formatTagTypeLabel(tagType);
            
            const grid = document.createElement('div');
            grid.className = 'checkbox-grid';
            
            tagData.forEach(tag => {
                // tag pode ser string ou objeto {value, description}
                const tagValue = typeof tag === 'string' ? tag : tag.value;
                const tagDescription = typeof tag === 'object' ? tag.description : null;
                
                const checkboxCard = createCheckboxCard(tagType, tagValue, tagDescription);
                grid.appendChild(checkboxCard);
            });
            
            group.appendChild(label);
            group.appendChild(grid);
            tagsContainer.appendChild(group);
        });
    }
    
    // Create Checkbox Card with Tooltip
    function createCheckboxCard(tagType, tagValue, description = null) {
        const id = `tag_${slugify(tagType)}_${slugify(tagValue)}`;
        
        const label = document.createElement('label');
        label.className = 'checkbox-card';
        label.setAttribute('for', id);
        
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.id = id;
        checkbox.name = `tag_${tagType}[]`;
        checkbox.value = tagValue;
        checkbox.setAttribute('data-tag-type', tagType);
        checkbox.onchange = function() { toggleCard(this); };
        
        const textDiv = document.createElement('div');
        textDiv.className = 'checkbox-text';
        textDiv.textContent = tagValue;
        
        const checkDiv = document.createElement('div');
        checkDiv.className = 'checkbox-check';
        checkDiv.textContent = '✓';
        
        // Add info icon if description exists - DIRETO NO LABEL
        if (description) {
            const infoIcon = document.createElement('span');
            infoIcon.className = 'info-icon';
            infoIcon.textContent = 'i';
            
            const tooltipText = document.createElement('span');
            tooltipText.className = 'tooltip-text';
            tooltipText.textContent = description;
            
            infoIcon.appendChild(tooltipText);
            label.appendChild(infoIcon);
        }
        
        label.appendChild(checkbox);
        label.appendChild(textDiv);
        label.appendChild(checkDiv);
        
        return label;
    }
    
    // Format Tag Type Label
    function formatTagTypeLabel(tagType) {
        return tagType
            .split('_')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }
    
    // Slugify
    function slugify(text) {
        return text.toString().toLowerCase()
            .replace(/\s+/g, '_')
            .replace(/[^\w\-]+/g, '')
            .replace(/\_\_+/g, '_')
            .replace(/^_+/, '')
            .replace(/_+$/, '');
    }
    
    // Form Submit
    document.getElementById('submitForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Submitting...';
        submitBtn.disabled = true;
        
        const formData = new FormData(e.target);
        
        // Collect AI models
        const aiModels = Array.from(
            document.querySelectorAll('input[name="ai_models[]"]:checked')
        ).map(cb => cb.value);
        
        formData.delete('ai_models[]');
        aiModels.forEach(model => {
            formData.append('ai_models[]', model);
        });
        
        // Collect tags
        const allCheckboxes = document.querySelectorAll('#dynamic-tags-container input[type="checkbox"]:checked');
        
        const tagsByType = {};
        allCheckboxes.forEach(checkbox => {
            const tagType = checkbox.getAttribute('data-tag-type');
            const value = checkbox.value;
            
            if (!tagsByType[tagType]) {
                tagsByType[tagType] = [];
            }
            tagsByType[tagType].push(value);
        });
        
        Object.keys(tagsByType).forEach(tagType => {
            formData.set(tagType, tagsByType[tagType].join(','));
        });
        
        try {
            const response = await fetch('submit_prompt.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('✓ ' + result.message);
                e.target.reset();
                uploadArea.classList.remove('has-file');
                tagsContainer.innerHTML = '';
                document.querySelectorAll('.checkbox-card.selected').forEach(card => {
                    card.classList.remove('selected');
                });
            } else {
                alert('✗ Error: ' + result.error);
            }
        } catch (error) {
            alert('✗ Submission failed: ' + error.message);
        } finally {
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
        }
    });
    </script>
</body>
</html>
