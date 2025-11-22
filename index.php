<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Get search query
$search = isset($_GET['search']) ? sanitizeSearch($_GET['search']) : '';

// Get current page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

// Build query based on search
$limit = POSTS_PER_PAGE;

if (!empty($search)) {
    // Search query with LIKE for flexibility
    $search_param = "%$search%";
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM posts 
                                   WHERE title LIKE ? OR content LIKE ?");
    $count_stmt->bind_param("ss", $search_param, $search_param);
    $count_stmt->execute();
    $total_posts = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
    
    $stmt = $conn->prepare("SELECT posts.*, users.username FROM posts 
                           JOIN users ON posts.user_id = users.id 
                           WHERE posts.title LIKE ? OR posts.content LIKE ?
                           ORDER BY posts.created_at DESC 
                           LIMIT ? OFFSET ?");
    $stmt->bind_param("ssii", $search_param, $search_param, $limit, $offset);
} else {
    // Regular query
    $count_result = $conn->query("SELECT COUNT(*) as total FROM posts");
    $total_posts = $count_result->fetch_assoc()['total'];
    
    $stmt = $conn->prepare("SELECT posts.*, users.username FROM posts 
                           JOIN users ON posts.user_id = users.id 
                           ORDER BY posts.created_at DESC 
                           LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Calculate pagination
$total_pages = ceil($total_posts / POSTS_PER_PAGE);
$start_post = $offset + 1;
$end_post = min($offset + POSTS_PER_PAGE, $total_posts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - Home</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Blog Posts</h1>
            <p>Discover and share amazing stories</p>
        </div>
        
        <div class="top-section">
            <div class="user-info">
                Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            </div>
            <div class="nav">
                <a href="create.php">Create New Post</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
        
        <!-- Search Form -->
        <div class="search-container">
            <form method="GET" action="" class="search-form">
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       placeholder="Search posts by title or content..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>
            
            <?php if (!empty($search)): ?>
                <div class="search-info">
                    <strong>Searching for:</strong> "<?php echo htmlspecialchars($search); ?>" 
                    <a href="index.php" class="clear-search">Clear Search</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Stats -->
        <?php if (empty($search)): ?>
            <div class="stats-container">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $total_posts; ?></span>
                    <span class="stat-label">Total Posts</span>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Posts Grid -->
        <?php if ($result->num_rows > 0): ?>
            <div class="posts-grid">
                <?php while ($post = $result->fetch_assoc()): ?>
                    <div class="post-card">
                        <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                        <div class="post-meta">
                            <span>By <?php echo htmlspecialchars($post['username']); ?></span>
                            <span>•</span>
                            <span><?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 300))); ?><?php echo strlen($post['content']) > 300 ? '...' : ''; ?></p>
                        
                        <?php if ($post['user_id'] == $_SESSION['user_id']): ?>
                            <div class="post-actions">
                                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-small btn-edit">Edit</a>
                                <a href="delete.php?id=<?php echo $post['id']; ?>" class="btn btn-small btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this post?')">Delete</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
                    <?php else: ?>
                        <span class="disabled">Previous</span>
                    <?php endif; ?>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    if ($start_page > 1) {
                        echo '<a href="?page=1' . (!empty($search) ? '&search=' . urlencode($search) : '') . '">1</a>';
                        if ($start_page > 2) {
                            echo '<span class="disabled">...</span>';
                        }
                    }
                    
                    for ($i = $start_page; $i <= $end_page; $i++):
                        if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                        <?php endif;
                    endfor;
                    
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<span class="disabled">...</span>';
                        }
                        echo '<a href="?page=' . $total_pages . (!empty($search) ? '&search=' . urlencode($search) : '') . '">' . $total_pages . '</a>';
                    }
                    ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Next</a>
                    <?php else: ?>
                        <span class="disabled">Next</span>
                    <?php endif; ?>
                </div>
                
                <div class="pagination-info">
                    Showing <?php echo $start_post; ?>-<?php echo $end_post; ?> of <?php echo $total_posts; ?> posts
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3><?php echo !empty($search) ? 'No results found' : 'No posts yet'; ?></h3>
                <p><?php echo !empty($search) ? 'Try a different search term' : 'Be the first to create a post!'; ?></p>
                <?php if (!empty($search)): ?>
                    <a href="index.php" class="btn">View All Posts</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>