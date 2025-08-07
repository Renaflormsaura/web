document.addEventListener('DOMContentLoaded', function() {
    // Initialize the comment management system
    initCommentSystem();
});

function initCommentSystem() {
    // Initialize filtering functionality
    initFilterButtons();
    
    // Initialize comment action handlers
    initActionHandlers();
    
    // Initialize keyboard shortcuts
    initKeyboardShortcuts();
    
    // Initialize notification styles
    initNotificationStyles();
    
    // Update stats on page load
    updateCommentStats();
}

// Initialize filter buttons
function initFilterButtons() {
    const filterBtns = document.querySelectorAll('.filter-btn');
    const commentItems = document.querySelectorAll('.comment-item');
    
    if (!filterBtns.length) return;
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.dataset.filter;
            
            // Update active button
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Filter comment items
            commentItems.forEach(item => {
                const shouldShow = filter === 'all' || item.dataset.status === filter;
                item.style.display = shouldShow ? '' : 'none';
            });
        });
    });
}

// Initialize action handlers
function initActionHandlers() {
    document.addEventListener('click', function(e) {
        const target = e.target;
        const commentId = target.dataset.id;
        
        // Return early if no comment ID (except for modal actions)
        if (!commentId && !target.closest('.modal, .reply-modal, .edit-modal')) return;
        
        // Handle different button actions
        if (target.matches('.approve-btn')) {
            handleApproveAction(commentId);
        } else if (target.matches('.unapprove-btn')) {
            handleUnapproveAction(commentId);
        } else if (target.matches('.spam-btn')) {
            handleSpamAction(commentId);
        } else if (target.matches('.delete-btn')) {
            handleDeleteAction(commentId);
        } else if (target.matches('.reply-btn')) {
            handleReplyAction(commentId);
        } else if (target.matches('.edit-btn')) {
            handleEditAction(commentId);
        }
        // Handle modal close actions
        else if (target.matches('.close-modal-btn, .close-reply-btn')) {
            closeAllModals();
        } else if (target.matches('.close-edit-btn')) {
            closeEditModal();
        }
    });
}

// Action handlers
function handleApproveAction(commentId) {
    updateCommentStatus(commentId, 'approved');
}

function handleUnapproveAction(commentId) {
    updateCommentStatus(commentId, 'pending');
}

function handleSpamAction(commentId) {
    updateCommentStatus(commentId, 'spam');
}

function handleDeleteAction(commentId) {
    deleteComment(commentId);
}

function handleReplyAction(commentId) {
    openReplyModal(commentId);
}

function handleEditAction(commentId) {
    openEditModal(commentId);
}

// Update comment status with improved error handling
function updateCommentStatus(commentId, status) {
    if (!commentId || !status) {
        showNotification('Invalid comment ID or status', 'error');
        return;
    }
    
    const commentItem = findCommentItem(commentId);
    if (!commentItem) {
        showNotification('Comment not found', 'error');
        return;
    }
    
    // Add loading state
    setLoadingState(commentItem, true);
    
    const requestData = {
        id: commentId,
        status: status
    };
    
    makeApiCall('ajax/update-comment-status.php', requestData)
        .then(data => {
            if (data.success) {
                updateCommentUI(commentItem, status);
                showNotification(`Comment ${status} successfully!`, 'success');
                updateCommentStats();
            } else {
                throw new Error(data.message || 'Unknown error occurred');
            }
        })
        .catch(error => {
            console.error('Error updating comment status:', error);
            showNotification(error.message || 'Error updating comment', 'error');
        })
        .finally(() => {
            setLoadingState(commentItem, false);
        });
}

// Delete comment with improved error handling
function deleteComment(commentId) {
    if (!commentId) {
        showNotification('Invalid comment ID', 'error');
        return;
    }
    
    if (!confirm('Are you sure you want to delete this comment? This action cannot be undone.')) {
        return;
    }
    
    const commentItem = findCommentItem(commentId);
    if (!commentItem) {
        showNotification('Comment not found', 'error');
        return;
    }
    
    setLoadingState(commentItem, true);
    
    makeApiCall('ajax/delete-comment.php', { id: commentId })
        .then(data => {
            if (data.success) {
                removeCommentWithAnimation(commentItem);
                showNotification('Comment deleted successfully!', 'success');
                updateCommentStats();
            } else {
                throw new Error(data.message || 'Unknown error occurred');
            }
        })
        .catch(error => {
            console.error('Error deleting comment:', error);
            showNotification(error.message || 'Error deleting comment', 'error');
            setLoadingState(commentItem, false);
        });
}

// Utility functions
function findCommentItem(commentId) {
    const element = document.querySelector(`[data-id="${commentId}"]`);
    return element ? element.closest('.comment-item') : null;
}

function setLoadingState(element, isLoading) {
    if (!element) return;
    
    if (isLoading) {
        element.classList.add('loading');
    } else {
        element.classList.remove('loading');
    }
}

function updateCommentUI(commentItem, status) {
    if (!commentItem || !status) return;
    
    // Update data attribute and class
    commentItem.dataset.status = status;
    commentItem.className = `comment-item ${status}`;
    
    // Update status badge
    const statusBadge = commentItem.querySelector('.comment-status');
    if (statusBadge) {
        statusBadge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        statusBadge.className = `comment-status status-${status}`;
    }
    
    // Update action buttons
    updateActionButtons(commentItem, status);
}

function removeCommentWithAnimation(commentItem) {
    if (!commentItem) return;
    
    commentItem.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    commentItem.style.opacity = '0';
    commentItem.style.transform = 'translateX(-20px)';
    
    setTimeout(() => {
        if (commentItem.parentNode) {
            commentItem.remove();
        }
    }, 300);
}

// Improved API call function
async function makeApiCall(url, data) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('API call failed:', error);
        throw error;
    }
}

// Update action buttons based on status
function updateActionButtons(commentItem, status) {
    const actionsDiv = commentItem.querySelector('.comment-actions');
    if (!actionsDiv) return;
    
    const commentIdElement = commentItem.querySelector('[data-id]');
    if (!commentIdElement) return;
    
    const commentId = commentIdElement.dataset.id;
    
    // Clear existing buttons
    actionsDiv.innerHTML = '';
    
    // Define button configurations
    const buttonConfigs = getButtonConfigs(status, commentId);
    
    // Create and append buttons
    buttonConfigs.forEach(config => {
        const button = createButton(config);
        actionsDiv.appendChild(button);
    });
}

function getButtonConfigs(status, commentId) {
    const configs = [];
    
    if (status !== 'approved') {
        configs.push({
            class: 'btn btn-sm btn-success approve-btn',
            text: status === 'spam' ? 'Not Spam' : 'Approve',
            dataId: commentId
        });
    }
    
    if (status !== 'pending') {
        configs.push({
            class: 'btn btn-sm btn-warning unapprove-btn',
            text: 'Unapprove',
            dataId: commentId
        });
    }
    
    configs.push({
        class: 'btn btn-sm btn-primary reply-btn',
        text: 'Reply',
        dataId: commentId
    });
    
    if (status !== 'spam') {
        configs.push({
            class: 'btn btn-sm btn-secondary edit-btn',
            text: 'Edit',
            dataId: commentId
        });
        
        configs.push({
            class: 'btn btn-sm btn-danger spam-btn',
            text: 'Spam',
            dataId: commentId
        });
    }
    
    configs.push({
        class: 'btn btn-sm btn-danger delete-btn',
        text: status === 'spam' ? 'Delete Permanently' : 'Delete',
        dataId: commentId
    });
    
    return configs;
}

function createButton(config) {
    const button = document.createElement('button');
    button.className = config.class;
    button.textContent = config.text;
    button.dataset.id = config.dataId;
    button.type = 'button'; // Prevent form submission
    return button;
}

// Modal functions
function openReplyModal(commentId) {
    if (!commentId) {
        showNotification('Invalid comment ID', 'error');
        return;
    }
    
    const commentItem = findCommentItem(commentId);
    if (!commentItem) {
        showNotification('Comment not found', 'error');
        return;
    }
    
    const commentData = extractCommentData(commentItem);
    if (!commentData.author || !commentData.text) {
        showNotification('Unable to load comment data', 'error');
        return;
    }
    
    const modal = getOrCreateReplyModal();
    populateReplyModal(modal, commentId, commentData);
    showModal(modal);
}

function extractCommentData(commentItem) {
    const authorElement = commentItem.querySelector('.comment-author');
    const emailElement = commentItem.querySelector('.comment-email');
    const textElement = commentItem.querySelector('.comment-text');
    const websiteLink = commentItem.querySelector('.comment-website a');
    
    return {
        author: authorElement ? authorElement.textContent.trim() : '',
        email: emailElement ? emailElement.textContent.trim() : '',
        text: textElement ? (textElement.textContent || textElement.innerText).trim() : '',
        website: websiteLink ? websiteLink.href : ''
    };
}

function getOrCreateReplyModal() {
    let modal = document.getElementById('reply-modal');
    if (!modal) {
        modal = createReplyModal();
        document.body.appendChild(modal);
    }
    return modal;
}

function createReplyModal() {
    const modal = document.createElement('div');
    modal.id = 'reply-modal';
    modal.className = 'reply-modal';
    modal.innerHTML = `
        <div class="reply-modal-content">
            <div class="reply-modal-header">
                <h3 class="reply-modal-title">Reply to Comment</h3>
                <button type="button" class="close-modal-btn" aria-label="Close">&times;</button>
            </div>
            <div class="original-comment">
                <div class="original-comment-header"></div>
                <div class="original-comment-text"></div>
            </div>
            <form class="reply-form">
                <input type="hidden" id="reply-comment-id">
                <div class="form-group">
                    <textarea id="reply-text" placeholder="Write your reply..." required rows="4"></textarea>
                </div>
                <div class="reply-form-actions">
                    <button type="button" class="btn btn-secondary close-reply-btn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Reply</button>
                </div>
            </form>
        </div>
    `;
    
    // Add event listeners
    setupModalEventListeners(modal, closeAllModals, submitReply);
    
    return modal;
}

function populateReplyModal(modal, commentId, commentData) {
    const headerElement = modal.querySelector('.original-comment-header');
    const textDisplayElement = modal.querySelector('.original-comment-text');
    const idInput = modal.querySelector('#reply-comment-id');
    const replyTextarea = modal.querySelector('#reply-text');
    
    if (headerElement) headerElement.textContent = `Reply to ${commentData.author}:`;
    if (textDisplayElement) textDisplayElement.textContent = commentData.text;
    if (idInput) idInput.value = commentId;
    if (replyTextarea) {
        replyTextarea.value = '';
        setTimeout(() => replyTextarea.focus(), 100);
    }
}

function openEditModal(commentId) {
    if (!commentId) {
        showNotification('Invalid comment ID', 'error');
        return;
    }
    
    const commentItem = findCommentItem(commentId);
    if (!commentItem) {
        showNotification('Comment not found', 'error');
        return;
    }
    
    const commentData = extractCommentData(commentItem);
    if (!commentData.author || !commentData.email || !commentData.text) {
        showNotification('Unable to load comment data', 'error');
        return;
    }
    
    const modal = getOrCreateEditModal();
    populateEditModal(modal, commentId, commentData);
    showModal(modal);
}

function getOrCreateEditModal() {
    let modal = document.getElementById('edit-modal');
    if (!modal) {
        modal = createEditModal();
        document.body.appendChild(modal);
    }
    return modal;
}

function createEditModal() {
    const modal = document.createElement('div');
    modal.id = 'edit-modal';
    modal.className = 'edit-modal';
    modal.innerHTML = `
        <div class="edit-modal-content">
            <div class="reply-modal-header">
                <h3 class="reply-modal-title">Edit Comment</h3>
                <button type="button" class="close-modal-btn" aria-label="Close">&times;</button>
            </div>
            <form class="edit-form">
                <input type="hidden" id="edit-comment-id">
                <div class="form-group">
                    <label for="edit-name">Name: <span class="required">*</span></label>
                    <input type="text" id="edit-name" required>
                </div>
                <div class="form-group">
                    <label for="edit-email">Email: <span class="required">*</span></label>
                    <input type="email" id="edit-email" required>
                </div>
                <div class="form-group">
                    <label for="edit-website">Website:</label>
                    <input type="url" id="edit-website" placeholder="https://example.com">
                </div>
                <div class="form-group">
                    <label for="edit-comment">Comment: <span class="required">*</span></label>
                    <textarea id="edit-comment" required rows="6"></textarea>
                </div>
                <div class="edit-form-actions">
                    <button type="button" class="btn btn-secondary close-edit-btn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Comment</button>
                </div>
            </form>
        </div>
    `;
    
    // Add event listeners
    setupModalEventListeners(modal, closeEditModal, submitEdit);
    
    return modal;
}

function populateEditModal(modal, commentId, commentData) {
    const fields = {
        '#edit-comment-id': commentId,
        '#edit-name': commentData.author,
        '#edit-email': commentData.email,
        '#edit-website': commentData.website,
        '#edit-comment': commentData.text
    };
    
    Object.entries(fields).forEach(([selector, value]) => {
        const element = modal.querySelector(selector);
        if (element) {
            element.value = value || '';
        }
    });
    
    // Focus first input
    const nameInput = modal.querySelector('#edit-name');
    if (nameInput) {
        setTimeout(() => nameInput.focus(), 100);
    }
}

function setupModalEventListeners(modal, closeCallback, submitCallback) {
    const closeBtn = modal.querySelector('.close-modal-btn');
    const cancelBtn = modal.querySelector('.close-reply-btn, .close-edit-btn');
    const form = modal.querySelector('.reply-form, .edit-form');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', closeCallback);
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeCallback);
    }
    
    if (form) {
        form.addEventListener('submit', submitCallback);
    }
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeCallback();
        }
    });
}

function showModal(modal) {
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
    }
}

function closeAllModals() {
    closeReplyModal();
    closeEditModal();
}

function closeReplyModal() {
    const modal = document.getElementById('reply-modal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = ''; // Restore scrolling
    }
}

function closeEditModal() {
    const modal = document.getElementById('edit-modal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = ''; // Restore scrolling
    }
}

// Submit reply with improved validation and error handling
async function submitReply(event) {
    event.preventDefault();
    
    const commentId = document.getElementById('reply-comment-id')?.value;
    const replyText = document.getElementById('reply-text')?.value?.trim();
    
    if (!commentId) {
        showNotification('Comment ID missing', 'error');
        return;
    }
    
    if (!replyText) {
        showNotification('Please enter a reply', 'error');
        return;
    }
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    setButtonLoadingState(submitBtn, true, 'Sending...');
    
    try {
        const data = await makeApiCall('ajax/reply-comment.php', {
            comment_id: commentId,
            reply_text: replyText
        });
        
        if (data.success) {
            showNotification('Reply sent successfully!', 'success');
            closeReplyModal();
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    } catch (error) {
        console.error('Error sending reply:', error);
        showNotification(error.message || 'Error sending reply', 'error');
    } finally {
        setButtonLoadingState(submitBtn, false, 'Send Reply');
    }
}

// Submit edit with improved validation and error handling
async function submitEdit(event) {
    event.preventDefault();
    
    const formData = getEditFormData();
    
    if (!formData.id) {
        showNotification('Comment ID missing', 'error');
        return;
    }
    
    if (!formData.name || !formData.email || !formData.comment) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    setButtonLoadingState(submitBtn, true, 'Updating...');
    
    try {
        const data = await makeApiCall('ajax/edit-comment.php', formData);
        
        if (data.success) {
            updateEditedCommentInDOM(formData);
            showNotification('Comment updated successfully!', 'success');
            closeEditModal();
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    } catch (error) {
        console.error('Error updating comment:', error);
        showNotification(error.message || 'Error updating comment', 'error');
    } finally {
        setButtonLoadingState(submitBtn, false, 'Update Comment');
    }
}

function getEditFormData() {
    return {
        id: document.getElementById('edit-comment-id')?.value,
        name: document.getElementById('edit-name')?.value?.trim(),
        email: document.getElementById('edit-email')?.value?.trim(),
        website: document.getElementById('edit-website')?.value?.trim(),
        comment: document.getElementById('edit-comment')?.value?.trim()
    };
}

function updateEditedCommentInDOM(formData) {
    const commentItem = findCommentItem(formData.id);
    if (!commentItem) return;
    
    // Update comment elements
    const authorElement = commentItem.querySelector('.comment-author');
    const emailElement = commentItem.querySelector('.comment-email');
    const textElement = commentItem.querySelector('.comment-text');
    
    if (authorElement) authorElement.textContent = formData.name;
    if (emailElement) emailElement.textContent = formData.email;
    if (textElement) textElement.innerHTML = escapeHtml(formData.comment).replace(/\n/g, '<br>');
    
    // Update website
    updateWebsiteDisplay(commentItem, formData.website);
}

function updateWebsiteDisplay(commentItem, website) {
    const metaDiv = commentItem.querySelector('.comment-meta');
    let websiteSpan = commentItem.querySelector('.comment-website');
    
    if (website) {
        if (!websiteSpan && metaDiv) {
            websiteSpan = document.createElement('span');
            websiteSpan.className = 'comment-website';
            metaDiv.appendChild(websiteSpan);
        }
        if (websiteSpan) {
            websiteSpan.innerHTML = ` Website: <a href="${escapeHtml(website)}" target="_blank" rel="noopener">${escapeHtml(website)}</a>`;
        }
    } else if (websiteSpan) {
        websiteSpan.remove();
    }
}

function setButtonLoadingState(button, isLoading, text) {
    if (!button) return;
    
    button.disabled = isLoading;
    button.textContent = text;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Bulk actions with improved error handling
function bulkApprove() {
    performBulkAction('approve', 'approved', 'Are you sure you want to approve all visible comments?');
}

function bulkSpam() {
    performBulkAction('spam', 'spam', 'Are you sure you want to mark all visible comments as spam?');
}

function bulkDelete() {
    if (!confirm('Are you sure you want to permanently delete all visible comments? This action cannot be undone.')) {
        return;
    }
    
    const commentIds = getVisibleCommentIds();
    if (commentIds.length === 0) {
        showNotification('No comments to delete', 'info');
        return;
    }
    
    bulkDeleteComments(commentIds);
}

function performBulkAction(actionName, status, confirmMessage) {
    if (!confirm(confirmMessage)) return;
    
    const commentIds = getVisibleCommentIds();
    if (commentIds.length === 0) {
        showNotification(`No comments to ${actionName}`, 'info');
        return;
    }
    
    bulkUpdateStatus(commentIds, status, `${actionName.charAt(0).toUpperCase() + actionName.slice(1)}ing comments...`);
}

function getVisibleCommentIds() {
    const visibleComments = document.querySelectorAll('.comment-item:not([style*="display: none"])');
    return Array.from(visibleComments)
        .map(item => item.querySelector('[data-id]')?.dataset.id)
        .filter(id => id);
}

// Bulk update status
async function bulkUpdateStatus(commentIds, status, loadingMessage) {
    if (!commentIds.length) return;
    
    showNotification(loadingMessage, 'info');
    
    try {
        const data = await makeApiCall('ajax/bulk-update-comments.php', {
            ids: commentIds,
            status: status
        });
        
        if (data.success) {
            commentIds.forEach(id => {
                const commentItem = findCommentItem(id);
                if (commentItem) {
                    updateCommentUI(commentItem, status);
                }
            });
            
            showNotification(`${commentIds.length} comments ${status} successfully!`, 'success');
            updateCommentStats();
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    } catch (error) {
        console.error('Error in bulk update:', error);
        showNotification(error.message || 'Error updating comments', 'error');
    }
}

// Bulk delete comments
async function bulkDeleteComments(commentIds) {
    if (!commentIds.length) return;
    
    showNotification('Deleting comments...', 'info');
    
    try {
        const data = await makeApiCall('ajax/bulk-delete-comments.php', {
            ids: commentIds
        });
        
        if (data.success) {
            commentIds.forEach(id => {
                const commentItem = findCommentItem(id);
                if (commentItem) {
                    removeCommentWithAnimation(commentItem);
                }
            });
            
            showNotification(`${commentIds.length} comments deleted successfully!`, 'success');
            updateCommentStats();
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    } catch (error) {
        console.error('Error in bulk delete:', error);
        showNotification(error.message || 'Error deleting comments', 'error');
    }
}

// Update comment stats
async function updateCommentStats() {
    const statsContainer = document.querySelector('.comment-stats');
    if (!statsContainer) return;
    
    try {
        const data = await makeApiCall('ajax/get-comment-stats.php', {});
        
        if (data.success && data.stats) {
            renderCommentStats(statsContainer, data.stats);
        }
    } catch (error) {
        console.error('Error updating stats:', error);
    }
}

function renderCommentStats(container, stats) {
    const total = Object.values(stats).reduce((sum, count) => sum + parseInt(count || 0), 0);
    
    container.innerHTML = `
        <span class="stat-item">Total: ${total}</span>
        <span class="stat-item approved">Approved: ${stats.approved || 0}</span>
        <span class="stat-item pending">Pending: ${stats.pending || 0}</span>
        <span class="stat-item spam">Spam: ${stats.spam || 0}</span>
    `;
}

// Notification system
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(n => n.remove());
    
    const notification = createNotification(message, type);
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        removeNotificationWithAnimation(notification);
    }, 5000);
}

function createNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${escapeHtml(message)}</span>
        <button class="notification-close" type="button" aria-label="Close">&times;</button>
    `;
    
    const closeBtn = notification.querySelector('.notification-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => removeNotificationWithAnimation(notification));
    }
    
    return notification;
}

function removeNotificationWithAnimation(notification) {
    if (!notification.parentElement) return;
    
    notification.style.animation = 'slideIn 0.3s ease reverse';
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 300);
}

function initNotificationStyles() {
    if (document.querySelector('#notification-styles')) return;
    
    const styles = document.createElement('style');
    styles.id = 'notification-styles';
    styles.textContent = `
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 6px;
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease;
            max-width: 400px;
            word-wrap: break-word;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .notification-success { 
            background: #d4edda; 
            color: #155724; 
            border-left: 4px solid #28a745; 
        }
        .notification-error { 
            background: #f8d7da; 
            color: #721c24; 
            border-left: 4px solid #dc3545; 
        }
        .notification-info { 
            background: #d1ecf1; 
            color: #0c5460; 
            border-left: 4px solid #17a2b8; 
        }
        .notification-close {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            opacity: 0.7;
            flex-shrink: 0;
            padding: 0;
            margin