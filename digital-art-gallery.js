// Digital Art Gallery Script WITH EXCLUSIVE BADGES + PREMIUM FILTER
console.log('🎨 Digital Art Gallery Script loaded (exclusive badges + premium filter)');

if (typeof galleryItems === 'undefined') {
    console.error('❌ galleryItems not defined!');
} else {
    console.log('✅ Found', galleryItems.length, 'items');
}

let currentFilter = {
    search: '',
    time: 'all',
    premium: false,
    tags: new Set(),
    showPremium: true  // NEW: Premium visibility toggle
};

let displayedItems = 0;
const itemsPerLoad = 12;

const gallery = document.getElementById('gallery');
const searchInput = document.getElementById('searchInput');
const loading = document.getElementById('loading');

function init() {
    console.log('🚀 Initializing gallery...');
    
    if (!gallery) {
        console.error('❌ Gallery element not found!');
        return;
    }
    
    setupEventListeners();
    filterAndRender();
}

function setupEventListeners() {
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            currentFilter.search = e.target.value.toLowerCase();
            resetAndFilter();
        });
    }
    
    // Time filters
    document.querySelectorAll('.chip[data-filter="time"]').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.chip[data-filter="time"]').forEach(c => c.classList.remove('is-active'));
            chip.classList.add('is-active');
            currentFilter.time = chip.dataset.value;
            resetAndFilter();
        });
    });
    
    // Premium chip filter (old style - mantido para compatibilidade)
    document.querySelectorAll('.chip[data-filter="premium"]').forEach(chip => {
        chip.addEventListener('click', () => {
            chip.classList.toggle('is-active');
            currentFilter.premium = chip.classList.contains('is-active');
            resetAndFilter();
        });
    });
    
    // NEW: Premium switch toggle
    const premiumSwitch = document.getElementById('premiumSwitch');
    if (premiumSwitch) {
        premiumSwitch.addEventListener('change', function() {
            currentFilter.showPremium = this.checked;
            console.log('🔘 Premium visibility:', currentFilter.showPremium);
            resetAndFilter();
        });
    }
    
    // Tag filters
    document.querySelectorAll('.tag[data-tag]').forEach(tag => {
        tag.addEventListener('click', () => {
            const tagValue = tag.dataset.tag;
            
            if (currentFilter.tags.has(tagValue)) {
                currentFilter.tags.delete(tagValue);
                tag.classList.remove('is-active');
            } else {
                currentFilter.tags.add(tagValue);
                tag.classList.add('is-active');
            }
            
            resetAndFilter();
        });
    });
    
    // Infinite scroll
    window.addEventListener('scroll', () => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 500) {
            loadMore();
        }
    });
}

function getFilteredItems() {
    return galleryItems.filter(item => {
        // Search filter
        if (currentFilter.search) {
            const searchLower = currentFilter.search;
            const matchTitle = item.title.toLowerCase().includes(searchLower);
            const matchDesc = item.description.toLowerCase().includes(searchLower);
            const matchCreator = item.creator.toLowerCase().includes(searchLower);
            
            if (!matchTitle && !matchDesc && !matchCreator) return false;
        }
        
        // Time filter
        if (currentFilter.time !== 'all') {
            if (item.time !== currentFilter.time && item.time !== 'all') {
                const timeOrder = ['24h', '7d', '30d', '90d', 'all'];
                const itemIndex = timeOrder.indexOf(item.time);
                const filterIndex = timeOrder.indexOf(currentFilter.time);
                if (itemIndex < filterIndex) return false;
            }
        }
        
        // Premium filter (old chip style)
        if (currentFilter.premium && !item.premium) return false;
        
        // NEW: Hide premium if switch is OFF
        if (!currentFilter.showPremium && item.premium) {
            return false;
        }
        
        // Tag filters
        if (currentFilter.tags.size > 0) {
            for (let tag of currentFilter.tags) {
                if (!item.tags.includes(tag)) return false;
            }
        }
        
        return true;
    });
}

function resetAndFilter() {
    displayedItems = 0;
    gallery.innerHTML = '';
    filterAndRender();
}

function filterAndRender() {
    const filtered = getFilteredItems();
    console.log('🔍 Filtered:', filtered.length, 'items');
    
    if (filtered.length === 0) {
        gallery.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                <h3 style="font-size: 24px; color: #0b1220; margin-bottom: 12px;">🔍 No results found</h3>
                <p style="color: #64748b;">Try adjusting your filters or search term</p>
            </div>
        `;
        return;
    }
    
    loadMore(filtered);
}

function loadMore(filtered = null) {
    if (!filtered) filtered = getFilteredItems();
    
    const toLoad = filtered.slice(displayedItems, displayedItems + itemsPerLoad);
    
    if (toLoad.length === 0) return;
    
    toLoad.forEach(item => {
        const card = createCard(item);
        gallery.appendChild(card);
    });
    
    displayedItems += toLoad.length;
    console.log('📦 Loaded', toLoad.length, 'items. Total displayed:', displayedItems);
}

function createCard(item) {
    const galleryItem = document.createElement('div');
    galleryItem.className = 'gallery-item';
    
    // BADGE EXCLUSIVO - Apenas 1 badge por card!
    // Prioridade: PREMIUM > NEW > UPDATED
    let badge = '';
    if (item.badgeType === 'premium') {
        badge = '<div class="premium-badge">PREMIUM</div>';
    } else if (item.badgeType === 'new') {
        badge = '<div class="card-badge badge-new">NEW</div>';
    } else if (item.badgeType === 'updated') {
        badge = '<div class="card-badge badge-updated">UPDATED</div>';
    }
    
    galleryItem.innerHTML = `
        <img src="${item.image}" 
             alt="${item.title}" 
             class="gallery-item-image" 
             loading="lazy"
             onerror="this.src='assets/images/digital art/img_digital_art_reference.png'">
        <div class="prompt-label">${item.title}</div>
        ${badge}
        <button class="like-btn" data-id="${item.id}">❤️ ${item.likes}</button>
        <div class="gallery-item-content">
            <div class="gallery-item-title">${item.title}</div>
            <div class="gallery-item-footer">
                <button class="copy-btn" data-id="${item.id}">📋 Copy prompt</button>
                <a href="#" class="creator-link">${item.creator}</a>
            </div>
        </div>
    `;
    
    // Click no card inteiro (exceto botões)
    galleryItem.addEventListener('click', (e) => {
        if (!e.target.classList.contains('like-btn') && 
            !e.target.classList.contains('copy-btn') &&
            !e.target.classList.contains('creator-link')) {
            window.location.href = `detail.php?id=${item.id}`;
        }
    });
    
    // Copy button
    const copyBtn = galleryItem.querySelector('.copy-btn');
    copyBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        navigator.clipboard.writeText(item.description || item.title).then(() => {
            const originalHTML = copyBtn.innerHTML;
            copyBtn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                Copied!
            `;
            copyBtn.classList.add('copied');
            
            setTimeout(() => {
                copyBtn.innerHTML = originalHTML;
                copyBtn.classList.remove('copied');
            }, 2000);
        });
    });
    
    // Like button
    const likeBtn = galleryItem.querySelector('.like-btn');
    likeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        likeBtn.classList.toggle('liked');
    });
    
    return galleryItem;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}