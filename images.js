// Sample gallery data
const galleryItems = [
    {
          id: 1,
          title: "Urban Reflection in Dramatic Light",
          description: "Dramatic, ultra-realistic close-up in black and white with high-contrast cinematic lighting from the side.",
          image: "https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?w=300&h=300&fit=crop",
          likes: "1.0k",
          creator: "@tariqHasanSyed",
          premium: false,
          tags: ["realistic", "cinematic", "photography", "portrait"],
          time: "24h"
    },
    {
          id: 2,
          title: "Black & White Minimalist",
          description: "Minimalist black and white portrait with dramatic lighting.",
          image: "https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=300&h=300&fit=crop",
          likes: "688",
          creator: "BKD",
          premium: true,
          tags: ["minimalist", "portrait", "photography"],
          time: "7d"
    },
    {
          id: 3,
          title: "Honey & Fire",
          description: "Warm toned portrait with golden hour lighting.",
          image: "https://images.unsplash.com/photo-1511884642898-4c92249e20b6?w=300&h=300&fit=crop",
          likes: "663",
          creator: "BKD",
          premium: true,
          tags: ["portrait", "vibrant", "photography"],
          time: "7d"
    },
    {
          id: 4,
          title: "Editorial Fashion Portrait",
          description: "Studio portrait with professional lighting.",
          image: "https://images.unsplash.com/photo-1530268729831-4be0ea3f5d10?w=300&h=300&fit=crop",
          likes: "518",
          creator: "@edferreirajr",
          premium: false,
          tags: ["fashion", "portrait", "corporate"],
          time: "30d"
    },
    {
          id: 5,
          title: "Submerged Art",
          description: "Hyper-realistic underwater portrait.",
          image: "https://images.unsplash.com/photo-1551895557-5b2fb8a0ae38?w=300&h=300&fit=crop",
          likes: "419",
          creator: "@_raffanascimento",
          premium: false,
          tags: ["surreal", "cinematic", "portrait"],
          time: "24h"
    },
    {
          id: 6,
          title: "Monochrome Strength",
          description: "Powerful black and white portrait.",
          image: "https://images.unsplash.com/photo-1504681869696-d977211a34f4?w=300&h=300&fit=crop",
          likes: "383",
          creator: "BKD",
          premium: true,
          tags: ["portrait", "photography"],
          time: "90d"
    }
];

// Filter state
let filters = {
    search: '',
    time: 'all',
    premium: false,
    tags: []
};

// Initialize page
document.addEventListener('DOMContentLoaded', () => {
    setupFilterListeners();
    renderGallery();
});

// Setup all filter listeners
function setupFilterListeners() {
    // Search input
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', (e) => {
        filters.search = e.target.value.toLowerCase();
        renderGallery();
    });

    // Time chips
    document.querySelectorAll('.chip[data-filter="time"]').forEach(chip => {
        chip.addEventListener('click', () => {
            // Remove active from all time chips
            document.querySelectorAll('.chip[data-filter="time"]').forEach(c => {
                c.classList.remove('is-active');
            });
            // Add active to clicked chip
            chip.classList.add('is-active');
            filters.time = chip.getAttribute('data-value');
            renderGallery();
        });
    });

    // Premium chip
    document.querySelector('.chip[data-filter="premium"]').addEventListener('click', (e) => {
        e.currentTarget.classList.toggle('is-active');
        filters.premium = e.currentTarget.classList.contains('is-active');
        renderGallery();
    });

    // Tag chips
    document.querySelectorAll('.tag').forEach(tag => {
        tag.addEventListener('click', () => {
            const tagValue = tag.getAttribute('data-tag');
            tag.classList.toggle('is-active');
            
            if (tag.classList.contains('is-active')) {
                if (!filters.tags.includes(tagValue)) {
                    filters.tags.push(tagValue);
                }
            } else {
                filters.tags = filters.tags.filter(t => t !== tagValue);
            }
            
            renderGallery();
        });
    });
}

// Filter items based on current filters
function filterItems() {
    return galleryItems.filter(item => {
        // Search filter
        if (filters.search) {
            const searchableText = `${item.title} ${item.creator} ${item.description}`.toLowerCase();
            if (!searchableText.includes(filters.search)) {
                return false;
            }
        }

        // Time filter
        if (filters.time !== 'all') {
            if (item.time !== filters.time) {
                return false;
            }
        }

        // Premium filter
        if (filters.premium && !item.premium) {
            return false;
        }

        // Tags filter
        if (filters.tags.length > 0) {
            const hasMatchingTag = filters.tags.some(tag => item.tags.includes(tag));
            if (!hasMatchingTag) {
                return false;
            }
        }

        return true;
    });
}

// Render gallery
function renderGallery() {
    const gallery = document.getElementById('gallery');
    const filteredItems = filterItems();
    
    gallery.innerHTML = '';
    
    if (filteredItems.length === 0) {
        gallery.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px; color: var(--muted);">
                <p style="font-size: 16px; margin-bottom: 8px;">No results found</p>
                <p style="font-size: 14px;">Try adjusting your filters or search terms</p>
            </div>
        `;
        return;
    }
    
    filteredItems.forEach(item => {
        const galleryItem = document.createElement('div');
        galleryItem.className = 'gallery-item';
        
        const premiumBadge = item.premium ? '<div class="premium-badge">Premium</div>' : '';
        
        galleryItem.innerHTML = `
            <img src="${item.image}" alt="${item.title}" class="gallery-item-image" loading="lazy">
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
        
        gallery.appendChild(galleryItem);
    });
    
    // Attach copy button listeners
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const id = btn.getAttribute('data-id');
            const item = galleryItems.find(i => i.id == id);
            
            navigator.clipboard.writeText(item.description || item.title).then(() => {
                // Store original content
                const originalHTML = btn.innerHTML;
                
                // Change to "Copied!"
                btn.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Copied!
                `;
                btn.classList.add('copied');
                
                // Revert after 2 seconds
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.classList.remove('copied');
                }, 2000);
                
                showNotification('Prompt copied to clipboard! 📋');
            });
        });
    });
    
    // Attach like button listeners
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            btn.classList.toggle('liked');
            showNotification('Prompt liked! ❤️');
        });
    });
}

// Show notification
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

// Add CSS animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);