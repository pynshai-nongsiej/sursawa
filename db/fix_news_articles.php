<?php
// Include database configuration
require_once 'config.php';

try {
    // Check if the status column exists in the news table
    $hasStatusColumn = false;
    $columnsQuery = $pdo->query("SHOW COLUMNS FROM news");
    while ($column = $columnsQuery->fetch(PDO::FETCH_ASSOC)) {
        if ($column['Field'] === 'status') {
            $hasStatusColumn = true;
            break;
        }
    }
    
    // Add status column if it doesn't exist
    if (!$hasStatusColumn) {
        $pdo->exec("ALTER TABLE news ADD COLUMN status ENUM('draft', 'published', 'archived') DEFAULT 'published'");
        echo "Added status column to news table.\n";
    }
    
    // Get the existing IDs to preserve them
    $existingIds = [];
    $idQuery = $pdo->query("SELECT id FROM news ORDER BY id");
    while ($row = $idQuery->fetch(PDO::FETCH_ASSOC)) {
        $existingIds[] = $row['id'];
    }
    
    // Insert properly formatted news articles
    $articles = [
        [
            'title' => 'Khasi Music Festival Announced for August 2025',
            'content' => "The annual Khasi Music Festival will be held in Shillong from August 15-17, 2025. The event will feature performances from top Khasi artists and bands including Summersalt, Khasi Bloodz, and Suk.

This year's theme is \"Celebrating Indigenous Voices\" and will include workshops, panel discussions, and live performances across multiple venues in Shillong.

Festival director Banjop Thangkhiew shared his excitement: \"We're thrilled to bring together such an incredible lineup of artists who represent the diverse sounds of Khasi music today. From traditional folk to contemporary fusion, hip-hop to rock, this festival showcases the vibrant musical landscape of our community.\"

The three-day event will feature performances across five venues in Shillong, including the main stage at Polo Grounds and intimate acoustic sets at cafes throughout the city.

Early bird tickets are available now through the festival website, with special discounts for students and local residents. A portion of all ticket sales will go toward supporting music education programs in rural areas of Meghalaya.",
            'image' => 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Pynshailang Kharsati',
            'date_published' => '2025-05-26',
            'status' => 'published'
        ],
        [
            'title' => 'New Album Release: "Ka Jingim" by Summersalt',
            'content' => "Popular Khasi band Summersalt has released their new album 'Ka Jingim' featuring 10 new tracks that blend traditional Khasi sounds with modern rock influences.

The album explores themes of identity, nature, and cultural heritage. Lead vocalist Kit Shangpliang described the album as 'a journey back to our roots while looking toward the future.'

\"We spent two years working on this album, recording in both Shillong and Mumbai,\" Shangpliang explained. \"We wanted to create something that honors our traditions while also pushing the boundaries of what Khasi music can be.\"

The album features collaborations with several notable artists, including classical Khasi vocalist Mebanlamphang Lyngdoh and percussionist Banrilang Majaw.

Critics have praised the album for its innovative sound and thoughtful lyrics. Music reviewer Darishisha Thongni called it \"a masterful blend of past and present that establishes Summersalt as one of the most important voices in contemporary indigenous music.\"

The album is available on all major streaming platforms including Spotify, Apple Music, and Amazon Music. Physical copies can be purchased at select stores in Shillong and through the band's website.",
            'image' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Meban Lyngdoh',
            'date_published' => '2025-05-15',
            'status' => 'published'
        ],
        [
            'title' => 'Rising Star: Interview with Mebanlamphang Lyngdoh',
            'content' => "We sat down with rising Khasi artist Mebanlamphang Lyngdoh to discuss her musical journey and upcoming projects. The 23-year-old singer-songwriter from Shillong has been making waves with her unique blend of folk and contemporary music.

\"My goal is to preserve our language and traditions through music that appeals to younger generations,\" she shared. Lyngdoh is currently working on her debut EP, which is expected to release later this year.

Growing up in a musical family, Lyngdoh began performing at local events when she was just 12 years old. \"My grandmother was a traditional folk singer, and she taught me many of the old songs. I've always been fascinated by how music can connect generations and preserve stories.\"

Her breakthrough came last year when her cover of a traditional Khasi lullaby went viral on social media, garnering over a million views. Since then, she has performed at various festivals across Northeast India and collaborated with established artists.

When asked about her creative process, Lyngdoh explained: \"I usually start with lyrics in Khasi, focusing on stories or experiences that feel authentic to our community. Then I build the melody around the natural rhythm of the language.\"

Her upcoming EP will feature five original songs that explore themes of identity, belonging, and environmental conservation. \"I want my music to not only entertain but also raise awareness about issues that affect our community,\" she said.

Lyngdoh also discussed her plans for future collaborations with other Northeast Indian artists, emphasizing the importance of regional solidarity. \"There's so much talent in the Northeast, and I believe we can create something powerful when we work together.\"

Fans can catch Lyngdoh's next performance at the upcoming Shillong Cultural Festival in June.",
            'image' => 'https://images.unsplash.com/photo-1516873240891-4bf014598ab4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Darishisha Thongni',
            'date_published' => '2025-05-10',
            'status' => 'published'
        ],
        [
            'title' => 'Traditional Khasi Instruments Finding New Audiences',
            'content' => "Traditional Khasi musical instruments like the duitara, ksing, and tangmuri are experiencing a revival among young musicians. Local music schools report increased interest in classes teaching these instruments, with enrollment up 40% compared to last year.

\"It's encouraging to see young people connecting with their musical heritage,\" says Phrangsngi Wahlang, a music instructor at Shillong Music Academy. Several fusion bands have also begun incorporating these instruments into contemporary compositions, creating a unique sound that appeals to both traditional and modern audiences.

The duitara, a four-stringed instrument similar to a guitar, has become particularly popular among young performers. \"It's versatile and can be adapted to different musical styles,\" explains Wahlang. \"We're seeing students combine duitara with electronic elements or use it in rock bands.\"

Local artisans who craft these instruments have also seen increased demand. \"I used to make maybe five or six duitaras a year,\" says craftsman Bah Hep Kharkongor. \"Now I'm making at least twenty, and I have orders from outside Meghalaya too.\"

Several factors have contributed to this revival, including social media exposure, cultural preservation initiatives, and the success of musicians who incorporate traditional elements into contemporary music.

The state government has also launched a program to introduce traditional music classes in schools. \"We want to ensure these cultural practices continue for generations to come,\" says Banshai Mukhim, Director of Cultural Affairs.

An upcoming documentary series titled \"Sounds of Meghalaya\" will further highlight these instruments and the artisans who create them, bringing additional attention to this important aspect of Khasi cultural heritage.",
            'image' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Banrilang Majaw',
            'date_published' => '2025-05-05',
            'status' => 'published'
        ],
        [
            'title' => 'Khasi Bloodz Announce Northeast India Tour',
            'content' => "Popular hip-hop group Khasi Bloodz has announced a tour across Northeast India, with performances scheduled in Shillong, Guwahati, Aizawl, Imphal, and Dimapur.

The tour, titled \"Voice of the Hills,\" will showcase songs from their latest album as well as fan favorites. \"We're excited to connect with our fans across the Northeast and represent Khasi culture through our music,\" said group member D-Mon.

Known for their socially conscious lyrics and blend of traditional Khasi elements with contemporary hip-hop, Khasi Bloodz has been at the forefront of the region's growing hip-hop scene. Their music often addresses issues like cultural identity, environmental conservation, and social justice.

The tour begins next month with the opening show in Shillong on June 15, followed by performances in Guwahati (June 18), Aizawl (June 22), Imphal (June 25), and concluding in Dimapur on June 29.

\"Each city has its own unique energy and hip-hop community,\" said Big-Ri, another member of the group. \"We're looking forward to experiencing that diversity and bringing our music to new audiences.\"

The group will also conduct workshops for aspiring artists in each city, focusing on lyric writing and music production. \"It's important for us to give back to the community and support the next generation of Northeast artists,\" explained D-Mon.

Tickets for the \"Voice of the Hills\" tour are available online and at select venues in each city. A portion of the proceeds will go toward supporting music education programs in underserved communities across the Northeast.",
            'image' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Pynshailang Kharsati',
            'date_published' => '2025-04-28',
            'status' => 'published'
        ],
        [
            'title' => 'Documentary on Khasi Music Heritage Wins International Award',
            'content' => "A documentary titled \"Sounds of the Sacred Forests,\" exploring the rich musical heritage of the Khasi people, has won the Best Cultural Documentary award at the International Indigenous Film Festival in Toronto.

Directed by Shillong-based filmmaker Banpynkhrawnam Nongbri, the film documents traditional Khasi musical practices, many of which are at risk of being forgotten. \"This recognition helps bring global attention to our unique cultural heritage,\" said Nongbri.

The documentary features interviews with elderly musicians and cultural practitioners from remote villages across the Khasi Hills, capturing rare performances and the stories behind traditional songs and instruments.

\"Many of these musical traditions are oral and have never been recorded before,\" Nongbri explained. \"We wanted to create a permanent record before these knowledge keepers pass on.\"

The film also explores the connection between Khasi music and the region's sacred forests, highlighting how traditional songs often contain ecological knowledge and conservation ethics.

Jury members at the festival praised the documentary for its sensitive approach and beautiful cinematography. \"This film not only preserves cultural heritage but does so with artistic excellence,\" the jury statement read.

Following its success at the festival, the documentary will be screened in select theaters across Meghalaya next month. Nongbri is also working with educational institutions to develop teaching materials based on the film's content.

\"The ultimate goal is to inspire young Khasi people to take pride in their musical heritage and ensure these traditions continue,\" said Nongbri.",
            'image' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2069&q=80',
            'author' => 'Meban Lyngdoh',
            'date_published' => '2025-04-20',
            'status' => 'published'
        ],
        [
            'title' => 'New Music Education Initiative Launched in Khasi Hills',
            'content' => "A new initiative aimed at preserving and promoting Khasi musical traditions has been launched across schools in the Khasi Hills region. The program, titled \"Ka Jingrwai Jong Ngi\" (Our Music), will introduce students to traditional instruments, songs, and dance forms.

The initiative is a collaboration between the Department of Arts and Culture, local musicians, and educational institutions. It will initially be implemented in 25 schools, with plans to expand to more locations in the coming years.

\"Music is a fundamental part of Khasi identity, but many young people are disconnecting from these traditions,\" said program director Ridalin Lyngdoh. \"We want to make traditional music accessible and exciting for the next generation.\"

The curriculum includes practical lessons on instruments like the duitara, ksing, and tangmuri, as well as the history and cultural significance of different musical forms. Students will also have opportunities to create their own compositions blending traditional and contemporary elements.

Local musicians will serve as visiting instructors, sharing their expertise and experiences with students. \"It's not just about teaching techniques,\" explained musician Banpynkhrawnam Nongbri, who is involved with the program. \"It's about passing on the stories and values embedded in our music.\"

The initiative also includes a digital archiving component, recording and preserving rare songs and performances from elderly musicians across the region.

Parents and community members have responded positively to the program. \"My daughter comes home excited to share what she's learned,\" said Ibahun Kharsati, whose child attends one of the participating schools. \"She's teaching our family songs that even I had forgotten.\"

Organizers hope the initiative will help strengthen cultural identity while also creating pathways for young musicians to build careers that honor and innovate within their musical heritage.",
            'image' => 'https://images.unsplash.com/photo-1514320291840-2e0a9bf2a9ae?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
            'author' => 'Darishisha Thongni',
            'date_published' => '2025-04-15',
            'status' => 'published'
        ]
    ];
    
    // Prepare the update SQL statement
    $updateStmt = $pdo->prepare("UPDATE news SET title = ?, content = ?, image = ?, author = ?, date_published = ?, status = ? WHERE id = ?");
    
    // If we have fewer existing articles than new ones, prepare an insert statement for the extras
    $insertStmt = $pdo->prepare("INSERT INTO news (title, content, image, author, date_published, status) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Update existing articles and insert new ones if needed
    for ($i = 0; $i < count($articles); $i++) {
        $article = $articles[$i];
        
        if ($i < count($existingIds)) {
            // Update existing article
            $updateStmt->execute([
                $article['title'],
                $article['content'],
                $article['image'],
                $article['author'],
                $article['date_published'],
                $article['status'],
                $existingIds[$i]
            ]);
        } else {
            // Insert new article
            $insertStmt->execute([
                $article['title'],
                $article['content'],
                $article['image'],
                $article['author'],
                $article['date_published'],
                $article['status']
            ]);
        }
    }
    
    echo "News articles have been successfully updated with properly formatted content!";
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
