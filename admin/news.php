<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    // For testing purposes, we'll set a default admin user
    // In production, this should be removed and proper login should be implemented
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['role'] = 'admin';
}

// Get news articles from database
try {
    $sql = "SELECT n.*, u.username as author_username 
            FROM news n 
            LEFT JOIN users u ON n.user_id = u.id 
            ORDER BY n.created_at DESC";
    $news = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error
    error_log("Database error: " . $e->getMessage());
    
    // Set empty array for news
    $news = [];
}

// Include header
include 'includes/header.php';
?>

<!-- News Content -->
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">News Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewsModal">
            <i class="fas fa-plus fa-sm text-white-50 me-2"></i>Add News Article
        </button>
    </div>

    <!-- News Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All News Articles</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Created At</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news as $article): ?>
                        <tr id="news-<?php echo $article['id']; ?>" data-id="<?php echo $article['id']; ?>">
                            <td><?php echo $article['id']; ?></td>
                            <td><?php echo htmlspecialchars($article['title']); ?></td>
                            <td><?php 
                                $author = !empty($article['author']) ? $article['author'] : 
                                        (!empty($article['author_username']) ? $article['author_username'] : 'Unknown');
                                echo htmlspecialchars($author); 
                            ?></td>
                            <td><?php echo date('M d, Y', strtotime($article['created_at'])); ?></td>
                            <td>
                                <span class="badge <?php 
                                    if ($article['status'] == 'published') echo 'bg-success';
                                    elseif ($article['status'] == 'draft') echo 'bg-warning';
                                    else echo 'bg-secondary';
                                ?>">
                                    <?php echo ucfirst($article['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info view-news" 
                                        data-id="<?php echo $article['id']; ?>" 
                                        data-bs-toggle="modal" data-bs-target="#viewNewsModal">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-primary edit-news" 
                                        data-id="<?php echo $article['id']; ?>" 
                                        data-bs-toggle="modal" data-bs-target="#editNewsModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger delete-news" 
                                        data-id="<?php echo $article['id']; ?>" 
                                        data-title="<?php echo htmlspecialchars($article['title']); ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($news)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No news articles found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add News Modal -->
<div class="modal fade" id="addNewsModal" tabindex="-1" aria-labelledby="addNewsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addNewsModalLabel">Add News Article</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addNewsForm" class="ajax-form" action="api/news.php" method="post" enctype="multipart/form-data" data-reset="true">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="author" class="form-label">Author Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="author" name="author" required>
                        </div>
                        <div class="col-md-6">
                            <label for="date_published" class="form-label">Publish Date & Time</label>
                            <input type="datetime-local" class="form-control" id="date_published" name="date_published" value="<?php echo date('Y-m-d\TH:i'); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="content" name="content" rows="10" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="image" class="form-label">Featured Image</label>
                        <input type="file" class="form-control image-input" id="image" name="image" data-preview="image-preview">
                        <div class="mt-2">
                            <img id="image-preview" class="image-preview" style="display: none;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add News Article</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit News Modal -->
<div class="modal fade" id="editNewsModal" tabindex="-1" aria-labelledby="editNewsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editNewsModalLabel">Edit News Article</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editNewsForm" class="ajax-form" action="api/news.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="edit_title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_title" name="title" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_author" class="form-label">Author Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_author" name="author" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="archived">Archived</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_date_published" class="form-label">Publish Date & Time</label>
                                <input type="datetime-local" class="form-control" id="edit_date_published" name="date_published">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_content" class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="edit_content" name="content" rows="10" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_image" class="form-label">Featured Image</label>
                        <input type="file" class="form-control image-input" id="edit_image" name="image" data-preview="edit-image-preview">
                        <div class="mt-2">
                            <img id="edit-image-preview" class="image-preview">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update News Article</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View News Modal -->
<div class="modal fade" id="viewNewsModal" tabindex="-1" aria-labelledby="viewNewsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewNewsModalLabel">News Article Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <img id="view_image" class="img-fluid rounded" style="max-height: 300px;">
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 id="view_title"></h3>
                    <span id="view_status_badge" class="badge"></span>
                </div>
                
                <div class="d-flex justify-content-between text-muted mb-4">
                    <div>
                        <i class="fas fa-user me-1"></i> <span id="view_author"></span>
                    </div>
                    <div>
                        <i class="fas fa-calendar me-1"></i> <span id="view_date_published"></span>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div id="view_content" class="news-content"></div>
                </div>
                
                <div class="row text-muted">
                    <div class="col-md-6">
                        <p><strong>Created:</strong> <span id="view_created_at"></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Last Updated:</strong> <span id="view_updated_at"></span></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="view_edit_button">Edit</button>
            </div>
        </div>
    </div>
</div>

<script>
// Document ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize TinyMCE for rich text editing if available
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '#content, #edit_content',
            height: 400,
            menubar: false,
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste code help wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
        });
    }
    
    // Handle edit news button
    const editButtons = document.querySelectorAll('.edit-news');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const newsId = this.dataset.id;
            
            // Show loading spinner
            showSpinner();
            
            // Fetch news data
            fetch(`api/news.php?action=get&id=${newsId}`)
            .then(response => response.json())
            .then(data => {
                // Hide loading spinner
                hideSpinner();
                
                if (data.success) {
                    const news = data.data;
                    
                    // Set form values
                    document.getElementById('edit_id').value = news.id;
                    document.getElementById('edit_title').value = news.title;
                    document.getElementById('edit_author').value = news.author || '';
                    document.getElementById('edit_content').value = news.content;
                    document.getElementById('edit_status').value = news.status;
                    
                    // Set the publish date in the edit form
                    if (news.date_published) {
                        const datePublished = new Date(news.date_published);
                        const formattedDate = datePublished.toISOString().slice(0, 16);
                        document.getElementById('edit_date_published').value = formattedDate;
                    }
                    
                    // Set content
                    if (typeof tinymce !== 'undefined') {
                        tinymce.get('edit_content').setContent(news.content);
                    } else {
                        document.getElementById('edit_content').value = news.content;
                    }
                    
                    // Set the image if available
                    const imagePreview = document.getElementById('edit-image-preview');
                    if (news.image) {
                        imagePreview.src = news.image;
                        imagePreview.style.display = 'block';
                    } else {
                        imagePreview.style.display = 'none';
                    }
                    
                    // Set the author and published date
                    const authorNameElement = document.getElementById('view_author_name');
                    if (authorNameElement && news.author) {
                        authorNameElement.textContent = news.author;
                    }
                    
                    const datePublishedElement = document.getElementById('view_date_published');
                    if (datePublishedElement && news.date_published) {
                        const datePublished = new Date(news.date_published);
                        datePublishedElement.textContent = datePublished.toLocaleString();
                    }
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                // Hide loading spinner
                hideSpinner();
                
                showAlert('An error occurred while fetching news data.', 'danger');
                console.error('Error:', error);
            });
        });
    });
    
    // Handle view news button
    const viewButtons = document.querySelectorAll('.view-news');
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const newsId = this.dataset.id;
            
            // Show loading spinner
            showSpinner();
            
            // Fetch news data
            fetch(`api/news.php?action=get&id=${newsId}`)
            .then(response => response.json())
            .then(data => {
                // Hide loading spinner
                hideSpinner();
                
                if (data.success) {
                    const news = data.data;
                    
                    // Populate view modal
                    document.getElementById('view_title').textContent = news.title;
                    document.getElementById('view_author').textContent = news.author;
                    document.getElementById('view_content').innerHTML = news.content;
                    
                    // Set status badge
                    const statusBadge = document.getElementById('view_status_badge');
                    statusBadge.textContent = news.status.charAt(0).toUpperCase() + news.status.slice(1);
                    
                    if (news.status === 'published') {
                        statusBadge.className = 'badge bg-success';
                    } else if (news.status === 'draft') {
                        statusBadge.className = 'badge bg-warning';
                    } else {
                        statusBadge.className = 'badge bg-secondary';
                    }
                    
                    // Set author information
                    const authorImage = document.getElementById('view_author_image');
                    const authorName = document.getElementById('view_author_name');
                    
                    if (authorImage) {
                        if (news.author_image) {
                            authorImage.src = news.author_image.startsWith('http') ? news.author_image : '../uploads/profiles/' + news.author_image;
                            authorImage.style.display = 'inline-block';
                        } else {
                            authorImage.style.display = 'none';
                        }
                    }
                    
                    // Set author name
                    if (authorName) {
                        authorName.textContent = news.author || news.author_name || 'Unknown';
                    }
                    
                    // Format dates
                    document.getElementById('view_date_published').textContent = new Date(news.date_published).toLocaleString();
                    document.getElementById('view_created_at').textContent = new Date(news.created_at).toLocaleString();
                    document.getElementById('view_updated_at').textContent = new Date(news.updated_at).toLocaleString();
                    
                    // Set image if available
                    const imageElement = document.getElementById('view_image');
                    if (news.image) {
                        imageElement.src = news.image;
                        imageElement.style.display = 'block';
                    } else {
                        imageElement.style.display = 'none';
                    }
                    
                    // Set edit button action
                    document.getElementById('view_edit_button').onclick = function() {
                        // Close view modal
                        bootstrap.Modal.getInstance(document.getElementById('viewNewsModal')).hide();
                        
                        // Open edit modal
                        const editButton = document.querySelector(`.edit-news[data-id="${news.id}"]`);
                        if (editButton) {
                            editButton.click();
                        }
                    };
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                // Hide loading spinner
                hideSpinner();
                
                showAlert('An error occurred while fetching news data.', 'danger');
                console.error('Error:', error);
            });
        });
    });
    
    // Set current date as default for date_published
    const now = new Date();
    const formattedDate = now.toISOString().slice(0, 16);
    document.getElementById('date_published').value = formattedDate;
    
    // Handle delete news with AJAX
    document.querySelectorAll('.delete-news').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            
            if (confirm(`Are you sure you want to delete "${title}"? This action cannot be undone.`)) {
                // Show loading state
                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                // Send AJAX request with ID in both URL and body
                const formData = new URLSearchParams();
                formData.append('id', id);
                
                fetch(`/admin/api/news.php?action=delete&id=${id}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the row from the table
                        const row = document.querySelector(`tr[data-id="${id}"]`);
                        if (row) {
                            row.remove();
                            showAlert('News article deleted successfully', 'success');
                        }
                    } else {
                        showAlert(data.message || 'Failed to delete news article', 'danger');
                        // Reset button
                        this.innerHTML = originalHtml;
                        this.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred while deleting the news article', 'danger');
                    // Reset button
                    this.innerHTML = originalHtml;
                    this.disabled = false;
                });
            }
        });
    });
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
