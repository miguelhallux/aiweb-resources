// Cartoons Gallery Script - SMART PRELOADING
console.log('🎨 Cartoons Gallery Script with smart preloading');

let currentFilter = {
    search: '',
    time: 'all',
    premium: false,
    tags: new Set(),
    showPremium: true
};

let displayedItems = 0;
const itemsPerLoad = 20;

const gallery = document.getElementById('gallery');
const searchInput = document.getElementById('searchInput');

// Intersection Observer para preload agressivo
const imageObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const img = entry.target;
            if (img.dataset.src) {
                // Criar nova imagem para forçar cache
                const tempImg = new Image();
                tempImg.onload = () => {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    img.style.opacity = '1';
                };
                tempImg.src = img.dataset.src;
                imageObserver.unobserve(img);
            }
        }
    });
}, {
    rootMargin: '400px' // Começa a carregar 400px ANTES de aparecer
});

function init() {
    if (typeof galleryItems === 'undefined') {
        setTimeout(init, 10);
        return;
    }
    
    console.log('✅ Loaded', galleryItems.length, 'items');
    
    setupEventListeners();
    filterAndRender();
}

function setupEventListeners() {
    if (searchInput) {
        let timeout;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                currentFilter.search = e.target.value.toLowerCase();
                resetAndFilter();
            }, 200);
        });
    }
    
    document.querySelectorAll('.chip[data-filter="time"]').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.chip[data-filter="time"]').forEach(c => c.classList.remove('is-active'));
            chip.classList.add('is-active');
            currentFilter.time = chip.dataset.value;
            resetAndFilter();
        });
    });
    
    const premiumSwitch = document.getElementById('premiumSwitch');
    if (premiumSwitch) {
        premiumSwitch.addEventListener('change', function() {
            currentFilter.showPremium = this.checked;
            resetAndFilter();
        });
    }
    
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
    
    // Scroll otimizado com requestAnimationFrame
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(() => {
                if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 800) {
                    loadMore();
                }
                ticking = false;
            });
            ticking = true;
        }
    }, { passive: true });
}

function getFilteredItems() {
    return galleryItems.filter(item => {
        if (currentFilter.search) {
            const s = currentFilter.search;
            if (!item.title.toLowerCase().includes(s) && 
                !item.description.toLowerCase().includes(s) &&
                !item.creator.toLowerCase().includes(s)) return false;
        }
        
        if (currentFilter.time !== 'all') {
            if (item.time !== currentFilter.time && item.time !== 'all') {
                const timeOrder = ['24h', '7d', '30d', '90d', 'all'];
                if (timeOrder.indexOf(item.time) < timeOrder.indexOf(currentFilter.time)) return false;
            }
        }
        
        if (!currentFilter.showPremium && item.premium) return false;
        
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
    
    if (filtered.length === 0) {
        gallery.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                <h3 style="font-size: 24px; color: #0b1220; margin-bottom: 12px;">🔍 No results found</h3>
                <p style="color: #64748b;">Try adjusting your filters</p>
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
    
    // Usar DocumentFragment para melhor performance
    const fragment = document.createDocumentFragment();
    
    toLoad.forEach(item => {
        fragment.appendChild(createCard(item));
    });
    
    gallery.appendChild(fragment);
    displayedItems += toLoad.length;
}

function createCard(item) {
    const div = document.createElement('div');
    div.className = 'gallery-item';
    
    let badge = '';
    if (item.badgeType === 'premium') {
        badge = '<div class="premium-badge">PREMIUM</div>';
    } else if (item.badgeType === 'new') {
        badge = '<div class="card-badge badge-new">NEW</div>';
    } else if (item.badgeType === 'updated') {
        badge = '<div class="card-badge badge-updated">UPDATED</div>';
    }
    
    // Usar data-src para lazy load inteligente
    div.innerHTML = `
        <img data-src="${item.image}" 
             alt="${item.title}" 
             class="gallery-item-image"
             style="opacity: 0; transition: opacity 0.3s ease;"
             onerror="this.src='assets/images/cartoons/img_cartoon_reference.png'; this.style.opacity='1';">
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
    
    // Observar imagem para preload
    const img = div.querySelector('.gallery-item-image');
    imageObserver.observe(img);
    
    div.onclick = (e) => {
        if (!e.target.closest('.like-btn, .copy-btn, .creator-link')) {
            location.href = `detail.php?id=${item.id}`;
        }
    };
    
    const copyBtn = div.querySelector('.copy-btn');
    copyBtn.onclick = (e) => {
        e.stopPropagation();
        navigator.clipboard.writeText(item.description || item.title);
        const orig = copyBtn.innerHTML;
        copyBtn.innerHTML = '✓ Copied!';
        copyBtn.classList.add('copied');
        setTimeout(() => {
            copyBtn.innerHTML = orig;
            copyBtn.classList.remove('copied');
        }, 2000);
    };
    
    const likeBtn = div.querySelector('.like-btn');
    likeBtn.onclick = (e) => {
        e.stopPropagation();
        likeBtn.classList.toggle('liked');
    };
    
    return div;
}

init();