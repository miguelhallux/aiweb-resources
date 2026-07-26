const galleryItems = [
    {
          id: 1,
          title: "Urban Reflection in Dramatic Light",
          description: "Dramatic, ultra-realistic close-up in black and white with high-contrast cinematic lighting from the...",
          image: "https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?w=300&h=300&fit=crop",
          likes: "1.0k",
          creator: "@tariqHasanSyed",
          premium: false
    },
    {
          id: 2,
          title: "Black & White",
          description: "",
          image: "https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=300&h=300&fit=crop",
          likes: "688",
          creator: "BKD",
          premium: true
    },
    {
          id: 3,
          title: "Honey & Fire",
          description: "",
          image: "https://images.unsplash.com/photo-1511884642898-4c92249e20b6?w=300&h=300&fit=crop",
          likes: "663",
          creator: "BKD",
          premium: true
    },
    {
          id: 4,
          title: "Retrato editorial masculino premium",
          description: "Studio portrait of a confident man sitting on a modern beige armchair with wooden legs...",
          image: "https://images.unsplash.com/photo-1530268729831-4be0ea3f5d10?w=300&h=300&fit=crop",
          likes: "518",
          creator: "@edferreirajr",
          premium: false
    },
    {
          id: 5,
          title: "Submerged",
          description: "Hyper-realistic, ultra-detailed close-up portrait showing only the left half...",
          image: "https://images.unsplash.com/photo-1551895557-5b2fb8a0ae38?w=300&h=300&fit=crop",
          likes: "419",
          creator: "@_raffanascimento",
          premium: false
    },
    {
          id: 6,
          title: "Monochrome Strength",
          description: "",
          image: "https://images.unsplash.com/photo-1504681869696-d977211a34f4?w=300&h=300&fit=crop",
          likes: "383",
          creator: "BKD",
          premium: true
    },
    {
          id: 7,
          title: "Gini",
          description: "Maintain the same face and person. Hyper-realistic cinematic...",
          image: "https://images.unsplash.com/photo-1534528741775-53a8323c3f5b?w=300&h=300&fit=crop",
          likes: "372",
          creator: "Gemini",
          premium: false
    },
    {
          id: 8,
          title: "Blue Dreams of Morocco 🇲🇦",
          description: "",
          image: "https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=300&h=300&fit=crop",
          likes: "371",
          creator: "BKD",
          premium: true
    },
    {
          id: 9,
          title: "cinematic potrait",
          description: "",
          image: "https://images.unsplash.com/photo-1524634126442-357e0eac6b14?w=300&h=300&fit=crop",
          likes: "314",
          creator: "BKD",
          premium: true
    },
    {
          id: 10,
          title: "A cinematic urban portrait",
          description: "A cinematic urban portrait of me, keeping my real face unchanged. I am sitting casually...",
          image: "https://images.unsplash.com/photo-1488426862026-56bde64d8673?w=300&h=300&fit=crop",
          likes: "307",
          creator: "@hahibomarov",
          premium: false
    },
    {
          id: 11,
          title: "Vintage Watercolor Paintings",
          description: "",
          image: "https://images.unsplash.com/photo-1561070791-2526d30994b5?w=300&h=300&fit=crop",
          likes: "286",
          creator: "BKD",
          premium: true
    },
    {
          id: 12,
          title: "Urban Noir Portrait",
          description: "",
          image: "https://images.unsplash.com/photo-1552058149-f4c9bab94cea?w=300&h=300&fit=crop",
          likes: "279",
          creator: "BKD",
          premium: true
    }
  ];

function renderGallery() {
    const gallery = document.getElementById('gallery');
    
    galleryItems.forEach((item, index) => {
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
          
          gallery.appendChild(galleryItem);
    });
  
    attachEventListeners();
}

function attachEventListeners() {
    document.querySelectorAll('.like-btn').forEach(btn => {
          btn.addEventListener('click', handleLike);
    });
  
    document.querySelectorAll('.copy-btn').forEach(btn => {
          btn.addEventListener('click', handleCopy);
    });
  
    const menuBtn = document.querySelector('.menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', handleMenuClick);
    }
  
    document.querySelectorAll('.nav-link').forEach(link => {
          link.addEventListener('click', handleNavClick);
    });
  
    document.querySelectorAll('.gallery-item').forEach(item => {
          item.addEventListener('click', handleGalleryItemClick);
    });
}

function handleLike(e) {
    e.stopPropagation();
    const btn = e.currentTarget;
    
    if (btn.classList.contains('liked')) {
          btn.classList.remove('liked');
          const [emoji, likes] = btn.textContent.split(' ');
          const newLikes = parseInt(likes) - 1;
          btn.textContent = `❤️ ${newLikes}`;
    } else {
          btn.classList.add('liked');
          const [emoji, likes] = btn.textContent.split(' ');
          const newLikes = parseInt(likes) + 1;
          btn.textContent = `❤️ ${newLikes}`;
    }
    
    showNotification(`Prompt liked! ❤️`);
}

function handleCopy(e) {
    e.stopPropagation();
    const btn = e.currentTarget;
    const id = btn.getAttribute('data-id');
    const item = galleryItems.find(i => i.id == id);
    
    navigator.clipboard.writeText(item.description || item.title).then(() => {
          btn.classList.add('copied');
          const originalText = btn.textContent;
          btn.textContent = '✓ Copied';
          
          setTimeout(() => {
                  btn.classList.remove('copied');
                  btn.textContent = '📋 Copy prompt';
          }, 2000);
          
          showNotification('Prompt copied to clipboard! 📋');
    });
}

function handleMenuClick() {
    showNotification('Menu opened 📱');
}

function handleNavClick(e) {
    e.preventDefault();
    const linkText = e.target.textContent;
    
    document.querySelectorAll('.nav-link').forEach(link => {
          link.classList.remove('active');
    });
    
    e.target.classList.add('active');
    
    showNotification(`Navigating to ${linkText}`);
}

function handleGalleryItemClick(e) {
    if (e.target.classList.contains('like-btn') || 
        e.target.classList.contains('copy-btn') ||
        e.target.classList.contains('creator-link')) {
          return;
    }
    
    const galleryItem = e.currentTarget;
    const likeBtn = galleryItem.querySelector('.like-btn');
    const itemId = likeBtn.getAttribute('data-id');
    
    // Redirect to detail page
    window.location.href = `detail.php?id=${itemId}`;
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
          notification.style.animation = 'slideOutDown 0.3s ease';
          setTimeout(() => {
                  notification.remove();
          }, 300);
    }, 2000);
}

document.addEventListener('DOMContentLoaded', function() {
    renderGallery();
    console.log('🍌 Banana Prompts loaded successfully!');
});