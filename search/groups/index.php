<?php
include ($_SERVER['DOCUMENT_ROOT'] . '/global.php');

$keyword = trim(isset($_GET['keyword']) ? (string)$_GET['keyword'] : '');
$results = [];
if ($keyword !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';
    $query = $con->prepare("SELECT id, name, description FROM `groups` WHERE `name` LIKE :keyword1 OR `description` LIKE :keyword2 ORDER BY `name` ASC LIMIT 50");
    $query->execute(['keyword1' => $like, 'keyword2' => $like]);
    $results = $query->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Group Search - Void</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/css/leanbase.css">
<link rel="stylesheet" href="/css/groupsearch.css">
<style>
.search-container{max-width:900px;margin:0 auto;padding:24px;}
.search-form{display:flex;gap:8px;margin:16px 0 24px;}
.search-form input[type=text]{flex:1;max-width:420px;padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:15px;}
.search-form button{padding:8px 18px;background:#00a2ff;color:#fff;border:0;border-radius:4px;font-size:15px;cursor:pointer;}
.search-results{display:flex;flex-direction:column;gap:12px;}
.group-result{display:block;padding:14px;border:1px solid #e5e5e5;border-radius:6px;text-decoration:none;color:#222;}
.group-result:hover{background:#f7fbff;}
.group-result strong{display:block;font-size:16px;margin-bottom:4px;}
.group-result span{font-size:13px;color:#666;}
.empty-message{color:#666;font-style:italic;}
</style>
</head>
<body>
<div class="search-container">
<h1>Group Search</h1>
<form class="search-form" action="/search/groups" method="get">
<input type="text" name="keyword" value="<?php echo NoXSSPlz($keyword); ?>" placeholder="Search groups">
<button type="submit">Search</button>
</form>
<?php if ($keyword === '') { ?>
<p class="empty-message">Enter a group name to search for groups.</p>
<?php } elseif (empty($results)) { ?>
<p class="empty-message">No groups found for "<?php echo NoXSSPlz($keyword); ?>".</p>
<?php } else { ?>
<div class="search-results">
<?php foreach ($results as $group) { ?>
<a class="group-result" href="/groups/<?php echo (int)$group['id']; ?>/">
<strong><?php echo NoXSSPlz($group['name']); ?></strong>
<span><?php echo NoXSSPlz((string)$group['description']); ?></span>
</a>
<?php } ?>
</div>
<?php } ?>
</div>
</body>
</html>
