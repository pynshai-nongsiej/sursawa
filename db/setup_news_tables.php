<?php
// Include database configuration
require_once 'config.php';

try {
    // Create news table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        image VARCHAR(255),
        author VARCHAR(100) NOT NULL,
        date_published DATETIME DEFAULT CURRENT_TIMESTAMP,
        status ENUM('draft', 'published', 'archived') DEFAULT 'published'
    )");
    
    // Create news_views table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS news_views (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        ip_address VARCHAR(45),
        viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
    )");
    
    // Create news_likes table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS news_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
    )");
    
    // Create news_shares table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS news_shares (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        platform VARCHAR(50) NOT NULL,
        user_id INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
    )");
    
    // Create news_comments table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS news_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        author_name VARCHAR(100) NOT NULL,
        author_email VARCHAR(255),
        comment TEXT NOT NULL,
        status ENUM('pending', 'approved', 'spam') DEFAULT 'pending',
        parent_id INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES news_comments(id) ON DELETE SET NULL
    )");
    
    // Insert sample data if the news table is empty
    $count = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    
    if ($count == 0) {
        // Sample articles from the news_detail.php file
        $sample_articles = [
            [
                'title' => 'Khasi Music Festival Announced for August 2025',
                'content' => 'The annual Khasi Music Festival will be held in Shillong from August 15-17, 2025. The event will feature performances from top Khasi artists and bands including Summersalt, Khasi Bloodz, and Suk.

                This year\'s theme is "Celebrating Indigenous Voices" and will include workshops, panel discussions, and live performances across multiple venues in Shillong.

                Festival director Banjop Thangkhiew shared his excitement: "We\'re thrilled to bring together such an incredible lineup of artists who represent the diverse sounds of Khasi music today. From traditional folk to contemporary fusion, hip-hop to rock, this festival showcases the vibrant musical landscape of our community."

                The three-day event will feature performances across five venues in Shillong, including the main stage at Polo Grounds and intimate acoustic sets at cafes throughout the city.

                Early bird tickets are available now through the festival website, with special discounts for students and local residents. A portion of all ticket sales will go toward supporting music education programs in rural areas of Meghalaya.',
                'image' => 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'author' => 'Pynshailang Kharsati'
            ],
            [
                'title' => 'New Album Release: "Ka Jingim" by Summersalt',
                'content' => '<p>Popular Khasi band Summersalt has released their new album "Ka Jingim" featuring 10 new tracks that blend traditional Khasi sounds with modern rock influences.</p>
                <p>The album explores themes of identity, nature, and cultural heritage. Lead vocalist Kit Shangpliang described the album as "a journey back to our roots while looking toward the future."</p>
                <p>"We wanted to create something that honors our traditions but speaks to the experiences of young Khasi people today," Shangpliang explained during the album launch event held at Cloud Cafe in Shillong last weekend.</p>
                <p>Standout tracks include "Lum Shillong," an ode to the band\'s hometown, and "Ka Mariang," which addresses environmental conservation. The album also features collaborations with local folk musicians, incorporating traditional instruments like the duitara and ksing into their distinctive rock sound.</p>
                <p>Music critics have praised the album for its innovative approach and authentic storytelling. "Ka Jingim represents a significant evolution in Summersalt\'s sound while remaining true to their cultural identity," wrote music journalist Banrilang Majaw in her review.</p>
                <p>The album is available on all major streaming platforms including Spotify, Apple Music, and Amazon Music. Physical copies can be purchased at select stores in Shillong and through the band\'s website.</p>',
                'image' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'author' => 'Meban Lyngdoh'
            ],
            [
                'title' => 'Rising Star: Interview with Mebanlamphang Lyngdoh',
                'content' => '<p>We sat down with rising Khasi artist Mebanlamphang Lyngdoh to discuss her musical journey and upcoming projects. The 23-year-old singer-songwriter from Shillong has been making waves with her unique blend of folk and contemporary music.</p>
                <p>"My goal is to preserve our language and traditions through music that appeals to younger generations," she shared. Lyngdoh is currently working on her debut EP, which is expected to release later this year.</p>
                <p>Growing up in a musical family, Lyngdoh began performing at local events when she was just 12 years old. "My grandmother was a traditional folk singer, and she taught me many of the old songs. I\'ve always been fascinated by how music can connect generations and preserve stories."</p>
                <p>Her breakthrough came last year when her cover of a traditional Khasi lullaby went viral on social media, garnering over a million views. Since then, she has performed at various festivals across Northeast India and collaborated with established artists.</p>
                <p>When asked about her creative process, Lyngdoh explained: "I usually start with lyrics in Khasi, focusing on stories or experiences that feel authentic to our community. Then I build the melody around the natural rhythm of the language."</p>
                <p>Her upcoming EP will feature five original songs that explore themes of identity, belonging, and environmental conservation. "I want my music to not only entertain but also raise awareness about issues that affect our community," she said.</p>
                <p>Lyngdoh also discussed her plans for future collaborations with other Northeast Indian artists, emphasizing the importance of regional solidarity. "There\'s so much talent in the Northeast, and I believe we can create something powerful when we work together."</p>
                <p>Fans can catch Lyngdoh\'s next performance at the upcoming Shillong Cultural Festival in June.</p>',
                'image' => 'https://images.unsplash.com/photo-1516873240891-4bf014598ab4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'author' => 'Darishisha Thongni'
            ],
            [
                'title' => 'Traditional Khasi Instruments Finding New Audiences',
                'content' => '<p>Traditional Khasi musical instruments like the duitara, ksing, and tangmuri are experiencing a revival among young musicians. Local music schools report increased interest in classes teaching these instruments, with enrollment up 40% compared to last year.</p>
                <p>"It\'s encouraging to see young people connecting with their musical heritage," says Phrangsngi Wahlang, a music instructor at Shillong Music Academy. Several fusion bands have also begun incorporating these instruments into contemporary compositions, creating a unique sound that appeals to both traditional and modern audiences.</p>
                <p>The duitara, a four-stringed instrument similar to a guitar, has become particularly popular among young performers. "It\'s versatile and can be adapted to different musical styles," explains Wahlang. "We\'re seeing students combine duitara with electronic elements or use it in rock bands."</p>
                <p>Local artisans who craft these instruments have also seen increased demand. "I used to make maybe five or six duitaras a year," says craftsman Bah Hep Kharkongor. "Now I\'m making at least twenty, and I have orders from outside Meghalaya too."</p>
                <p>Several factors have contributed to this revival, including social media exposure, cultural preservation initiatives, and the success of musicians who incorporate traditional elements into contemporary music.</p>
                <p>The state government has also launched a program to introduce traditional music classes in schools. "We want to ensure these cultural practices continue for generations to come," says Banshai Mukhim, Director of Cultural Affairs.</p>
                <p>An upcoming documentary series titled "Sounds of Meghalaya" will further highlight these instruments and the artisans who create them, bringing additional attention to this important aspect of Khasi cultural heritage.</p>',
                'image' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'author' => 'Banrilang Majaw'
            ],
            [
                'title' => 'Khasi Bloodz Announce Northeast India Tour',
                'content' => '<p>Popular hip-hop group Khasi Bloodz has announced a tour across Northeast India, with performances scheduled in Shillong, Guwahati, Aizawl, Imphal, and Dimapur.</p>
                <p>The tour, titled "Voice of the Hills," will showcase songs from their latest album as well as fan favorites. "We\'re excited to connect with our fans across the Northeast and represent Khasi culture through our music," said group member D-Mon.</p>
                <p>Known for their socially conscious lyrics and blend of traditional Khasi elements with contemporary hip-hop, Khasi Bloodz has been at the forefront of the region\'s growing hip-hop scene. Their music often addresses issues like cultural identity, environmental conservation, and social justice.</p>
                <p>The tour begins next month with the opening show in Shillong on June 15, followed by performances in Guwahati (June 18), Aizawl (June 22), Imphal (June 25), and concluding in Dimapur on June 29.</p>
                <p>"Each city has its own unique energy and hip-hop community," said Big-Ri, another member of the group. "We\'re looking forward to experiencing that diversity and bringing our music to new audiences."</p>
                <p>The group will also conduct workshops for aspiring artists in each city, focusing on lyric writing and music production. "It\'s important for us to give back to the community and support the next generation of Northeast artists," explained D-Mon.</p>
                <p>Tickets for the "Voice of the Hills" tour are available online and at select venues in each city. A portion of the proceeds will go toward supporting music education programs in underserved communities across the Northeast.</p>',
                'image' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'author' => 'Pynshailang Kharsati'
            ],
            [
                'title' => 'Documentary on Khasi Music Heritage Wins International Award',
                'content' => '<p>A documentary titled "Sounds of the Sacred Forests," exploring the rich musical heritage of the Khasi people, has won the Best Cultural Documentary award at the International Indigenous Film Festival in Toronto.</p>
                <p>Directed by Shillong-based filmmaker Banpynkhrawnam Nongbri, the film documents traditional Khasi musical practices, many of which are at risk of being forgotten. "This recognition helps bring global attention to our unique cultural heritage," said Nongbri.</p>
                <p>The documentary, which took three years to complete, features interviews with elderly musicians and cultural practitioners from remote villages across the Khasi Hills. It explores the deep connection between Khasi music, spirituality, and the natural environment.</p>
                <p>"Many of these musical traditions are tied to specific ceremonies and seasonal changes," explained Nongbri. "As our society modernizes, some of these practices are being lost. I wanted to create a permanent record before it\'s too late."</p>
                <p>The film has been praised for its stunning cinematography, which captures the breathtaking landscapes of Meghalaya alongside intimate portraits of the musicians. The soundtrack, featuring authentic recordings of rare performances, has also received critical acclaim.</p>
                <p>Jury members at the festival described the documentary as "a vital contribution to the preservation of indigenous cultural knowledge" and "a visually poetic exploration of music\'s role in community identity."</p>
                <p>Following its international success, "Sounds of the Sacred Forests" will be screened in select theaters across Meghalaya next month, with special showings in schools and cultural centers. Nongbri hopes these screenings will inspire young people to take an interest in their musical heritage.</p>
                <p>"The ultimate goal is to ensure these traditions continue to live and evolve," said Nongbri. "Recognition is wonderful, but what matters most is that these musical practices remain relevant for future generations."</p>',
                'image' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2069&q=80',
                'author' => 'Meban Lyngdoh'
            ]
        ];
        
        // Insert sample articles
        $insertSql = "INSERT INTO news (title, content, image, author, date_published) VALUES (:title, :content, :image, :author, NOW() - INTERVAL :days DAY)";
        $insertStmt = $pdo->prepare($insertSql);
        
        foreach ($sample_articles as $index => $article) {
            $days = ($index * 5); // Space out the articles by 5 days
            $insertStmt->execute([
                'title' => $article['title'],
                'content' => $article['content'],
                'image' => $article['image'],
                'author' => $article['author'],
                'days' => $days
            ]);
        }
        
        echo "Sample news articles added successfully!";
    } else {
        echo "News tables already set up!";
    }
    
    echo "All news tables created successfully!";
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
