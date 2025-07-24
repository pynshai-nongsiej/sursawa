/**
 * Sursawa Khasi Admin Dashboard JavaScript
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Handle form submissions via AJAX
    const ajaxForms = document.querySelectorAll('.ajax-form');
    ajaxForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitFormAjax(form);
        });
    });
    
    // Initialize data tables if present
    if (typeof $.fn.DataTable !== 'undefined' && document.querySelector('.data-table')) {
        $('.data-table').DataTable({
            responsive: true,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search...",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)"
            }
        });
    }
    
    // Completely override delete button functionality
    function setupDeleteButtons() {
        // Find all delete buttons
        const deleteButtons = document.querySelectorAll('.delete-btn');
        
        deleteButtons.forEach(button => {
            // Remove all existing event listeners
            const newButton = button.cloneNode(true);
            button.parentNode.replaceChild(newButton, button);
            
            // Add our own click handler
            newButton.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const id = this.dataset.id;
                const name = this.dataset.name || 'this item';
                
                if (confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
                    console.log('Initiating delete for ID:', id);
                    
                    // Show loading state
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                    this.disabled = true;
                    
                    // Make the request to the correct API endpoint with action in URL
                    fetch(`/admin/api/news.php?action=delete&id=${id}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        credentials: 'same-origin'  // Important for session cookies
                    })
                    .then(response => response.text())
                    .then(text => {
                        console.log('Raw response:', text);
                        try {
                            const data = JSON.parse(text);
                            if (data.success) {
                                // Remove the row from the table
                                const row = document.querySelector(`tr[id$="-${id}"]`);
                                if (row) row.remove();
                                showAlert('Item deleted successfully', 'success');
                            } else {
                                throw new Error(data.message || 'Failed to delete item');
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            showAlert('Error deleting item: ' + (e.message || 'Unknown error'), 'danger');
                        }
                    })
                    .catch(error => {
                        console.error('Delete error:', error);
                        showAlert('Error: ' + (error.message || 'Could not complete the request'), 'danger');
                    })
                    .finally(() => {
                        // Reset button state
                        this.innerHTML = originalHtml;
                        this.disabled = false;
                    });
                }
                
                return false;
            };
        });
    }
    
    // Run on page load
    setupDeleteButtons();
    
    // Re-run if content is loaded dynamically
    if (typeof $ !== 'undefined') {
        $(document).ajaxComplete(setupDeleteButtons);
    }
    
    // Handle image previews
    const imageInputs = document.querySelectorAll('.image-input');
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const preview = document.getElementById(this.dataset.preview);
            if (preview && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
});

/**
 * Submit a form via AJAX
 * @param {HTMLFormElement} form - The form element to submit
 */
function submitFormAjax(form) {
    // Show loading spinner
    showSpinner();
    
    // Create FormData object
    const formData = new FormData(form);
    
    // Get form action and method
    const action = form.getAttribute('action');
    const method = form.getAttribute('method') || 'POST';
    
    // Send AJAX request
    fetch(action, {
        method: method,
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Hide loading spinner
        hideSpinner();
        
        // Handle response
        if (data.success) {
            // Show success message
            showAlert(data.message, 'success');
            
            // Reset form if specified
            if (form.dataset.reset === 'true') {
                form.reset();
            }
            
            // Redirect if specified
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1000);
            }
            
            // Reload data if specified
            if (form.dataset.reload === 'true') {
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } else {
            // Show error message
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        // Hide loading spinner
        hideSpinner();
        
        // Show error message
        showAlert('An error occurred while processing your request. Please try again.', 'danger');
        console.error('Error:', error);
    });
}

/**
 * Delete an entity via AJAX
 * @param {string} id - The ID of the entity to delete
 * @param {string} type - The type of entity (artist, news, etc.)
 */
function deleteEntity(id, type) {
    // This function is kept for backward compatibility
    // The actual delete functionality is now handled inline in the button click handler
    console.warn('deleteEntity() is deprecated. Use the inline delete handler instead.');
}

/**
 * Show loading spinner
 */
function showSpinner() {
    // Create spinner if it doesn't exist
    if (!document.getElementById('loadingSpinner')) {
        const spinner = document.createElement('div');
        spinner.id = 'loadingSpinner';
        spinner.className = 'spinner-overlay';
        spinner.innerHTML = `
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
        `;
        document.body.appendChild(spinner);
    } else {
        document.getElementById('loadingSpinner').style.display = 'flex';
    }
}

/**
 * Hide loading spinner
 */
function hideSpinner() {
    const spinner = document.getElementById('loadingSpinner');
    if (spinner) {
        spinner.style.display = 'none';
    }
}

/**
 * Show alert message
 * @param {string} message - The message to display
 * @param {string} type - The type of alert (success, danger, warning, info)
 */
function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alertContainer');
    if (alertContainer) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        alertContainer.appendChild(alertDiv);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            alertDiv.classList.remove('show');
            setTimeout(() => alertDiv.remove(), 150);
        }, 5000);
    }
}

/**
 * Load data via AJAX
 * @param {string} url - The URL to fetch data from
 * @param {Function} callback - The callback function to handle the data
 */
function loadData(url, callback) {
    // Show loading spinner
    showSpinner();
    
    // Send AJAX request
    fetch(url)
    .then(response => response.json())
    .then(data => {
        // Hide loading spinner
        hideSpinner();
        
        // Call callback function with data
        callback(data);
    })
    .catch(error => {
        // Hide loading spinner
        hideSpinner();
        
        // Show error message
        showAlert('An error occurred while loading data. Please try again.', 'danger');
        console.error('Error:', error);
    });
}

/**
 * Format date string
 * @param {string} dateString - The date string to format
 * @returns {string} - The formatted date string
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}
