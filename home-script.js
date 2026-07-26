// HOME SCRIPT - Carregar prompts da BD com DEBUG
console.log('🎨 Home script loading...');

const categories = [
    { slug: 'photo', galleryId: 'photoGallery' },
    { slug: 'cartoons', galleryId: 'cartoonsGallery' },
    { slug: 'vectors', galleryId: 'vectorsGallery' },
    { slug: 'digital-art', galleryId: 'digitalartGallery' },
    { slug: 'logos', galleryId: 'logosGallery' },
    { slug: 'publicity', galleryId: 'publicityGallery' },
    { slug: 'videos', galleryId: 'videosGallery' }
];

async function loadPrompts(category, galleryId, limit = 3) {
    const gallery = document.getElementById(galleryId);
    
    if (!gallery) {
        console.error('❌ Gallery element not found:', galleryId);
        return;
    }
    
    console.log(`🔍 Loading ${category} into ${galleryId}...`);
    
    // Loading state
    gallery.innerHTML = '<div style="text-align:center;padding:40px;color:#64748b">Loading...</div>';
    
    try {
        const url = `get_prompts.php?category=${category}&limit=${limit}`;
        console.log(`📡 Fetching: ${url}`);
        
        const response = await fetch(url);
        const data = await response.json();
        
        console.log(`📦 Response for ${category}:`, data);
        
        if (!data.success) {
            console.error(`❌ API error for ${category}:`, data.error || 'Unknown error');
            gallery.innerHTML = '<div style="text-align:center;padding:40px;color:#ef4444">API Error</div>';
            return;
        }
        
        if (!data.prompts || data.prompts.length === 0) {
            console.warn(`⚠️ No prompts found for ${category}`);
            gallery.innerHTML = '<div style="text-align:center;padding:40px;color:#64748b">No prompts yet</div>';
            return;
        }
        
        console.log(`✅ Found ${data.prompts.length} prompts for ${category}`);
        
        // Log first prompt details
        if (data.prompts[0]) {
            console.log('First prompt details:', {
                id: data.prompts[0].id,
                title: data.prompts[0].title,
                image_url: data.prompts[0].image_url,
                category_slug: data.prompts[0].category_slug
            });
        }
        
        // Render prompts
        gallery.innerHTML = '';
        
        data.prompts.forEach((prompt, index) => {
            const card = createGalleryItem(prompt);
            gallery.appendChild(card);
            console.log(`✓ Card ${index + 1} rendered:`, prompt.title);
        });
        
        console.log(`✅ ${category} gallery complete!`);
        
        // Attach event listeners
        attachEventListeners(gallery);
        
    } catch (error) {
        console.error(`❌ Error loading ${category}:`, error);
        gallery.innerHTML = `<div style="text-align:center;padding:40px;color:#ef4444">Error: ${error.message}</div>`;
    }
}

function createGalleryItem(prompt) {
    const item = document.createElement('div');
    item.className = 'gallery-item';
    
    // Mapeamento correto dos nomes de ficheiros de referência
    const refMap = {
        'cartoons': 'cartoon',
        'digital-art': 'digital_art',
        'photo': 'photo',
        'vectors': 'vector',
        'logos': 'logo',
        'publicity': 'publicity',
        'videos': 'video'
    };
    
    const refName = refMap[prompt.category_slug] || prompt.category_slug.replace(/-/g, '_');
    const fallbackImg = `assets/images/${prompt.category_slug}/img_${refName}_reference.png`;
    
    // Determine image source
    let imgSrc = prompt.image_url;
    
    console.log('Image check:', {
        original: prompt.image_url,
        isEmpty: !imgSrc || imgSrc === '' || imgSrc === 'null',
        category: prompt.category_slug,
        refName: refName,
        fallback: fallbackImg
    });
    
    if (!imgSrc || imgSrc === '' || imgSrc === 'null' || imgSrc === null) {
        imgSrc = fallbackImg;
        console.log('→ Using fallback:', imgSrc);
    } else {
        console.log('→ Using URL:', imgSrc);
    }
    
    const premiumBadge = prompt.is_premium == 1 ? '<div class="premium-badge">Premium</div>' : '';
    
    item.innerHTML = `
        <img src="${imgSrc}" 
             alt="${escapeHtml(prompt.title)}" 
             class="gallery-item-image" 
             loading="lazy"
             onerror="console.error('Image failed:', this.src); this.src='${fallbackImg}';">
        <div class="prompt-label">${escapeHtml(prompt.title)}</div>
        ${premiumBadge}
        <button class="like-btn" data-id="${prompt.id}">❤️ ${formatNumber(prompt.likes_count || 0)}</button>
        <div class="gallery-item-content">
            <div class="gallery-item-title">${escapeHtml(prompt.title)}</div>
            <div class="gallery-item-footer">
                <button class="copy-btn" data-id="${prompt.id}" data-description="${escapeHtml(prompt.description)}">📋 Copy prompt</button>
                <a href="detail.php?id=${prompt.id}" class="creator-link" onclick="event.stopPropagation()">@${escapeHtml(prompt.username || 'user')}</a>
            </div>
        </div>
    `;
    
    // Add click to view detail
    item.addEventListener('click', (e) => {
        if (!e.target.classList.contains('like-btn') && 
            !e.target.closest('.copy-btn') &&
            !e.target.closest('.creator-link')) {
            window.location.href = `detail.php?id=${prompt.id}`;
        }
    });
    
    return item;
}

function attachEventListeners(container) {
    container.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', handleLike);
    });
    
    container.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', handleCopy);
    });
}

function handleLike(e) {
    e.stopPropagation();
    const btn = e.currentTarget;
    const promptId = btn.getAttribute('data-id');
    
    fetch('like.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'prompt_id=' + promptId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.classList.toggle('liked', data.liked);
            btn.innerHTML = `❤️ ${formatNumber(data.likes_count)}`;
            showNotification(data.liked ? 'Prompt liked! ❤️' : 'Like removed');
        }
    })
    .catch(error => {
        console.error('Like error:', error);
        showNotification('Error processing like');
    });
}

function handleCopy(e) {
    e.stopPropagation();
    const btn = e.currentTarget;
    const description = btn.getAttribute('data-description');
    
    if (description) {
        navigator.clipboard.writeText(description).then(() => {
            const originalHTML = btn.innerHTML;
            
            btn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                Copied!
            `;
            btn.classList.add('copied');
            
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.classList.remove('copied');
            }, 2000);
            
            showNotification('Prompt copied to clipboard! 📋');
        });
    }
}

function showNotification(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background-color: #0e172b;
        color: white;
        padding: 16px 24px;
        border-radius: 12px;
        font-size: 14px;
        z-index: 1000;
        animation: slideInUp 0.3s ease;
        box-shadow: 0 8px 24px rgba(8, 16, 40, 0.2);
    `;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateY(20px)';
        notification.style.transition = 'all 0.3s ease';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 2000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatNumber(num) {
    num = parseInt(num) || 0;
    if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM Ready - Starting gallery load...');
    
    categories.forEach(cat => {
        console.log(`📂 Queueing ${cat.slug}...`);
        loadPrompts(cat.slug, cat.galleryId, 3);
    });
    
    console.log('🎨 Aiweb Prompts initialization complete!');
});