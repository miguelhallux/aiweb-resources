-- ============================================================================
-- Add "Hosting & Deploy" category to the AI Resources Library
-- (resources.php / resource_categories, resources tables)
--
-- This site's resource categories are fully data-driven: there is no PHP/JS
-- code to edit to add a category, it only needs a row in `resource_categories`
-- (see dashboard/resources.php, which does the same INSERT through the admin
-- panel). This script does the equivalent directly in SQL so it can be run
-- once against the production database, and is safe to re-run (each INSERT
-- is guarded so it won't create duplicates).
--
-- How to run: paste into phpMyAdmin's SQL tab (or `mysql < this_file.sql`)
-- against the site's database.
-- ============================================================================

-- 1) Category: Hosting & Deploy
--    Covers site/app hosting & deploy platforms (Netlify, Vercel, etc.),
--    not raw VM/GPU cloud providers.
INSERT INTO resource_categories (name, slug, icon, is_active, display_order)
SELECT 'Hosting & Deploy', 'hosting-deploy', '☁️', 1, 0
WHERE NOT EXISTS (
    SELECT 1 FROM resource_categories WHERE slug = 'hosting-deploy'
);

-- 2) Example resources for the new category
INSERT INTO resources (category_id, name, description, image_url, site_url, ranking, is_active)
SELECT c.id, r.name, r.description, '', r.site_url, r.ranking, 1
FROM resource_categories c
JOIN (
    SELECT 'Netlify' AS name,
           'Deploy static sites and web apps straight from Git, with global CDN, HTTPS and serverless functions built in.' AS description,
           'https://www.netlify.com/' AS site_url, 1 AS ranking
    UNION ALL
    SELECT 'Vercel',
           'Hosting and deploy platform built for frontend frameworks like Next.js, with instant previews and edge functions.',
           'https://vercel.com/', 2
    UNION ALL
    SELECT 'Cloudflare Pages',
           'Fast static site hosting on Cloudflare''s global network, paired with Workers for serverless logic.',
           'https://pages.cloudflare.com/', 3
    UNION ALL
    SELECT 'Render',
           'Unified cloud platform to host static sites, web services, and databases with automatic deploys from Git.',
           'https://render.com/', 4
    UNION ALL
    SELECT 'GitHub Pages',
           'Free static site hosting served directly from a GitHub repository, ideal for docs, portfolios, and demos.',
           'https://pages.github.com/', 5
) r
ON c.slug = 'hosting-deploy'
WHERE NOT EXISTS (
    SELECT 1 FROM resources ex
    WHERE ex.category_id = c.id AND ex.site_url = r.site_url
);
