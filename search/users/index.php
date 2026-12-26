<?php
include ($_SERVER['DOCUMENT_ROOT'] . '/global.php');

$keyword = trim(isset($_GET['keyword']) ? (string)$_GET['keyword'] : '');
$results = [];
if ($keyword !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';
    $query = $con->prepare("SELECT id, username, displayname FROM `users` WHERE `username` LIKE :keyword1 OR `displayname` LIKE :keyword2 ORDER BY `username` ASC LIMIT 50");
    $query->execute(['keyword1' => $like, 'keyword2' => $like]);
    $results = $query->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
<title>User Search - Void</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/css/leanbase.css">
<link rel="stylesheet" href="/css/usersearch.css">
<style>
.search-container{max-width:900px;margin:0 auto;padding:24px;}
.search-form{display:flex;gap:8px;margin:16px 0 24px;}
.search-form input[type=text]{flex:1;max-width:420px;padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:15px;}
.search-form button{padding:8px 18px;background:#00a2ff;color:#fff;border:0;border-radius:4px;font-size:15px;cursor:pointer;}
.search-results{display:flex;flex-direction:column;gap:12px;}
.user-result{display:flex;align-items:center;gap:14px;padding:10px;border:1px solid #e5e5e5;border-radius:6px;text-decoration:none;color:#222;}
.user-result:hover{background:#f7fbff;}
.user-result img{width:64px;height:64px;object-fit:contain;background:#f2f2f2;border-radius:4px;}
.user-result strong{display:block;font-size:16px;}
.user-result span{font-size:13px;color:#666;}
.empty-message{color:#666;font-style:italic;}
</style>
</head>
<body>
<div class="search-container">
<h1>User Search</h1>
<form class="search-form" action="/search/users" method="get">
<input type="text" name="keyword" value="<?php echo NoXSSPlz($keyword); ?>" placeholder="Search users">
<button type="submit">Search</button>
</form>
<?php if ($keyword === '') { ?>
<p class="empty-message">Enter a username to search for users.</p>
<?php } elseif (empty($results)) { ?>
<p class="empty-message">No users found for "<?php echo NoXSSPlz($keyword); ?>".</p>
<?php } else { ?>
<div class="search-results">
<?php foreach ($results as $user) { $name = !empty($user['displayname']) ? $user['displayname'] : $user['username']; ?>
<a class="user-result" href="/users/<?php echo (int)$user['id']; ?>/profile">
<img src="<?php echo NoXSSPlz(getUserHeadshotThumbnail($con, $user['id'])); ?>" alt="<?php echo NoXSSPlz($user['username']); ?>">
<div><strong><?php echo NoXSSPlz($user['username']); ?></strong><span><?php echo NoXSSPlz($name); ?></span></div>
</a>
<?php } ?>
</div>
<?php } ?>
</div>
</body>
</html>
