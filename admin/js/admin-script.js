// Admin Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    
    // Sidebar toggle functionality
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Menu dropdown functionality
    const menuLinks = document.querySelectorAll('.menu-link[data-toggle]');
    
    menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetMenu = this.getAttribute('data-toggle');
            const menuItem = this.closest('.menu-item');
            const submenu = document.getElementById(targetMenu + '-menu');
            
            // Close other menus
            document.querySelectorAll('.menu-item.active').forEach(item => {
                if (item !== menuItem) {
                    item.classList.remove('active');
                }
            });
            
            // Toggle current menu
            menuItem.classList.toggle('active');
        });
    });
    
    // Sub-menu dropdown functionality (for nested menus)
    const subMenuLinks = document.querySelectorAll('.submenu a[data-toggle]');
    
    subMenuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetMenu = this.getAttribute('data-toggle');
            const subMenu = document.getElementById(targetMenu + '-menu');
            const parentLi = this.closest('li');
            
            // Toggle submenu visibility
            if (subMenu.style.maxHeight === '200px') {
                subMenu.style.maxHeight = '0';
                parentLi.classList.remove('active');
            } else {
                // Close other submenus at same level
                const siblingSubmenus = parentLi.parentElement.querySelectorAll('.submenu');
                siblingSubmenus.forEach(menu => {
                    if (menu !== subMenu) {
                        menu.style.maxHeight = '0';
                    }
                });
                
                subMenu.style.maxHeight = '200px';
                parentLi.classList.add('active');
            }
        });
    });
    
    // File upload functionality
    const uploadArea = document.querySelector('.upload-area');
    const fileInput = document.querySelector('#media-upload');
    
    if (uploadArea && fileInput) {
        // Click to upload
        uploadArea.addEventListener('click', function() {
            fileInput.click();
        });
        
        // Drag and drop functionality
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            handleFileUpload(files);
        });
        
        // File input change
        fileInput.addEventListener('change', function() {
            const files = this.files;
            handleFileUpload(files);
        });
    }
    
    // Handle file upload
    function handleFileUpload(files) {
        if (files.length === 0) return;
        
        const formData = new FormData();
        for (let i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }
        
        // Show loading
        showLoading('Uploading files...');
        
        fetch('ajax/upload-media.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert('Files uploaded successfully!', 'success');
                // Refresh media list or update UI
                if (typeof refreshMediaList === 'function') {
                    refreshMediaList();
                }
            } else {
                showAlert('Upload failed: ' + data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showAlert('Upload failed: ' + error.message, 'error');
        });
    }
    
    // Form submission with AJAX
    const ajaxForms = document.querySelectorAll('.ajax-form');
    
    ajaxForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const action = this.getAttribute('action') || 'ajax/form-handler.php';
            
            showLoading('Processing...');
            
            fetch(action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showAlert(data.message, 'success');
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showAlert('Error: ' + error.message, 'error');
            });
        });
    });
    
    // Delete confirmation
    const deleteButtons = document.querySelectorAll('.delete-btn');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const itemName = this.getAttribute('data-name') || 'this item';
            const url = this.getAttribute('href');
            
            if (confirm(`Are you sure you want to delete "${itemName}"? This action cannot be undone.`)) {
                window.location.href = url;
            }
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
    
    // Rich text editor initialization (if available)
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '.rich-editor',
            height: 400,
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste code help wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help'
        });
    }
    
    // Data tables initialization (if available)
    if (typeof DataTable !== 'undefined') {
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            new DataTable(table, {
                pageSize: 10,
                searchable: true,
                sortable: true
            });
        });
    }
    
    // Auto-save functionality for forms
    const autoSaveForms = document.querySelectorAll('.auto-save');
    
    autoSaveForms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            input.addEventListener('input', debounce(function() {
                autoSave(form);
            }, 2000));
        });
    });
    
    function autoSave(form) {
        const formData = new FormData(form);
        formData.append('auto_save', '1');
        
        fetch('ajax/auto-save.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Draft saved', 'info', 2000);
            }
        })
        .catch(error => {
            console.log('Auto-save failed:', error);
        });
    }
    
    // Search functionality
    const searchInputs = document.querySelectorAll('.search-input');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', debounce(function() {
            const query = this.value;
            const target = this.getAttribute('data-target');
            
            if (query.length >= 2) {
                performSearch(query, target);
            } else {
                clearSearch(target);
            }
        }, 300));
    });
    
    function performSearch(query, target) {
        fetch(`ajax/search.php?q=${encodeURIComponent(query)}&target=${target}`)
        .then(response => response.json())
        .then(data => {
            updateSearchResults(data.results, target);
        })
        .catch(error => {
            console.log('Search failed:', error);
        });
    }
    
    function updateSearchResults(results, target) {
        const container = document.querySelector(`[data-search-results="${target}"]`);
        if (container) {
            container.innerHTML = results;
        }
    }
    
    function clearSearch(target) {
        const container = document.querySelector(`[data-search-results="${target}"]`);
        if (container) {
            container.innerHTML = '';
        }
    }
});

// Utility functions
function showLoading(message = 'Loading...') {
    const loading = document.createElement('div');
    loading.className = 'loading-overlay';
    loading.innerHTML = `
        <div class="loading-content">
            <div class="spinner"></div>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.querySelector('.loading-overlay');
    if (loading) {
        loading.remove();
    }
}

function showAlert(message, type = 'info', duration = 5000) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.innerHTML = message;
    
    const container = document.querySelector('.content-area') || document.body;
    container.insertBefore(alert, container.firstChild);
    
    if (duration > 0) {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, duration);
    }
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Global functions for external use
window.adminJS = {
    showLoading,
    hideLoading,
    showAlert,
    debounce
};