<?php $page = 'videos'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Videos — Banana Prompts</title>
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
        <div class="badge">VIDEO PROMPTS GALLERY</div>
        <h1 class="h1">AI-generated video prompts and animations.</h1>
        <p class="lead">Explore prompts for AI video generation from short clips to full animations. Discover cinematic sequences, motion graphics, and dynamic visual stories created with text-to-video AI.</p>

        <!-- Filter Card -->
        <div class="filterCard">
            <!-- Card Header -->
            <div class="filterTop">
                <div class="filterBadge">REFINE GALLERY</div>
                <h2 class="filterTitle">Filter videos by style and purpose</h2>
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
                <!-- Video Styles -->
                <div class="group">
                    <h3 class="groupTitle">Video Styles</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="cinematic">Cinematic</div>
                        <div class="tag" data-tag="animation">Animation</div>
                        <div class="tag" data-tag="motion-graphics">Motion Graphics</div>
                        <div class="tag" data-tag="realistic">Realistic</div>
                        <div class="tag" data-tag="abstract">Abstract</div>
                        <div class="tag" data-tag="stop-motion">Stop Motion</div>
                        <div class="tag" data-tag="timelapse">Timelapse</div>
                        <div class="tag" data-tag="slow-motion">Slow Motion</div>
                    </div>
                </div>

                <!-- Content Types -->
                <div class="group">
                    <h3 class="groupTitle">Content Types</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="commercial">Commercial</div>
                        <div class="tag" data-tag="social-media">Social Media</div>
                        <div class="tag" data-tag="explainer">Explainer Video</div>
                        <div class="tag" data-tag="music-video">Music Video</div>
                        <div class="tag" data-tag="intro">Intro/Outro</div>
                        <div class="tag" data-tag="transition">Transitions</div>
                        <div class="tag" data-tag="loop">Loop</div>
                        <div class="tag" data-tag="trailer">Trailer</div>
                    </div>
                </div>

                <!-- Camera Movement -->
                <div class="group">
                    <h3 class="groupTitle">Camera Movement</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="pan">Pan</div>
                        <div class="tag" data-tag="zoom">Zoom</div>
                        <div class="tag" data-tag="tracking">Tracking Shot</div>
                        <div class="tag" data-tag="drone">Drone Shot</div>
                        <div class="tag" data-tag="static">Static</div>
                        <div class="tag" data-tag="handheld">Handheld</div>
                        <div class="tag" data-tag="orbit">Orbit</div>
                        <div class="tag" data-tag="flythrough">Flythrough</div>
                    </div>
                </div>

                <!-- Themes -->
                <div class="group">
                    <h3 class="groupTitle">Themes</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="nature">Nature</div>
                        <div class="tag" data-tag="urban">Urban</div>
                        <div class="tag" data-tag="fantasy">Fantasy</div>
                        <div class="tag" data-tag="sci-fi">Sci-Fi</div>
                        <div class="tag" data-tag="product">Product</div>
                        <div class="tag" data-tag="food">Food</div>
                        <div class="tag" data-tag="travel">Travel</div>
                        <div class="tag" data-tag="tech">Technology</div>
                    </div>
                </div>

                <!-- Duration -->
                <div class="group">
                    <h3 class="groupTitle">Duration</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="short">Short (< 5s)</div>
                        <div class="tag" data-tag="medium">Medium (5-15s)</div>
                        <div class="tag" data-tag="long">Long (> 15s)</div>
                    </div>
                </div>

                <!-- Mood & Tone -->
                <div class="group">
                    <h3 class="groupTitle">Mood & Tone</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="energetic">Energetic</div>
                        <div class="tag" data-tag="calm">Calm</div>
                        <div class="tag" data-tag="dramatic">Dramatic</div>
                        <div class="tag" data-tag="playful">Playful</div>
                        <div class="tag" data-tag="epic">Epic</div>
                        <div class="tag" data-tag="mysterious">Mysterious</div>
                        <div class="tag" data-tag="uplifting">Uplifting</div>
                    </div>
                </div>

                <!-- AI Models -->
                <div class="group">
                    <h3 class="groupTitle">AI Models</h3>
                    <div class="tagWrap">
                        <div class="tag" data-tag="sora">Sora</div>
                        <div class="tag" data-tag="runway">Runway</div>
                        <div class="tag" data-tag="pika">Pika</div>
                        <div class="tag" data-tag="stable-video">Stable Video</div>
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