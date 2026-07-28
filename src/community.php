<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";
if(!isset($_SESSION['uid'])){
    $_SESSION['msg'] = "登录后进入社区";
    header("Location: index.php");
    exit;
}
$uid = $_SESSION['uid'];
$isAdmin = ($_SESSION['role'] == 1);
$msg = '';

// 删除帖子操作
if(isset($_GET['del_post']) && !empty($_GET['del_post'])){
    $pid = intval($_GET['del_post']);
    // 查询帖子归属、配图地址
    $getPost = $pdo->prepare("SELECT uid,img FROM posts WHERE id = ?");
    $getPost->execute([$pid]);
    $postInfo = $getPost->fetch();

    if($postInfo){
        // 权限校验：自己的帖子 或者 管理员
        if($postInfo['uid'] == $uid || $isAdmin){
            // 删除服务器图片文件
            if(!empty($postInfo['img']) && file_exists($postInfo['img'])){
                unlink($postInfo['img']);
            }
            // 删除帖子 + 所有评论
            $pdo->prepare("DELETE FROM post_comments WHERE post_id = ?")->execute([$pid]);
            $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$pid]);
            $msg = "帖子删除成功";
        }else{
            $msg = "无权删除该帖子";
        }
    }
    header("Location: community.php");
    exit;
}

// 发布新帖子
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])){
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $imgPath = '';
    if(empty($title) || empty($content)){
        $msg = "标题和内容不能为空";
    }else{
        // 上传帖子配图
        if(isset($_FILES['post_img']) && $_FILES['post_img']['error'] == UPLOAD_ERR_OK){
            $mime = mime_content_type($_FILES['post_img']['tmp_name']);
            $allow = ['image/jpeg','image/png'];
            if(in_array($mime,$allow) && $_FILES['post_img']['size'] < 3*1024*1024){
                $ext = pathinfo($_FILES['post_img']['name'],PATHINFO_EXTENSION);
                $name = md5(time().$uid.rand()).'.'.$ext;
                $saveDir = "upload/post/";
                // 自动创建目录
                if (!file_exists($saveDir)) {
                    mkdir($saveDir, 0755, true);
                }
                $imgPath = $saveDir . $name;
                move_uploaded_file($_FILES['post_img']['tmp_name'],$imgPath);
            }
        }
        $ins = $pdo->prepare("INSERT INTO posts(uid,title,content,img) VALUES (?,?,?,?)");
        $ins->execute([$uid,$title,$content,$imgPath]);
        $msg = "帖子发布成功";
    }
}

// 读取所有帖子，关联用户头像昵称
$listSql = "
SELECT p.*,u.username,pr.avatar
FROM posts p
LEFT JOIN cho_user u ON p.uid=u.id
LEFT JOIN user_profile pr ON p.uid=pr.uid
ORDER BY p.create_time DESC
";
$allPosts = $pdo->query($listSql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>社区广场</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-100 p-4 md:p-8">
<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">社区广场</h2>
        <div class="flex gap-3">
            <a href="profile.php" class="px-3 py-2 bg-gray-200 rounded text-sm">个人主页</a>
            <a href="message_list.php" class="px-3 py-2 bg-gray-200 rounded text-sm">私信</a>
            <a href="index.php" class="px-3 py-2 bg-gray-200 rounded text-sm">首页</a>
        </div>
    </div>
    <?php if($msg): ?>
    <div class="p-3 rounded mb-4 <?=str_contains($msg,'成功')?'bg-green-100 text-green-700':'bg-red-100 text-red-600'?>"><?=$msg?></div>
    <?php endif; ?>

    <!-- 发帖表单 -->
    <div class="bg-white rounded-lg p-5 mb-6 border">
        <h3 class="font-bold text-lg mb-3">发布新帖子</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="text" name="title" placeholder="帖子标题" class="w-full border rounded p-2 mb-3">
            <textarea name="content" rows="4" placeholder="写下你的内容..." class="w-full border rounded p-2 mb-3"></textarea>
            <div class="mb-3">
                <label class="text-sm">添加配图（选填）</label>
                <input type="file" name="post_img" accept="image/jpeg,image/png">
            </div>
            <button name="submit_post" type="submit" class="bg-teal-600 text-white px-5 py-2 rounded">发布帖子</button>
        </form>
    </div>

    <!-- 帖子列表 -->
    <?php if(empty($allPosts)): ?>
    <div class="bg-white p-10 text-center rounded text-gray-500">暂无帖子，快来发布第一条吧~</div>
    <?php else: ?>
    <?php foreach($allPosts as $item): ?>
    <div class="bg-white rounded-lg p-5 mb-4 border">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-3">
                <img src="<?=htmlspecialchars($item['avatar'])?>" class="w-10 h-10 rounded-full object-cover">
                <div>
                    <a href="profile.php?uid=<?=$item['uid']?>" class="font-medium"><?=htmlspecialchars($item['username'])?></a>
                    <p class="text-xs text-gray-500"><?=$item['create_time']?></p>
                </div>
            </div>
            <!-- 删除按钮：本人 or 管理员可见 -->
            <?php if($item['uid'] == $uid || $isAdmin): ?>
            <a href="?del_post=<?=$item['id']?>" onclick="return confirm('确定要永久删除这条帖子？评论和图片都会被清空')" class="text-red-500 text-sm">
                <i class="fa fa-trash"></i> 删除
            </a>
            <?php endif; ?>
        </div>
        <a href="post_detail.php?id=<?=$item['id']?>" class="text-xl font-bold text-teal-700"><?=htmlspecialchars($item['title'])?></a>
        <p class="my-3"><?=htmlspecialchars($item['content'])?></p>
        <?php if(!empty($item['img'])): ?>
        <img src="<?=htmlspecialchars($item['img'])?>" class="max-h-60 rounded">
        <?php endif; ?>
        <div class="mt-3 text-sm">
            <a href="post_detail.php?id=<?=$item['id']?>" class="text-blue-500">查看详情 & 评论</a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
