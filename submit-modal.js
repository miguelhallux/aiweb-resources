// submit-modal.js - DYNAMIC tags from database (works with ANY tag_type structure)

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('manualSubmitForm');
    const categorySelect = document.getElementById('promptCategory');
    const tagsContainer = document.getElementById('dynamic-tags-container');
    
    /**
     * Carregar tags quando muda a categoria
     */
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const categoryId = this.value;
            
            if (!categoryId) {
                clearAllTags();
                return;
            }
            
            // Carregar tags da API
            loadTagsFromAPI(categoryId);
        });
    }
    
    /**
     * Carregar tags via AJAX da base de dados
     */
    function loadTagsFromAPI(categoryId) {
        fetch(`get-tags-by-category.php?category_id=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.tags) {
                    renderTagsCompletely(data.tags);
                } else {
                    console.error('Erro ao carregar tags:', data.error);
                    clearAllTags();
                }
            })
            .catch(error => {
                console.error('Erro AJAX:', error);
                clearAllTags();
            });
    }
    
    /**
     * Renderizar TODOS os tipos de tags dinamicamente
     * Funciona com QUALQUER tag_type da BD!
     */
    function renderTagsCompletely(tags) {
        if (!tagsContainer) return;
        
        // Limpar container
        tagsContainer.innerHTML = '';
        
        // Criar um grupo para cada tag_type
        Object.keys(tags).forEach(tagType => {
            const tagValues = tags[tagType];
            
            if (!tagValues || tagValues.length === 0) return;
            
            // Criar grupo
            const group = document.createElement('div');
            group.className = 'form-group';
            group.style.marginBottom = '20px';
            
            // Criar label (título do grupo)
            const label = document.createElement('label');
            label.textContent = formatTagTypeLabel(tagType);
            label.style.fontSize = '14px';
            label.style.fontWeight = '600';
            label.style.color = '#0b1220';
            label.style.display = 'block';
            label.style.marginBottom = '12px';
            
            // Criar grid de checkboxes
            const grid = document.createElement('div');
            grid.className = 'checkbox-grid';
            
            // Adicionar checkboxes
            tagValues.forEach(value => {
                const checkboxCard = createCheckboxCard(tagType, value);
                grid.appendChild(checkboxCard);
            });
            
            // Montar grupo
            group.appendChild(label);
            group.appendChild(grid);
            
            // Adicionar ao container
            tagsContainer.appendChild(group);
        });
    }
    
    /**
     * Criar checkbox card verde
     */
    function createCheckboxCard(tagType, value) {
        const id = `tag_${slugify(tagType)}_${slugify(value)}`;
        const displayName = value; // Já vem formatado da BD como tag_label
        
        // Create label wrapper (the green card)
        const label = document.createElement('label');
        label.className = 'checkbox-card';
        label.setAttribute('for', id);
        
        // Create hidden checkbox input
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.id = id;
        checkbox.name = `tag_${tagType}[]`;
        checkbox.value = value;
        checkbox.setAttribute('data-tag-type', tagType);
        checkbox.onchange = function() { toggleCard(this); };
        
        // Create text div
        const textDiv = document.createElement('div');
        textDiv.className = 'checkbox-text';
        textDiv.textContent = displayName;
        
        // Create check icon
        const checkDiv = document.createElement('div');
        checkDiv.className = 'checkbox-check';
        checkDiv.textContent = '✓';
        
        // Append all
        label.appendChild(checkbox);
        label.appendChild(textDiv);
        label.appendChild(checkDiv);
        
        return label;
    }
    
    /**
     * Formatar label do tag_type
     */
    function formatTagTypeLabel(tagType) {
        return tagType
            .split('_')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }
    
    /**
     * Slugify
     */
    function slugify(text) {
        return text.toString().toLowerCase()
            .replace(/\s+/g, '_')
            .replace(/[^\w\-]+/g, '')
            .replace(/\_\_+/g, '_')
            .replace(/^_+/, '')
            .replace(/_+$/, '');
    }
    
    /**
     * Limpar todas as tags
     */
    function clearAllTags() {
        if (tagsContainer) {
            tagsContainer.innerHTML = '';
        }
    }
    
    /**
     * Handle form submission
     */
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Submitting...';
            submitBtn.disabled = true;
            
            const formData = new FormData(form);
            
            // Coletar AI models
            const aiModels = Array.from(
                document.querySelectorAll('input[name="ai_models[]"]:checked')
            ).map(cb => cb.value);
            
            formData.delete('ai_models[]');
            aiModels.forEach(model => {
                formData.append('ai_models[]', model);
            });
            
            // Coletar TODAS as tags (dinâmicas)
            const allCheckboxes = document.querySelectorAll('#dynamic-tags-container input[type="checkbox"]:checked');
            
            // Agrupar por tag_type
            const tagsByType = {};
            allCheckboxes.forEach(checkbox => {
                const tagType = checkbox.getAttribute('data-tag-type');
                const value = checkbox.value;
                
                if (!tagsByType[tagType]) {
                    tagsByType[tagType] = [];
                }
                tagsByType[tagType].push(value);
            });
            
            // Enviar como comma-separated
            Object.keys(tagsByType).forEach(tagType => {
                formData.set(tagType, tagsByType[tagType].join(','));
            });
            
            try {
                const response = await fetch('submit_prompt.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('✓ ' + result.message);
                    form.reset();
                    
                    // Fechar popup
                    const popup = document.getElementById('submitPopup');
                    if (popup) {
                        popup.classList.remove('active');
                        document.body.style.overflow = '';
                    }
                    
                    // Limpar tags
                    clearAllTags();
                    
                    // Limpar checkboxes selecionados
                    document.querySelectorAll('.checkbox-card.selected').forEach(card => {
                        card.classList.remove('selected');
                    });
                } else {
                    alert('✗ Error: ' + result.error);
                }
            } catch (error) {
                alert('✗ Submission failed: ' + error.message);
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });
    }
    
    // Handle image inputs
    const imageFileInput = document.getElementById('promptImageFile');
    const imageUrlInput = document.getElementById('promptImage');
    
    if (imageFileInput && imageUrlInput) {
        imageFileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                imageUrlInput.value = '';
            }
        });
        
        imageUrlInput.addEventListener('input', function() {
            if (this.value) {
                imageFileInput.value = '';
            }
        });
    }
});

/**
 * Toggle checkbox card (função global)
 */
function toggleCard(checkbox) {
    const card = checkbox.closest('.checkbox-card');
    if (checkbox.checked) {
        card.classList.add('selected');
    } else {
        card.classList.remove('selected');
    }
}