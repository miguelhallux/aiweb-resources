<?php 
require_once '_load_config.php';
$page = 'terms'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service | Aiweb.pt</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;850&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .legal-page {
            max-width: 900px;
            margin: 0 auto;
            padding: 80px 28px;
        }
        
        .legal-header {
            margin-bottom: 48px;
        }
        
        .legal-title {
            font-size: 40px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 16px;
            color: #0b1220;
        }
        
        .legal-updated {
            font-size: 14px;
            color: #64748b;
        }
        
        .legal-content h2 {
            font-size: 24px;
            font-weight: 700;
            color: #0b1220;
            margin-top: 48px;
            margin-bottom: 16px;
        }
        
        .legal-content h3 {
            font-size: 18px;
            font-weight: 600;
            color: #0b1220;
            margin-top: 32px;
            margin-bottom: 12px;
        }
        
        .legal-content p {
            font-size: 16px;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 16px;
        }
        
        .legal-content ul {
            margin: 16px 0;
            padding-left: 24px;
        }
        
        .legal-content li {
            font-size: 16px;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 8px;
        }
        
        .legal-content a {
            color: #10b981;
            text-decoration: none;
            font-weight: 500;
        }
        
        .legal-content a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .legal-page {
                padding: 40px 20px;
            }
            
            .legal-title {
                font-size: 28px;
            }
            
            .legal-content h2 {
                font-size: 20px;
            }
            
            .legal-content h3 {
                font-size: 16px;
            }
            
            .legal-content p,
            .legal-content li {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="container legal-page">
        <div class="legal-header">
            <h1 class="legal-title">Terms of Service</h1>
            <p class="legal-updated">Last updated: December 28, 2025</p>
        </div>
        
        <div class="legal-content">
            <p>Welcome to Aiweb.pt. By accessing or using our website and services, you agree to be bound by these Terms of Service. Please read them carefully.</p>
            
            <h2>1. Acceptance of Terms</h2>
            
            <p>By accessing and using Aiweb.pt, you accept and agree to be bound by these Terms of Service and our Privacy Policy. If you do not agree to these terms, please do not use our services.</p>
            
            <h2>2. Description of Service</h2>
            
            <p>Aiweb.pt is a platform for discovering, sharing, and creating AI prompts for images and videos. We provide:</p>
            <ul>
                <li>A gallery of AI-generated content and prompts</li>
                <li>Tools for submitting and sharing your own prompts</li>
                <li>Community features for AI creators</li>
                <li>Educational resources about AI prompt engineering</li>
            </ul>
            
            <h2>3. User Accounts</h2>
            
            <h3>Account Creation</h3>
            <p>To access certain features, you may need to create an account. You agree to:</p>
            <ul>
                <li>Provide accurate and complete information</li>
                <li>Maintain the security of your account credentials</li>
                <li>Notify us immediately of any unauthorized use</li>
                <li>Be responsible for all activity under your account</li>
            </ul>
            
            <h3>Account Termination</h3>
            <p>We reserve the right to suspend or terminate your account if you violate these Terms of Service or engage in fraudulent or abusive behavior.</p>
            
            <h2>4. User Content</h2>
            
            <h3>Content Ownership</h3>
            <p>You retain ownership of all content you submit to Aiweb.pt, including prompts, images, and descriptions. However, by submitting content, you grant us a worldwide, non-exclusive, royalty-free license to:</p>
            <ul>
                <li>Display your content on our platform</li>
                <li>Distribute and promote your content</li>
                <li>Allow other users to view and reference your content</li>
                <li>Create derivative works for promotional purposes</li>
            </ul>
            
            <h3>Content Guidelines</h3>
            <p>When submitting content, you agree NOT to post:</p>
            <ul>
                <li>Content that infringes on others' intellectual property rights</li>
                <li>Harmful, offensive, or discriminatory content</li>
                <li>Spam, misleading, or deceptive content</li>
                <li>Content that violates any applicable laws</li>
                <li>Malicious code or harmful software</li>
                <li>Content depicting illegal activities</li>
                <li>Content that violates others' privacy</li>
            </ul>
            
            <h3>Content Moderation</h3>
            <p>We reserve the right to review, remove, or refuse to publish any content that violates these Terms or our community guidelines. We may also remove content for any other reason at our discretion.</p>
            
            <h2>5. Prohibited Uses</h2>
            
            <p>You agree not to:</p>
            <ul>
                <li>Use our services for any illegal purpose</li>
                <li>Attempt to gain unauthorized access to our systems</li>
                <li>Interfere with or disrupt our services</li>
                <li>Collect or harvest data from our platform using automated means</li>
                <li>Impersonate others or misrepresent your affiliation</li>
                <li>Engage in commercial activities without our permission</li>
                <li>Reverse engineer or attempt to extract our source code</li>
            </ul>
            
            <h2>6. Intellectual Property</h2>
            
            <p>The Aiweb.pt name, logo, design, and all related content (excluding user-submitted content) are owned by Aiweb.pt and protected by copyright, trademark, and other intellectual property laws.</p>
            
            <p>You may not use our branding, logo, or proprietary content without our express written permission.</p>
            
            <h2>7. Premium Membership</h2>
            
            <h3>Subscription Terms</h3>
            <p>Premium memberships provide access to exclusive features and benefits. By subscribing, you agree to:</p>
            <ul>
                <li>Pay the applicable subscription fees</li>
                <li>Automatic renewal unless cancelled</li>
                <li>Our cancellation and refund policies</li>
            </ul>
            
            <h3>Refunds</h3>
            <p>Refund eligibility is determined on a case-by-case basis. Please contact support for refund requests.</p>
            
            <h2>8. Disclaimers</h2>
            
            <p><strong>Our services are provided "as is" and "as available" without warranties of any kind.</strong> We do not guarantee:</p>
            <ul>
                <li>Uninterrupted or error-free service</li>
                <li>Accuracy or reliability of content</li>
                <li>That our services will meet your specific requirements</li>
                <li>That AI-generated results will be suitable for your purposes</li>
            </ul>
            
            <h2>9. Limitation of Liability</h2>
            
            <p>To the maximum extent permitted by law, Aiweb.pt shall not be liable for any indirect, incidental, special, consequential, or punitive damages, including but not limited to:</p>
            <ul>
                <li>Loss of profits or revenue</li>
                <li>Loss of data or content</li>
                <li>Cost of substitute services</li>
                <li>Business interruption</li>
            </ul>
            
            <p>Our total liability shall not exceed the amount you paid us in the twelve (12) months preceding the claim.</p>
            
            <h2>10. Indemnification</h2>
            
            <p>You agree to indemnify and hold harmless Aiweb.pt and its affiliates from any claims, damages, losses, liabilities, and expenses arising from:</p>
            <ul>
                <li>Your use of our services</li>
                <li>Your violation of these Terms</li>
                <li>Your violation of any third-party rights</li>
                <li>Content you submit to our platform</li>
            </ul>
            
            <h2>11. Third-Party Services</h2>
            
            <p>Our platform may integrate with or link to third-party services. We are not responsible for:</p>
            <ul>
                <li>The availability or accuracy of third-party services</li>
                <li>Content or practices of third-party websites</li>
                <li>Transactions between you and third parties</li>
            </ul>
            
            <h2>12. Changes to Terms</h2>
            
            <p>We may modify these Terms of Service at any time. We will notify users of material changes by:</p>
            <ul>
                <li>Posting the updated Terms on our website</li>
                <li>Updating the "Last updated" date</li>
                <li>Sending email notifications for significant changes</li>
            </ul>
            
            <p>Your continued use of our services after changes constitutes acceptance of the modified Terms.</p>
            
            <h2>13. Governing Law</h2>
            
            <p>These Terms shall be governed by and construed in accordance with the laws of Portugal, without regard to its conflict of law provisions.</p>
            
            <h2>14. Dispute Resolution</h2>
            
            <p>Any disputes arising from these Terms or your use of our services shall be resolved through:</p>
            <ul>
                <li>Good faith negotiation</li>
                <li>Mediation if negotiation fails</li>
                <li>Binding arbitration or courts in Porto, Portugal</li>
            </ul>
            
            <h2>15. Severability</h2>
            
            <p>If any provision of these Terms is found to be unenforceable, the remaining provisions shall continue in full force and effect.</p>
            
            <h2>16. Contact Information</h2>
            
            <p>For questions about these Terms of Service, please contact us at:</p>
            <p>
                Email: <a href="mailto:legal@aiweb.pt">legal@aiweb.pt</a><br>
                Address: Aiweb.pt, Porto, Portugal
            </p>
            
            <p><strong>By using Aiweb.pt, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service.</strong></p>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>