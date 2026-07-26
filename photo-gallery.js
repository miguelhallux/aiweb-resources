// Photography Gallery Script
console.log('🎨 Photography Gallery Script loaded');

// Check if data exists
if (typeof galleryItems === 'undefined') {
    console.error('❌ galleryItems not defined!');
} else {
    console.log('✅ Found', galleryItems.length, 'items');
}

// State
let currentFilter = {
    search: '',
    time: 'all',
    premium: false,
    tags: new Set()
};

let displayedItems = 0;
const itemsPerLoad = 12;

// DOM Elements
const gallery = document.getElementById('gallery');
const searchInput = document.getElementById('searchInput');
const loading = document.getElementById('loading');

// Initialize
function init() {
    console.log('🚀 Initializing gallery...');
    
    if (!gallery) {
        console.error('❌ Gallery element not found!');
        return;
    }
    
    setupEventListeners();
    filterAndRender();
}

// Setup Event Listeners
function setupEventListeners() {
    // Search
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
    
    // Premium filter
    document.querySelectorAll('.chip[data-filter="premium"]').forEach(chip => {
        chip.addEventListener('click', () => {
            chip.classList.toggle('is-active');
            currentFilter.premium = chip.classList.contains('is-active');
            resetAndFilter();
        });
    });
    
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

// Filter items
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
                // Allow items to pass if their time category is within the selected range
                const timeOrder = ['24h', '7d', '30d', '90d', 'all'];
                const itemIndex = timeOrder.indexOf(item.time);
                const filterIndex = timeOrder.indexOf(currentFilter.time);
                if (itemIndex < filterIndex) return false;
            }
        }
        
        // Premium filter
        if (currentFilter.premium && !item.premium) return false;
        
        // Tag filters (AND logic - item must have ALL selected tags)
        if (currentFilter.tags.size > 0) {
            for (let tag of currentFilter.tags) {
                if (!item.tags.includes(tag)) return false;
            }
        }
        
        return true;
    });
}

// Reset and filter
function resetAndFilter() {
    displayedItems = 0;
    gallery.innerHTML = '';
    filterAndRender();
}

// Filter and render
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

// Load more items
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

// Create card HTML
function createCard(item) {
    const galleryItem = document.createElement('div');
    galleryItem.className = 'gallery-item';
    
    const premiumBadge = item.premium ? '<div class="premium-badge">Premium</div>' : '';
    
    galleryItem.innerHTML = `
        <img src="${item.image}" 
             alt="${item.title}" 
             class="gallery-item-image" 
             loading="lazy"
             onerror="this.src='assets/images/photo-art/img_photo_art_reference.png'">
        <div class="prompt-label">${item.title}</div>
        ${premiumBadge}
        <button class="like-btn" data-id="${item.id}">❤️ ${item.likes}</button>
        <div class="gallery-item-content">
            <div class="gallery-item-title">${item.title}</div>
            <div class="gallery-item-footer">
                <button class="copy-btn" data-id="${item.id}">📋 Copy prompt</button>
                <a href="#" class="creator-link">${item.creator}</a>
            </div>
        </div>
    `;
    
    // Add click to view detail
    galleryItem.addEventListener('click', (e) => {
        if (!e.target.classList.contains('like-btn') && 
            !e.target.classList.contains('copy-btn') &&
            !e.target.classList.contains('creator-link')) {
            window.location.href = `detail.php?id=${item.id}`;
        }
    });
    
    // Copy button listener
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
    
    // Like button listener
    const likeBtn = galleryItem.querySelector('.like-btn');
    likeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        likeBtn.classList.toggle('liked');
    });
    
    return galleryItem;
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}