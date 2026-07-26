<?php $page = 'images'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Images – Banana Prompts</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;850&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="images.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <!-- Main Content -->
    <div class="page">
        <!-- Page Header -->
        <div class="badge">COMMUNITY FEED</div>
        <h1 class="h1">Keep exploring the prompts your peers are sharing.</h1>
        <p class="lead">Scroll to load more… Likes bubble the standouts to the top. Use filters below to narrow by style, mood, or recent activity.</p>

        <!-- Filter Card -->
        <div class="filterCard">
            <!-- Card Header -->
            <div class="filterTop">
                <div class="filterBadge">REFINE GALLERY</div>
                <h2 class="filterTitle">Filter images by style and technique</h2>
                <p class="filterSub">Search titles, creators, or prompts</p>
            </div>

            <!-- Search Input -->
            <div class="searchWrap">
                <svg class="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input type="text" class="searchInput" placeholder="Search titles, creators, or prompts" id="searchInput">
            </div>

            <!-- Time Filters -->
            <div class="chipRow">
                <div class="chip is-active" data-filter="time" data-value="all">All time</div>
                <div class="chip" data-filter="time" data-value="24h">Last 24 hours</div>
                <div class="chip" data-filter="time" data-value="7d">Last 7 days</div>
                <div class="chip" data-filter="time" data-value="30d">Last 30 days</div>
                <div class="chip" data-filter="time" data-value="90d">Last 90 days</div>
            </div>

            <!-- Premium Filter -->
            <div class="chipRow">
                <div class="chip" data-filter="premium">
                    <svg class="star" viewBox="0 0 24 24" fill="currentColor">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                    Premium
                </div>
            </div>

            <!-- Tag Groups -->
            <div class="groups">
                <!-- Artistic Styles -->
                <div class="group">
                    <h3 class="groupTitle">Artistic Styles</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="realistic">Realistic</div>
                        <div class="tag" data-tag="cinematic">Cinematic</div>
                        <div class="tag" data-tag="anime">Anime</div>
                        <div class="tag" data-tag="architecture">Architecture</div>
                        <div class="tag" data-tag="cartoon">Cartoon</div>
                        <div class="tag" data-tag="3d-render">3D Render</div>
                        <div class="tag" data-tag="vector">Vector</div>
                        <div class="tag" data-tag="watercolor">Watercolor</div>
                        <div class="tag" data-tag="sketch">Sketch/Line Art</div>
                        <div class="tag" data-tag="oil-painting">Oil Painting</div>
                        <div class="tag" data-tag="abstract">Abstract</div>
                        <div class="tag" data-tag="surreal">Surreal</div>
                        <div class="tag" data-tag="fashion">Fashion</div>
                        <div class="tag" data-tag="photography">Photography</div>
                        <div class="tag" data-tag="portrait">Portrait</div>
                    </div>
                </div>

                <!-- Corporate & Professional -->
                <div class="group">
                    <h3 class="groupTitle">Corporate & Professional</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="corporate">Corporate</div>
                        <div class="tag" data-tag="business">Business</div>
                        <div class="tag" data-tag="minimalist">Minimalist</div>
                        <div class="tag" data-tag="modern">Modern</div>
                        <div class="tag" data-tag="product">Product/Poster</div>
                        <div class="tag" data-tag="logo">Logo</div>
                        <div class="tag" data-tag="infographic">Infographic</div>
                        <div class="tag" data-tag="concept-art">Concept Art</div>
                    </div>
                </div>

                <!-- Genre & Themes -->
                <div class="group">
                    <h3 class="groupTitle">Genre & Themes</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="fantasy">Fantasy</div>
                        <div class="tag" data-tag="sci-fi">Sci-Fi</div>
                        <div class="tag" data-tag="cyberpunk">Cyberpunk</div>
                        <div class="tag" data-tag="retro">Retro/Vintage</div>
                        <div class="tag" data-tag="grunge">Grunge</div>
                    </div>
                </div>

                <!-- Mood & Tone -->
                <div class="group">
                    <h3 class="groupTitle">Mood & Tone</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="vibrant">Vibrant/Colorful</div>
                        <div class="tag" data-tag="dark">Dark/Moody</div>
                        <div class="tag" data-tag="elegant">Elegant</div>
                    </div>
                </div>

                <!-- Language -->
                <div class="group">
                    <h3 class="groupTitle">Language</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="arabic">Arabic</div>
                        <div class="tag" data-tag="french">French</div>
                        <div class="tag" data-tag="english">English</div>
                        <div class="tag" data-tag="spanish">Spanish</div>
                        <div class="tag" data-tag="portuguese">Portuguese</div>
                    </div>
                </div>

                <!-- Optional Add-ons -->
                <div class="group">
                    <h3 class="groupTitle">Optional Add-ons</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="glitch">Glitch</div>
                        <div class="tag" data-tag="neon">Neon</div>
                        <div class="tag" data-tag="flat">Flat Design</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gallery Grid (filtered results will appear here) -->
        <div class="gallery-results">
            <div class="gallery" id="gallery"></div>
            <div class="loading" id="loading" style="display:none;">Loading more...</div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script src="images.js"></script>
</body>
</html>