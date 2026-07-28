<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";
if(!isset($_SESSION['uid'])){
    $_SESSION['msg'] = "请登录";
    header("Location: index.php");
    exit;
}
$uid = $_SESSION['uid'];
$isAdmin = ($_SESSION['role'] == 1);
$pid = intval($_GET['id'] ?? 0);
if($pid <= 0){
    header("Location: community.php");
    exit;
}
$msg = '';

// 发表评论 / 回复评论
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $content = trim($_POST['content']);
    $replyUid = isset($_POST['reply_uid']) ? intval($_POST['reply_uid']) : null;
    if(!empty($content)){
        $ins = $pdo->prepare("INSERT INTO post_comments(post_id,uid,reply_uid,content) VALUES (?,?,?,?)");
        $ins->execute([$pid,$uid,$replyUid,$content]);
        $msg = "评论发布成功";
    }
}

// 获取帖子内容
$postSql = "
SELECT p.*,u.username,pr.avatar
FROM posts p
LEFT JOIN cho_user u ON p.uid=u.id
LEFT JOIN user_profile pr ON p.uid=pr.uid
WHERE p.id=? LIMIT 1
";
$post = $pdo->prepare($postSql);
$post->execute([$pid]);
$info = $post->fetch();
if(!$info){
    header("Location: community.php");
    exit;
}

// 获取所有评论
$commentSql = "
SELECT c.*,u.username,pr.avatar,ru.username as reply_name
FROM post_comments c
LEFT JOIN cho_user u ON c.uid=u.id
LEFT JOIN user_profile pr ON c.uid=pr.uid
LEFT JOIN cho_user ru ON c.reply_uid=ru.id
WHERE c.post_id=? ORDER BY c.create_time ASC
";
$comments = $pdo->prepare($commentSql);
$comments->execute([$pid]);
$comList = $comments->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?=htmlspecialchars($info['title'])?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-100 p-4 md:p-8">
<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-4">
        <a href="community.php" class="text-teal-600"><i class="fa fa-arrow-left"></i> 返回社区</a>
        <!-- 详情页删除按钮 -->
        <?php if($info['uid'] == $uid || $isAdmin): ?>
        <a href="community.php?del_post=<?=$pid?>" onclick="return confirm('彻底删除帖子？')" class="text-red-500">
            <i class="fa fa-trash"></i> 删除帖子
        </a>
        <?php endif; ?>
    </div>
    <?php if($msg): ?>
    <div class="p-3 bg-green-100 text-green-700 rounded mb-4"><?=$msg?></div>
    <?php endif; ?>

    <!-- 帖子主体 -->
    <div class="bg-white rounded p-5 border mb-6">
        <div class="flex items-center gap-3 mb-4">
            <img src="<?=htmlspecialchars($info['avatar'])?>" class="w-10 h-10 rounded-full">
            <div>
                <a href="profile.php?uid=<?=$info['uid']?>"><?=htmlspecialchars($info['username'])?></a>
                <p class="text-xs text-gray-500"><?=$info['create_time']?></p>
            </div>
        </div>
        <h1 class="text-2xl font-bold mb-4"><?=htmlspecialchars($info['title'])?></h1>
        <p class="text-gray-800"><?=nl2br(htmlspecialchars($info['content']))?></p>
        <?php if(!empty($info['img'])): ?>
        <img src="<?=htmlspecialchars($info['img'])?>" class="mt-4 rounded max-h-72">
        <?php endif; ?>
    </div>

    <!-- 发表评论 -->
    <div class="bg-white rounded p-5 border mb-6">
        <h3 class="font-bold mb-3">写下评论</h3>
        <form method="post">
            <input type="hidden" name="reply_uid" id="replyInput" value="">
            <textarea name="content" rows="3" class="w-full border rounded p-2 mb-3" placeholder="输入内容..."></textarea>
            <button type="submit" class="bg-teal-600 text-white px-4 py-2 rounded">提交评论</button>
        </form>
    </div>

    <!-- 评论列表 -->
    <div class="bg-white rounded p-5 border">
        <h3 class="font-bold mb-4">全部评论（<?=count($comList)?>）</h3>
        <?php if(empty($comList)): ?>
        <p class="text-gray-500">暂无评论</p>
        <?php else: ?>
        <?php foreach($comList as $c): ?>
        <div class="border-b pb-4 mb-4">
            <div class="flex gap-3">
                <img src="<?=htmlspecialchars($c['avatar'])?>" class="w-8 h-8 rounded-full">
                <div class="flex-1">
                    <span class="font-medium"><?=htmlspecialchars($c['username'])?></span>
                    <span class="text-xs text-gray-500 ml-2"><?=$c['create_time']?></span>
                    <?php if($c['reply_uid']): ?>
                    <p class="text-sm text-gray-500">回复 @<?=htmlspecialchars($c['reply_name'])?></p>
                    <?php endif; ?>
                    <p class="mt-1"><?=htmlspecialchars($c['content'])?></p>
                    <button onclick="replyTo(<?=$c['uid']?>)" class="text-xs text-blue-500 mt-1">回复</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<script>
function replyTo(uid){
    document.getElementById('replyInput').value = uid;
    document.querySelector('textarea[name="content"]').focus();
}
</script>
</body>
</html>
