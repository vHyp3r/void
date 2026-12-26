<?php
include ($_SERVER['DOCUMENT_ROOT'] . '/global.php');

$profileId = (int)($_GET['id'] ?? $_GET['userId'] ?? 0);
if ($profileId <= 0) {
    $profileId = (int)$uID;
}

$profileQuery = $con->prepare("SELECT * FROM `users` WHERE `id` = :id");
$profileQuery->execute(['id' => $profileId]);
$profile = $profileQuery->fetch(PDO::FETCH_ASSOC);

if (!is_array($profile)) {
    http_response_code(404);
    echo file_get_contents($_SERVER['DOCUMENT_ROOT'] . '/errorpages/404.php');
    exit();
}

$tab = $_GET['tab'] ?? 'about';
if (!in_array($tab, ['about', 'friends', 'inventory', 'favorites'], true)) {
    $tab = 'about';
}

$profileName = $profile['username'];
$profileDisplayName = !empty($profile['displayname']) ? $profile['displayname'] : $profileName;
$profileAbout = trim((string)($profile['about'] ?? ''));
$joined = ((int)$profile['time'] > 0) ? date('M j, Y', (int)$profile['time']) : 'Unknown';
$isVerified = !empty($profile['Admin']);

$friendCountQuery = $con->prepare("SELECT COUNT(*) FROM `friends` WHERE `status` = '2' AND (`toid` = :id1 OR `fromid` = :id2)");
$friendCountQuery->execute(['id1' => $profileId, 'id2' => $profileId]);
$friendCount = (int)$friendCountQuery->fetchColumn();

$followersQuery = $con->prepare("SELECT COUNT(*) FROM `following` WHERE `toid` = :id");
$followersQuery->execute(['id' => $profileId]);
$followersCount = (int)$followersQuery->fetchColumn();

$followingQuery = $con->prepare("SELECT COUNT(*) FROM `following` WHERE `fromid` = :id");
$followingQuery->execute(['id' => $profileId]);
$followingCount = (int)$followingQuery->fetchColumn();

$friendsQuery = $con->prepare("SELECT u.id, u.username, u.displayname, u.onlinetime
FROM `friends` AS f
JOIN `users` AS u ON u.id = IF(f.fromid = :id1, f.toid, f.fromid)
WHERE f.`status` = '2' AND (f.fromid = :id2 OR f.toid = :id3)
ORDER BY u.onlinetime DESC
LIMIT 24");
$friendsQuery->execute(['id1' => $profileId, 'id2' => $profileId, 'id3' => $profileId]);
$friends = $friendsQuery->fetchAll(PDO::FETCH_ASSOC);

$inventoryQuery = $con->prepare("SELECT l.* FROM `owneditems` AS o JOIN `library` AS l ON l.id = o.itemid WHERE o.userid = :id ORDER BY o.id DESC LIMIT 12");
$inventoryQuery->execute(['id' => $profileId]);
$inventoryItems = $inventoryQuery->fetchAll(PDO::FETCH_ASSOC);

$favoritesQuery = $con->prepare("SELECT l.* FROM `faves` AS f JOIN `library` AS l ON l.id = f.assetId WHERE f.userID = :id LIMIT 12");
$favoritesQuery->execute(['id' => $profileId]);
$favoriteItems = $favoritesQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head data-machine-id="WEB1166">
<title><?php echo NoXSSPlz($profileName); ?>'s Profile - Void</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/css/leanbase.css">
<link rel="stylesheet" href="/css/profilepage.css">
<style>
.profile-container{padding:24px;max-width:1100px;margin:0 auto;}
.profile-header{display:flex;gap:24px;align-items:flex-start;margin-bottom:24px;}
.profile-avatar{flex:0 0 200px;text-align:center;}
.profile-avatar img{width:200px;height:200px;object-fit:contain;background:#f2f2f2;border-radius:6px;}
.profile-info{flex:1;min-width:0;}
.profile-name{font-size:28px;font-weight:600;color:#1b1b1b;margin:0 0 4px;}
.profile-displayname{font-size:15px;color:#666;margin-bottom:16px;}
.profile-stats{display:flex;gap:24px;margin:16px 0;}
.profile-stat strong{display:block;font-size:20px;color:#1b1b1b;}
.profile-stat span{font-size:13px;color:#666;}
.profile-about-text{white-space:pre-wrap;color:#333;margin:12px 0 0;}
.profile-tabs{display:flex;gap:4px;border-bottom:1px solid #ddd;margin-bottom:20px;}
.profile-tabs a{padding:10px 18px;color:#555;text-decoration:none;border-bottom:3px solid transparent;}
.profile-tabs a.active{color:#00a2ff;border-bottom-color:#00a2ff;font-weight:600;}
.profile-panel{padding:8px 0 32px;}
.item-grid,.friend-grid{display:flex;flex-wrap:wrap;gap:16px;}
.item-card{width:140px;text-align:center;text-decoration:none;color:#333;}
.item-card img{width:120px;height:120px;object-fit:contain;background:#f2f2f2;border-radius:4px;}
.item-card span{display:block;margin-top:6px;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.friend-card{width:110px;text-align:center;text-decoration:none;color:#333;}
.friend-card img{width:96px;height:96px;object-fit:contain;background:#f2f2f2;border-radius:4px;}
.friend-card span{display:block;margin-top:6px;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.empty-message{color:#666;font-style:italic;}
</style>
</head>
<body class="profile-page">
<div class="profile-container">
<div class="profile-header">
<div class="profile-avatar">
<img src="<?php echo NoXSSPlz(getUserHeadshotThumbnail($con, $profileId)); ?>" alt="<?php echo NoXSSPlz($profileName); ?>">
</div>
<div class="profile-info">
<h1 class="profile-name"><?php echo NoXSSPlz($profileName); ?><?php if ($isVerified) { ?> <span title="Verified">&#10004;</span><?php } ?></h1>
<div class="profile-displayname">@<?php echo NoXSSPlz($profileDisplayName); ?></div>
<div class="profile-stats">
<div class="profile-stat"><strong><?php echo $friendCount; ?></strong><span>Friends</span></div>
<div class="profile-stat"><strong><?php echo $followersCount; ?></strong><span>Followers</span></div>
<div class="profile-stat"><strong><?php echo $followingCount; ?></strong><span>Following</span></div>
<div class="profile-stat"><strong><?php echo NoXSSPlz($joined); ?></strong><span>Joined</span></div>
</div>
<?php if ($profileAbout !== '') { ?>
<p class="profile-about-text"><?php echo NoXSSPlz($profileAbout); ?></p>
<?php } ?>
</div>
</div>
<div class="profile-tabs">
<a class="<?php echo $tab === 'about' ? 'active' : ''; ?>" href="/users/<?php echo $profileId; ?>/profile">About</a>
<a class="<?php echo $tab === 'friends' ? 'active' : ''; ?>" href="/users/<?php echo $profileId; ?>/profile?tab=friends">Friends (<?php echo $friendCount; ?>)</a>
<a class="<?php echo $tab === 'inventory' ? 'active' : ''; ?>" href="/users/profile/inventory/?id=<?php echo $profileId; ?>">Inventory</a>
<a class="<?php echo $tab === 'favorites' ? 'active' : ''; ?>" href="/users/<?php echo $profileId; ?>/favorites">Favorites</a>
</div>
<div class="profile-panel">
<?php if ($tab === 'about') { ?>
<p class="profile-about-text"><?php echo $profileAbout !== '' ? NoXSSPlz($profileAbout) : 'This user has not written an about section yet.'; ?></p>
<?php } elseif ($tab === 'friends') { ?>
<?php if (empty($friends)) { ?>
<p class="empty-message">No friends to show.</p>
<?php } else { ?>
<div class="friend-grid">
<?php foreach ($friends as $friend) { $friendName = !empty($friend['displayname']) ? $friend['displayname'] : $friend['username']; ?>
<a class="friend-card" href="/users/<?php echo (int)$friend['id']; ?>/profile">
<img src="<?php echo NoXSSPlz(getUserHeadshotThumbnail($con, $friend['id'])); ?>" alt="<?php echo NoXSSPlz($friend['username']); ?>">
<span><?php echo NoXSSPlz($friendName); ?></span>
</a>
<?php } ?>
</div>
<?php } ?>
<?php } elseif ($tab === 'inventory') { ?>
<?php if (empty($inventoryItems)) { ?>
<p class="empty-message">This user does not own any items yet.</p>
<?php } else { ?>
<div class="item-grid">
<?php foreach ($inventoryItems as $item) { ?>
<a class="item-card" href="/library/?id=<?php echo (int)$item['id']; ?>">
<img src="<?php echo NoXSSPlz(getModelThumbnail($con, $item['id'])); ?>" alt="<?php echo NoXSSPlz($item['name']); ?>">
<span><?php echo NoXSSPlz($item['name']); ?></span>
</a>
<?php } ?>
</div>
<?php } ?>
<?php } elseif ($tab === 'favorites') { ?>
<?php if (empty($favoriteItems)) { ?>
<p class="empty-message">This user has no favorites yet.</p>
<?php } else { ?>
<div class="item-grid">
<?php foreach ($favoriteItems as $item) { ?>
<a class="item-card" href="/library/?id=<?php echo (int)$item['id']; ?>">
<img src="<?php echo NoXSSPlz(getModelThumbnail($con, $item['id'])); ?>" alt="<?php echo NoXSSPlz($item['name']); ?>">
<span><?php echo NoXSSPlz($item['name']); ?></span>
</a>
<?php } ?>
</div>
<?php } ?>
<?php } ?>
</div>
</div>
</body>
</html>
