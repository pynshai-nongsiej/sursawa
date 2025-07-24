<?php
// Extract artist data
$artist_id = $artist['id'] ?? 0;
$artist_name = htmlspecialchars($artist['name'] ?? '');
$artist_bio = htmlspecialchars($artist['bio'] ?? '');
$is_verified = $artist['verified'] ?? false;
$total_rooms = $artist['total_rooms'] ?? 0;
$free_rooms = $artist['free_rooms'] ?? 0;
$premium_rooms = $artist['premium_rooms'] ?? 0;
$active_users = $artist['active_users'] ?? 0;
$image_url = !empty($artist['image_url']) ? htmlspecialchars($artist['image_url']) : 
    'https://source.unsplash.com/random/400x300?music&sig=' . $artist_id;
?>

<div class="artist-card glassmorphism overflow-hidden hover:shadow-lg transition-shadow duration-300" 
     data-id="<?php echo $artist_id; ?>" 
     data-name="<?php echo $artist_name; ?>"
     data-bio="<?php echo $artist_bio; ?>">
    
    <!-- Artist Header -->
    <div class="relative h-48 overflow-hidden">
        <img src="<?php echo $image_url; ?>" 
             alt="<?php echo $artist_name; ?>" 
             class="w-full h-full object-cover transition-transform duration-500 hover:scale-105">
        
        <?php if ($is_verified): ?>
        <div class="absolute top-3 right-3 bg-blue-500 text-white text-xs font-semibold px-2 py-1 rounded-full flex items-center">
            <i class="fas fa-check-circle mr-1"></i>
            Verified
        </div>
        <?php endif; ?>
        
        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-4">
            <h3 class="text-xl font-bold text-white">
                <?php echo $artist_name; ?>
            </h3>
        </div>
    </div>
    
    <!-- Artist Info -->
    <div class="p-5">
        <p class="text-gray-600 text-sm mb-4 line-clamp-3">
            <?php echo $artist_bio ?: 'No bio available'; ?>
        </p>
        
        <!-- Stats -->
        <div class="grid grid-cols-2 gap-3 text-sm mb-4">
            <div class="flex items-center text-gray-700">
                <i class="fas fa-comments text-blue-500 mr-2"></i>
                <span><?php echo $total_rooms; ?> Rooms</span>
            </div>
            <div class="flex items-center text-gray-700">
                <i class="fas fa-users text-green-500 mr-2"></i>
                <span><?php echo $active_users; ?> Active</span>
            </div>
            <div class="flex items-center text-gray-700">
                <i class="fas fa-unlock text-amber-500 mr-2"></i>
                <span><?php echo $free_rooms; ?> Free</span>
            </div>
            <div class="flex items-center text-gray-700">
                <i class="fas fa-crown text-purple-500 mr-2"></i>
                <span><?php echo $premium_rooms; ?> Premium</span>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col space-y-2">
            <a href="artist-chat-room.php?artist_id=<?php echo $artist_id; ?>" 
               class="bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg font-medium transition-colors">
                View Chat Rooms
            </a>
            
            <?php if ($premium_rooms > 0 && !$is_premium_user): ?>
            <div class="text-xs text-center text-purple-600 mt-1">
                <i class="fas fa-crown mr-1"></i> Premium rooms available
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
