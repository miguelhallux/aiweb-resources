<?php 
require_once '_load_config.php';
$page = 'faq'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Frequently Asked Questions | Aiweb Prompts</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;850&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* FAQ Page Styles */
        .faq-page {
            padding: 80px 0;
        }
        
        .faq-header {
            text-align: center;
            margin-bottom: 48px;
        }
        
        .faq-title {
            font-size: 40px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 16px;
            color: #0b1220;
        }
        
        .faq-subtitle {
            font-size: 18px;
            color: #64748b;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 32px;
            max-width: 1100px;
            margin: 0 auto;
        }
        
        .faq-item {
            background: white;
            border: 1px solid #e0e8f0;
            border-radius: 16px;
            padding: 32px;
            transition: all 0.2s ease;
        }
        
        .faq-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            border-color: #cbd5e1;
        }
        
        .faq-question {
            font-size: 18px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 16px;
            line-height: 1.4;
        }
        
        .faq-answer {
            font-size: 15px;
            color: #64748b;
            line-height: 1.6;
            margin: 0;
        }
        
        @media (max-width: 768px) {
            .faq-page {
                padding: 40px 0;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
            
            .faq-title {
                font-size: 28px;
            }
            
            .faq-subtitle {
                font-size: 16px;
            }
            
            .faq-item {
                padding: 24px;
            }
            
            .faq-question {
                font-size: 16px;
            }
            
            .faq-answer {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="container faq-page">
        <div class="faq-header">
            <h1 class="faq-title">Frequently Asked Questions</h1>
            <p class="faq-subtitle">Everything you need to know about Aiweb Prompts and membership</p>
        </div>
        
        <div class="faq-grid">
            <div class="faq-item">
                <h2 class="faq-question">What do I get with Premium?</h2>
                <p class="faq-answer">Premium members unlock premium content and member-only perks, including free gallery photo uploads.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Can I submit prompts without a membership?</h2>
                <p class="faq-answer">Yes. Prompt submissions are open to everyone. We welcome creators of any level.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Who can upload photos to the gallery for free?</h2>
                <p class="faq-answer">Members only. If you're not a member, you can still submit prompts, but free gallery photo uploads are reserved for members.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Why do you share every prompt?</h2>
                <p class="faq-answer">Aiweb Prompts exists to make the craft behind AI visuals transparent. We publish prompts, settings, and context so the creative process stays learnable and repeatable.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">What should I include when submitting?</h2>
                <p class="faq-answer">Include: The prompt, key settings (model, aspect ratio, style params, etc.), a short note on intent ("what you were aiming for"), and the final render (if you're submitting to the gallery).</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Are submissions reviewed before going live?</h2>
                <p class="faq-answer">Yes. We review submissions to keep the gallery useful, consistent, and safe for everyone.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Do I keep ownership of my work?</h2>
                <p class="faq-answer">Yes. You keep ownership of your content. By submitting, you allow Aiweb Prompts to display it on the site (and promote it with credit, if applicable).</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">Can I edit or remove my submission later?</h2>
                <p class="faq-answer">If your platform supports it, you can manage it from your account. Otherwise, contact support and we'll help.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">What gets rejected?</h2>
                <p class="faq-answer">Low-effort spam, copied content without credit, unsafe content, misleading claims, or anything that breaks the site rules.</p>
            </div>
            
            <div class="faq-item">
                <h2 class="faq-question">How do I become a member?</h2>
                <p class="faq-answer">Click Join as a Member and follow the steps. Your account upgrades instantly once payment is confirmed.</p>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>