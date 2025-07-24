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

// Get artists from database
try {
    $artists = $pdo->query("SELECT * FROM artists ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error
    error_log("Database error: " . $e->getMessage());
    
    // Set empty array for artists
    $artists = [];
}

// Include header
include 'includes/header.php';
?>

<!-- Artists Content -->
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Artists Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addArtistModal">
            <i class="fas fa-plus fa-sm text-white-50 me-2"></i>Add New Artist
        </button>
    </div>

    <!-- Artists Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Artists</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Genre</th>
                            <th>Location</th>
                            <th>Featured</th>
                            <th>Verified</th>
                            <th>Subscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($artists as $artist): ?>
                        <tr id="artist-<?php echo $artist['id']; ?>">
                            <td><?php echo $artist['id']; ?></td>
                            <td><?php echo htmlspecialchars($artist['name']); ?></td>
                            <td><?php echo htmlspecialchars($artist['genre'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($artist['location'] ?? 'N/A'); ?></td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input featured-toggle" type="checkbox" 
                                           data-id="<?php echo $artist['id']; ?>" 
                                           <?php echo $artist['featured'] ? 'checked' : ''; ?>>
                                </div>
                            </td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input verified-toggle" type="checkbox" 
                                           data-id="<?php echo $artist['id']; ?>" 
                                           <?php echo $artist['verified'] ? 'checked' : ''; ?>>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php 
                                    if ($artist['subscription_tier'] == 'pro') echo 'bg-success';
                                    elseif ($artist['subscription_tier'] == 'premium') echo 'bg-primary';
                                    else echo 'bg-secondary';
                                ?>">
                                    <?php echo ucfirst($artist['subscription_tier']); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info view-artist" 
                                        data-id="<?php echo $artist['id']; ?>" 
                                        data-bs-toggle="modal" data-bs-target="#viewArtistModal">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-primary edit-artist" 
                                        data-id="<?php echo $artist['id']; ?>" 
                                        data-bs-toggle="modal" data-bs-target="#editArtistModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger delete-btn" 
                                        data-id="<?php echo $artist['id']; ?>" 
                                        data-type="artist" 
                                        data-name="<?php echo htmlspecialchars($artist['name']); ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($artists)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No artists found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Artist Modal -->
<div class="modal fade" id="addArtistModal" tabindex="-1" aria-labelledby="addArtistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addArtistModalLabel">Add New Artist</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addArtistForm" class="ajax-form" action="api/artists.php" method="post" enctype="multipart/form-data" data-reset="true">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="genre" class="form-label">Genre</label>
                            <input type="text" class="form-control" id="genre" name="genre">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location">
                        </div>
                        <div class="col-md-6">
                            <label for="subscription_tier" class="form-label">Subscription Tier</label>
                            <select class="form-select" id="subscription_tier" name="subscription_tier">
                                <option value="free">Free</option>
                                <option value="premium">Premium</option>
                                <option value="pro">Pro</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="contact_email" class="form-label">Contact Email</label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email">
                        </div>
                        <div class="col-md-6">
                            <label for="contact_phone" class="form-label">Contact Phone</label>
                            <input type="text" class="form-control" id="contact_phone" name="contact_phone">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="website" class="form-label">Website</label>
                            <input type="url" class="form-control" id="website" name="website">
                        </div>
                        <div class="col-md-6">
                            <label for="social_media_links" class="form-label">Social Media Links</label>
                            <input type="text" class="form-control" id="social_media_links" name="social_media_links" placeholder="Facebook, Twitter, Instagram, etc.">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="bio" class="form-label">Bio</label>
                        <textarea class="form-control" id="bio" name="bio" rows="4"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="image" class="form-label">Image</label>
                        <input type="file" class="form-control image-input" id="image" name="image" data-preview="image-preview">
                        <div class="mt-2">
                            <img id="image-preview" class="image-preview" style="display: none;">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="featured" name="featured" value="1">
                                <label class="form-check-label" for="featured">Featured Artist</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="verified" name="verified" value="1">
                                <label class="form-check-label" for="verified">Verified Artist</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Artist</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Artist Modal -->
<div class="modal fade" id="editArtistModal" tabindex="-1" aria-labelledby="editArtistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editArtistModalLabel">Edit Artist</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editArtistForm" class="ajax-form" action="api/artists.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_genre" class="form-label">Genre</label>
                            <input type="text" class="form-control" id="edit_genre" name="genre">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="edit_location" name="location">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_subscription_tier" class="form-label">Subscription Tier</label>
                            <select class="form-select" id="edit_subscription_tier" name="subscription_tier">
                                <option value="free">Free</option>
                                <option value="premium">Premium</option>
                                <option value="pro">Pro</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_contact_email" class="form-label">Contact Email</label>
                            <input type="email" class="form-control" id="edit_contact_email" name="contact_email">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_contact_phone" class="form-label">Contact Phone</label>
                            <input type="text" class="form-control" id="edit_contact_phone" name="contact_phone">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_website" class="form-label">Website</label>
                            <input type="url" class="form-control" id="edit_website" name="website">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_social_media_links" class="form-label">Social Media Links</label>
                            <input type="text" class="form-control" id="edit_social_media_links" name="social_media_links" placeholder="Facebook, Twitter, Instagram, etc.">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_bio" class="form-label">Bio</label>
                        <textarea class="form-control" id="edit_bio" name="bio" rows="4"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_image" class="form-label">Image</label>
                        <input type="file" class="form-control image-input" id="edit_image" name="image" data-preview="edit-image-preview">
                        <div class="mt-2">
                            <img id="edit-image-preview" class="image-preview">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit_featured" name="featured" value="1">
                                <label class="form-check-label" for="edit_featured">Featured Artist</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit_verified" name="verified" value="1">
                                <label class="form-check-label" for="edit_verified">Verified Artist</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Artist</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Artist Modal -->
<div class="modal fade" id="viewArtistModal" tabindex="-1" aria-labelledby="viewArtistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewArtistModalLabel">Artist Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img id="view_image" class="img-fluid rounded mb-3" style="max-height: 200px;">
                        <div>
                            <span id="view_featured_badge" class="badge bg-success mb-1 d-none">Featured</span>
                            <span id="view_verified_badge" class="badge bg-primary mb-1 d-none">Verified</span>
                            <span id="view_subscription_badge" class="badge bg-secondary"></span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h3 id="view_name"></h3>
                        <p id="view_bio" class="text-muted"></p>
                        
                        <div class="mb-3">
                            <h5>Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Genre:</strong> <span id="view_genre"></span></p>
                                    <p><strong>Location:</strong> <span id="view_location"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Email:</strong> <span id="view_contact_email"></span></p>
                                    <p><strong>Phone:</strong> <span id="view_contact_phone"></span></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h5>Online Presence</h5>
                            <p><strong>Website:</strong> <a id="view_website" href="#" target="_blank"></a></p>
                            <p><strong>Social Media:</strong> <span id="view_social_media_links"></span></p>
                        </div>
                        
                        <div>
                            <p><strong>Created:</strong> <span id="view_created_at"></span></p>
                            <p><strong>Last Updated:</strong> <span id="view_updated_at"></span></p>
                        </div>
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
    // Handle featured toggle
    const featuredToggles = document.querySelectorAll('.featured-toggle');
    featuredToggles.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const artistId = this.dataset.id;
            const featured = this.checked ? 1 : 0;
            
            fetch('api/artists.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=toggle_featured&id=${artistId}&featured=${featured}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                } else {
                    showAlert(data.message, 'danger');
                    // Revert toggle if failed
                    this.checked = !this.checked;
                }
            })
            .catch(error => {
                showAlert('An error occurred while processing your request.', 'danger');
                console.error('Error:', error);
                // Revert toggle if failed
                this.checked = !this.checked;
            });
        });
    });
    
    // Handle verified toggle
    const verifiedToggles = document.querySelectorAll('.verified-toggle');
    verifiedToggles.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const artistId = this.dataset.id;
            const verified = this.checked ? 1 : 0;
            
            fetch('api/artists.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=toggle_verified&id=${artistId}&verified=${verified}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                } else {
                    showAlert(data.message, 'danger');
                    // Revert toggle if failed
                    this.checked = !this.checked;
                }
            })
            .catch(error => {
                showAlert('An error occurred while processing your request.', 'danger');
                console.error('Error:', error);
                // Revert toggle if failed
                this.checked = !this.checked;
            });
        });
    });
    
    // Handle edit artist button
    const editButtons = document.querySelectorAll('.edit-artist');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const artistId = this.dataset.id;
            
            // Show loading spinner
            showSpinner();
            
            // Fetch artist data
            fetch(`api/artists.php?action=get&id=${artistId}`)
            .then(response => response.json())
            .then(data => {
                // Hide loading spinner
                hideSpinner();
                
                if (data.success) {
                    const artist = data.data;
                    
                    // Populate form fields
                    document.getElementById('edit_id').value = artist.id;
                    document.getElementById('edit_name').value = artist.name;
                    document.getElementById('edit_bio').value = artist.bio || '';
                    document.getElementById('edit_genre').value = artist.genre || '';
                    document.getElementById('edit_location').value = artist.location || '';
                    document.getElementById('edit_contact_email').value = artist.contact_email || '';
                    document.getElementById('edit_contact_phone').value = artist.contact_phone || '';
                    document.getElementById('edit_social_media_links').value = artist.social_media_links || '';
                    document.getElementById('edit_website').value = artist.website || '';
                    document.getElementById('edit_subscription_tier').value = artist.subscription_tier;
                    document.getElementById('edit_featured').checked = artist.featured == 1;
                    document.getElementById('edit_verified').checked = artist.verified == 1;
                    
                    // Set image preview if available
                    const imagePreview = document.getElementById('edit-image-preview');
                    if (artist.image) {
                        imagePreview.src = artist.image;
                        imagePreview.style.display = 'block';
                    } else {
                        imagePreview.style.display = 'none';
                    }
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                // Hide loading spinner
                hideSpinner();
                
                showAlert('An error occurred while fetching artist data.', 'danger');
                console.error('Error:', error);
            });
        });
    });
    
    // Handle view artist button
    const viewButtons = document.querySelectorAll('.view-artist');
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const artistId = this.dataset.id;
            
            // Show loading spinner
            showSpinner();
            
            // Fetch artist data
            fetch(`api/artists.php?action=get&id=${artistId}`)
            .then(response => response.json())
            .then(data => {
                // Hide loading spinner
                hideSpinner();
                
                if (data.success) {
                    const artist = data.data;
                    
                    // Populate view modal
                    document.getElementById('view_name').textContent = artist.name;
                    document.getElementById('view_bio').textContent = artist.bio || 'No bio available';
                    document.getElementById('view_genre').textContent = artist.genre || 'N/A';
                    document.getElementById('view_location').textContent = artist.location || 'N/A';
                    document.getElementById('view_contact_email').textContent = artist.contact_email || 'N/A';
                    document.getElementById('view_contact_phone').textContent = artist.contact_phone || 'N/A';
                    document.getElementById('view_social_media_links').textContent = artist.social_media_links || 'N/A';
                    
                    const websiteElement = document.getElementById('view_website');
                    if (artist.website) {
                        websiteElement.href = artist.website;
                        websiteElement.textContent = artist.website;
                    } else {
                        websiteElement.href = '#';
                        websiteElement.textContent = 'N/A';
                    }
                    
                    // Set badges
                    const featuredBadge = document.getElementById('view_featured_badge');
                    const verifiedBadge = document.getElementById('view_verified_badge');
                    const subscriptionBadge = document.getElementById('view_subscription_badge');
                    
                    featuredBadge.classList.toggle('d-none', artist.featured != 1);
                    verifiedBadge.classList.toggle('d-none', artist.verified != 1);
                    
                    subscriptionBadge.textContent = artist.subscription_tier.charAt(0).toUpperCase() + artist.subscription_tier.slice(1);
                    if (artist.subscription_tier === 'pro') {
                        subscriptionBadge.className = 'badge bg-success';
                    } else if (artist.subscription_tier === 'premium') {
                        subscriptionBadge.className = 'badge bg-primary';
                    } else {
                        subscriptionBadge.className = 'badge bg-secondary';
                    }
                    
                    // Set image if available
                    const imageElement = document.getElementById('view_image');
                    if (artist.image) {
                        imageElement.src = artist.image;
                        imageElement.style.display = 'block';
                    } else {
                        imageElement.style.display = 'none';
                    }
                    
                    // Set dates
                    document.getElementById('view_created_at').textContent = formatDate(artist.created_at);
                    document.getElementById('view_updated_at').textContent = formatDate(artist.updated_at);
                    
                    // Set edit button action
                    document.getElementById('view_edit_button').onclick = function() {
                        // Close view modal
                        bootstrap.Modal.getInstance(document.getElementById('viewArtistModal')).hide();
                        
                        // Open edit modal
                        const editButton = document.querySelector(`.edit-artist[data-id="${artist.id}"]`);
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
                
                showAlert('An error occurred while fetching artist data.', 'danger');
                console.error('Error:', error);
            });
        });
    });
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
