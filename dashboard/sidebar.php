<!-- SIDEBAR - Clean & Minimal -->
<div class="sidebar">
    <div class="sidebar-header">
        <a href="../index.php" class="logo-link">
            <img src="../logo.png" alt="Aiweb" class="sidebar-logo" onerror="this.src='../assets/images/logo.png'">
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <a href="resources.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'resources.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🚀</span>
            <span class="nav-text">Resources</span>
        </a>
        </a>

        <!-- Footer Settings (JSON) -->
        <a href="footer_settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'footer_settings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🦶</span>
            <span class="nav-text">Footer Settings</span>
        </a>
        
        <!-- General Settings -->
        <a href="settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">⚙️</span>
            <span class="nav-text">General Settings</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <a href="../index.php" class="footer-btn">
            <span>🏠</span> Back to Site
        </a>
        <a href="../logout.php" class="footer-btn logout">
            <span>🚪</span> Logout
        </a>
    </div>
</div>