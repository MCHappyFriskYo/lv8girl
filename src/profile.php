<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

// 必须登录
if(!isset($_SESSION['uid'])){
    $_SESSION['msg'] = "请先登录";
    header("Location: index.php");
    exit;
}
$myUid = $_SESSION['uid'];
$visitUid = isset($_GET['uid']) ? intval($_GET['uid']) : $myUid;
$msg = '';

// 上传修改头像+个性签名
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // 修改签名
    if(isset($_POST['save_sign'])){
        $sign = trim($_POST['signature']);
        $up = $pdo->prepare("UPDATE user_profile SET signature=?,update_time=NOW() WHERE uid=?");
        $up->execute([$sign,$myUid]);
        $msg = "个性签名修改成功";
    }
    // 上传头像
    if(isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0){
        $max = 2*1024*1024;
        if($_FILES['avatar']['size'] > $max){
            $msg = "头像不能超过2MB";
        }else{
            $mime = mime_content_type($_FILES['avatar']['tmp_name']);
            $allow = ['image/jpeg','image/png'];
            if(!in_array($mime,$allow)){
                $msg = "仅支持jpg/png图片";
            }else{
                $ext = pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION);
                $name = md5(time().$myUid).'.'.$ext;
                $path = "upload/avatar/".$name;
                move_uploaded_file($_FILES['avatar']['tmp_name'],$path);
                $pdo->prepare("UPDATE user_profile SET avatar=?,update_time=NOW() WHERE uid=?")->execute([$path,$myUid]);
                $msg = "头像更换成功";
            }
        }
    }
    // 关注 / 取消关注
    if(isset($_POST['follow_action'])){
        $target = intval($_POST['target_uid']);
        if($target != $myUid){
            if($_POST['follow_action'] == 'add'){
                $pdo->prepare("INSERT IGNORE INTO user_relations(follow_uid,fans_uid) VALUES (?,?)")->execute([$target,$myUid]);
                $msg = "关注成功";
            }else{
                $pdo->prepare("DELETE FROM user_relations WHERE follow_uid=? AND fans_uid=?")->execute([$target,$myUid]);
                $msg = "已取消关注";
            }
        }
        header("Location: profile.php?uid=".$target);
        exit;
    }
}

// 获取用户基础信息
$userSql = "
SELECT u.id,u.username,p.avatar,p.signature
FROM cho_user u
LEFT JOIN user_profile p ON u.id=p.uid
WHERE u.id=? LIMIT 1
";
$user = $pdo->prepare($userSql);
$user->execute([$visitUid]);
$userInfo = $user->fetch();

// 统计：粉丝数、关注数
$fansCount = $pdo->prepare("SELECT COUNT(*) FROM user_relations WHERE follow_uid=?");
$fansCount->execute([$visitUid]);
$fans = $fansCount->fetchColumn();

$followCount = $pdo->prepare("SELECT COUNT(*) FROM user_relations WHERE fans_uid=?");
$followCount->execute([$visitUid]);
$follows = $followCount->fetchColumn();

// 判断我是否已关注此人
$isFollow = false;
if($visitUid != $myUid){
    $check = $pdo->prepare("SELECT id FROM user_relations WHERE follow_uid=? AND fans_uid=?");
    $check->execute([$visitUid,$myUid]);
    $isFollow = $check->rowCount() > 0;
}

// 获取该用户发布的所有帖子
$postList = $pdo->prepare("SELECT * FROM posts WHERE uid=? ORDER BY create_time DESC");
$postList->execute([$visitUid]);
$posts = $postList->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>个人主页</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
<style>
.box{background:#fff;border-radius:10px;border:1px solid #eee;padding:20px;margin-bottom:16px;}
.btn{px-4 py-2 rounded text-sm}
</style>
</head>
<body class="bg-gray-100 p-4 md:p-8">
<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">个人主页</h2>
        <a href="index.php" class="px-3 py-2 bg-gray-200 rounded text-sm">返回首页</a>
    </div>
    <?php if($msg): ?>
    <div class="p-3 rounded mb-4 <?=str_contains($msg,'成功')?'bg-green-100 text-green-700':'bg-red-100 text-red-600'?>">
        <?=$msg?>
    </div>
    <?php endif; ?>

    <!-- 个人资料卡片 -->
    <div class="box">
        <div class="flex flex-col md:flex-row gap-6 items-center">
            <div class="relative">
                <img src="<?=htmlspecialchars($userInfo['avatar'])?>" class="w-28 h-28 rounded-full object-cover border">
                <?php if($visitUid == $myUid): ?>
                <form method="post" enctype="multipart/form-data" class="mt-2 text-center">
                    <input type="file" name="avatar" accept="image/jpeg,image/png" class="text-sm" onchange="this.form.submit()">
                </form>
                <?php endif; ?>
            </div>
            <div class="flex-1 w-full">
                <h3 class="text-xl font-bold"><?=htmlspecialchars($userInfo['username'])?></h3>
                <p class="text-gray-600 my-2">签名：<?=htmlspecialchars($userInfo['signature'])?></p>
                <div class="flex gap-6 my-3">
                    <span>关注：<?=$follows?></span>
                    <span>粉丝：<?=$fans?></span>
                </div>

                <?php if($visitUid == $myUid): ?>
                <!-- 修改签名 -->
                <form method="post" class="mt-3">
                    <textarea name="signature" rows="2" class="w-full border rounded p-2" maxlength="200"><?=htmlspecialchars($userInfo['signature'])?></textarea>
                    <button name="save_sign" type="submit" class="mt-2 bg-teal-600 text-white px-4 py-2 rounded">保存签名</button>
                </form>
                <?php else: ?>
                <!-- 他人主页：关注+发私信 -->
                <form method="post" class="inline-block">
                    <input type="hidden" name="target_uid" value="<?=$visitUid?>">
                    <?php if($isFollow): ?>
                    <button name="follow_action" value="del" class="bg-gray-400 text-white px-4 py-2 rounded">取消关注</button>
                    <?php else: ?>
                    <button name="follow_action" value="add" class="bg-teal-600 text-white px-4 py-2 rounded">+ 关注</button>
                    <?php endif; ?>
                </form>
                <a href="chat.php?uid=<?=$visitUid?>" class="ml-2 inline-block bg-blue-500 text-white px-4 py-2 rounded">发私信</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 我的帖子 -->
    <div class="box">
        <h3 class="text-lg font-bold mb-4">发布的帖子</h3>
        <?php if(empty($posts)): ?>
        <p class="text-gray-500">暂无帖子</p>
        <?php else: ?>
        <?php foreach($posts as $p): ?>
        <div class="border-b pb-4 mb-4">
            <a href="post_detail.php?id=<?=$p['id']?>" class="font-bold text-lg text-blue-600"><?=htmlspecialchars($p['title'])?></a>
            <p class="text-sm text-gray-500 mt-1"><?=$p['create_time']?></p>
            <p class="mt-2 line-clamp-2"><?=htmlspecialchars($p['content'])?></p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
