<?php 
require_once '_load_config.php';
$page = 'privacy'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | Aiweb.pt</title>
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
            <h1 class="legal-title">Privacy Policy</h1>
            <p class="legal-updated">Last updated: December 28, 2025</p>
        </div>
        
        <div class="legal-content">
            <p>At Aiweb.pt, we take your privacy seriously. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website and use our services.</p>
            
            <h2>1. Information We Collect</h2>
            
            <h3>Personal Information</h3>
            <p>We may collect personal information that you voluntarily provide to us when you:</p>
            <ul>
                <li>Register for an account</li>
                <li>Submit prompts or content</li>
                <li>Subscribe to our newsletter</li>
                <li>Contact us for support</li>
                <li>Participate in community features</li>
            </ul>
            
            <p>This information may include:</p>
            <ul>
                <li>Name and username</li>
                <li>Email address</li>
                <li>Profile information</li>
                <li>Content you submit (prompts, images, descriptions)</li>
            </ul>
            
            <h3>Automatically Collected Information</h3>
            <p>When you visit our website, we automatically collect certain information about your device, including:</p>
            <ul>
                <li>IP address</li>
                <li>Browser type and version</li>
                <li>Operating system</li>
                <li>Pages visited and time spent</li>
                <li>Referring website</li>
                <li>Click and navigation patterns</li>
            </ul>
            
            <h2>2. How We Use Your Information</h2>
            
            <p>We use the information we collect to:</p>
            <ul>
                <li>Provide, maintain, and improve our services</li>
                <li>Create and manage your account</li>
                <li>Display your submitted content in our gallery</li>
                <li>Communicate with you about updates and features</li>
                <li>Respond to your inquiries and support requests</li>
                <li>Analyze usage patterns and improve user experience</li>
                <li>Detect and prevent fraud or abuse</li>
                <li>Comply with legal obligations</li>
            </ul>
            
            <h2>3. How We Share Your Information</h2>
            
            <p>We do not sell your personal information. We may share your information in the following circumstances:</p>
            
            <h3>Public Content</h3>
            <p>Content you submit to our public gallery (prompts, images, descriptions) will be visible to other users and may be shared publicly. You retain ownership of your content, but grant us a license to display it on our platform.</p>
            
            <h3>Service Providers</h3>
            <p>We may share information with third-party service providers who help us operate our website and services, such as:</p>
            <ul>
                <li>Hosting providers</li>
                <li>Analytics services</li>
                <li>Email service providers</li>
                <li>Payment processors</li>
            </ul>
            
            <h3>Legal Requirements</h3>
            <p>We may disclose your information if required by law or in response to valid legal requests.</p>
            
            <h2>4. Cookies and Tracking Technologies</h2>
            
            <p>We use cookies and similar tracking technologies to:</p>
            <ul>
                <li>Remember your preferences and settings</li>
                <li>Analyze website traffic and usage patterns</li>
                <li>Improve our services and user experience</li>
                <li>Deliver personalized content</li>
            </ul>
            
            <p>You can control cookies through your browser settings. However, disabling cookies may affect your ability to use certain features of our website.</p>
            
            <h2>5. Data Security</h2>
            
            <p>We implement appropriate technical and organizational measures to protect your personal information from unauthorized access, disclosure, alteration, or destruction. However, no internet transmission is completely secure, and we cannot guarantee absolute security.</p>
            
            <h2>6. Your Rights</h2>
            
            <p>Depending on your location, you may have certain rights regarding your personal information:</p>
            <ul>
                <li><strong>Access:</strong> Request access to your personal information</li>
                <li><strong>Correction:</strong> Request correction of inaccurate information</li>
                <li><strong>Deletion:</strong> Request deletion of your personal information</li>
                <li><strong>Portability:</strong> Request a copy of your data in a portable format</li>
                <li><strong>Objection:</strong> Object to certain processing of your information</li>
                <li><strong>Restriction:</strong> Request restriction of processing your information</li>
            </ul>
            
            <p>To exercise these rights, please contact us at the email address provided below.</p>
            
            <h2>7. Children's Privacy</h2>
            
            <p>Our services are not directed to children under 13 years of age. We do not knowingly collect personal information from children under 13. If you believe we have collected information from a child under 13, please contact us immediately.</p>
            
            <h2>8. Third-Party Links</h2>
            
            <p>Our website may contain links to third-party websites. We are not responsible for the privacy practices of these external sites. We encourage you to review their privacy policies.</p>
            
            <h2>9. International Data Transfers</h2>
            
            <p>Your information may be transferred to and processed in countries other than your country of residence. We take appropriate measures to ensure your data receives adequate protection wherever it is processed.</p>
            
            <h2>10. Changes to This Privacy Policy</h2>
            
            <p>We may update this Privacy Policy from time to time. We will notify you of any material changes by posting the new Privacy Policy on this page and updating the "Last updated" date.</p>
            
            <h2>11. Contact Us</h2>
            
            <p>If you have questions or concerns about this Privacy Policy or our privacy practices, please contact us at:</p>
            <p>
                Email: <a href="mailto:privacy@aiweb.pt">privacy@aiweb.pt</a><br>
                Address: Aiweb.pt, Porto, Portugal
            </p>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>