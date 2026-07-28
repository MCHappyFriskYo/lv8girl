<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

// 必须登录访问
if(!isset($_SESSION['uid'])){
    $_SESSION['msg'] = "请先登录账号";
    header("Location: index.php");
    exit;
}
$myUid = $_SESSION['uid'];
$visitUid = isset($_GET['uid']) ? intval($_GET['uid']) : $myUid;
$msg = '';

// 提交操作：修改个性签名、更换头像、关注/取消关注
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // 修改个性签名
    if(isset($_POST['save_sign'])){
        $sign = trim($_POST['signature']);
        $update = $pdo->prepare("UPDATE user_profile SET signature=?,update_time=NOW() WHERE uid=?");
        $update->execute([$sign, $myUid]);
        $msg = "个性签名修改成功";
    }

    // 上传更换头像（核心：自动创建文件夹）
    if(isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK){
        $maxSize = 2 * 1024 * 1024;
        if($_FILES['avatar']['size'] > $maxSize){
            $msg = "头像图片大小不能超过2MB";
        }else{
            $tmpFile = $_FILES['avatar']['tmp_name'];
            // 校验文件类型
            $mime = mime_content_type($tmpFile);
            $allowType = ['image/jpeg', 'image/png'];
            if(!in_array($mime, $allowType)){
                $msg = "头像仅支持 JPG、PNG 格式图片";
            }else{
                $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $fileName = md5(time() . $myUid) . '.' . $ext;
                $savePath = "upload/avatar/";
                // 递归创建文件夹，权限755
                if(!file_exists($savePath)){
                    mkdir($savePath, 0755, true);
                }
                $fullPath = $savePath . $fileName;
                // 移动上传文件
                move_uploaded_file($tmpFile, $fullPath);
                // 更新数据库头像地址
                $pdo->prepare("UPDATE user_profile SET avatar=?, update_time=NOW() WHERE uid=?")
                    ->execute([$fullPath, $myUid]);
                $msg = "头像更换成功";
            }
        }
    }

    // 关注 / 取消关注用户
    if(isset($_POST['follow_action'])){
        $targetId = intval($_POST['target_uid']);
        if($targetId != $myUid){
            if($_POST['follow_action'] === 'add'){
                // 新增关注
                $pdo->prepare("INSERT IGNORE INTO user_relations(follow_uid, fans_uid) VALUES (?,?)")
                    ->execute([$targetId, $myUid]);
                $msg = "关注成功";
            }else{
                // 取消关注
                $pdo->prepare("DELETE FROM user_relations WHERE follow_uid=? AND fans_uid=?")
                    ->execute([$targetId, $myUid]);
                $msg = "已取消关注";
            }
        }
        header("Location: profile.php?uid=" . $targetId);
        exit;
    }
}

// 查询用户基础信息 昵称、头像、签名
$userInfoSql = "
SELECT u.id, u.username, p.avatar, p.signature
FROM cho_user u
LEFT JOIN user_profile p ON u.id = p.uid
WHERE u.id = ? LIMIT 1
";
$userStmt = $pdo->prepare($userInfoSql);
$userStmt->execute([$visitUid]);
$userInfo = $userStmt->fetch();

// 统计粉丝数量：关注此人的人
$fansTotal = $pdo->prepare("SELECT COUNT(id) FROM user_relations WHERE follow_uid = ?");
$fansTotal->execute([$visitUid]);
$fansCount = $fansTotal->fetchColumn();

// 统计关注数量：此人关注的其他人
$followTotal = $pdo->prepare("SELECT COUNT(id) FROM user_relations WHERE fans_uid = ?");
$followTotal->execute([$visitUid]);
$followCount = $followTotal->fetchColumn();

// 判断我是否已经关注该用户
$isFollowed = false;
if($visitUid != $myUid){
    $checkFollow = $pdo->prepare("SELECT id FROM user_relations WHERE follow_uid=? AND fans_uid=?");
    $checkFollow->execute([$visitUid, $myUid]);
    $isFollowed = $checkFollow->rowCount() > 0;
}

// 获取该用户发布的所有社区帖子
$postList = $pdo->prepare("SELECT * FROM posts WHERE uid = ? ORDER BY create_time DESC");
$postList->execute([$visitUid]);
$userPosts = $postList->fetchAll();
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
.btn{padding:9px 16px;border-radius:6px;font-size:14px;border:none;cursor:pointer;transition:0.2s;}
</style>
</head>
<body class="bg-gray-100 p-4 md:p-8">
<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">个人主页</h2>
        <a href="index.php" class="px-3 py-2 bg-gray-200 rounded text-sm">返回首页</a>
    </div>

    <!-- 提示消息弹窗 -->
    <?php if(!empty($msg)): ?>
    <div class="p-3 rounded mb-4 <?=str_contains($msg,'成功') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'?>">
        <?=htmlspecialchars($msg)?>
    </div>
    <?php endif; ?>

    <!-- 个人资料卡片区域 -->
    <div class="box">
        <div class="flex flex-col md:flex-row gap-6 items-center">
            <!-- 头像区域 -->
            <div class="relative">
                <img src="<?=htmlspecialchars($userInfo['avatar'])?>" class="w-28 h-28 rounded-full object-cover border-2 border-teal-600">
                <?php if($visitUid == $myUid): ?>
                <!-- 自己主页：可上传头像 -->
                <form method="post" enctype="multipart/form-data" class="mt-2 text-center">
                    <input type="file" name="avatar" accept="image/jpeg,image/png" class="text-sm" onchange="this.form.submit()">
                </form>
                <?php endif; ?>
            </div>

            <div class="flex-1 w-full">
                <h3 class="text-xl font-bold"><?=htmlspecialchars($userInfo['username'])?></h3>
                <p class="text-gray-600 my-2">个性签名：<?=htmlspecialchars($userInfo['signature'])?></p>

                <!-- 关注、粉丝统计 -->
                <div class="flex gap-6 my-3">
                    <span>关注：<?=$followCount?></span>
                    <span>粉丝：<?=$fansCount?></span>
                </div>

                <?php if($visitUid == $myUid): ?>
                <!-- 本人主页：修改个性签名表单 -->
                <form method="post">
                    <textarea name="signature" rows="2" maxlength="200" class="w-full border rounded p-2"><?=htmlspecialchars($userInfo['signature'])?></textarea>
                    <button name="save_sign" type="submit" class="mt-2 bg-teal-600 text-white btn">保存个性签名</button>
                </form>
                <?php else: ?>
                <!-- 他人主页：关注按钮 + 私信按钮 -->
                <form method="post" class="inline-block">
                    <input type="hidden" name="target_uid" value="<?=$visitUid?>">
                    <?php if($isFollowed): ?>
                        <button name="follow_action" value="del" class="bg-gray-400 text-white btn">取消关注</button>
                    <?php else: ?>
                        <button name="follow_action" value="add" class="bg-teal-600 text-white btn">+ 关注</button>
                    <?php endif; ?>
                </form>
                <a href="chat.php?uid=<?=$visitUid?>" class="ml-2 inline-block bg-blue-500 text-white btn">发送私信</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 自己发布的社区帖子列表 -->
    <div class="box">
        <h3 class="text-lg font-bold mb-4">发布的帖子</h3>
        <?php if(empty($userPosts)): ?>
            <p class="text-gray-500">暂时没有发布任何帖子</p>
        <?php else: ?>
            <?php foreach ($userPosts as $item): ?>
            <div class="border-b pb-4 mb-4">
                <a href="post_detail.php?id=<?=$item['id']?>" class="font-bold text-lg text-teal-700"><?=htmlspecialchars($item['title'])?></a>
                <p class="text-sm text-gray-500 mt-1">发布时间：<?=$item['create_time']?></p>
                <p class="mt-2 line-clamp-2 text-gray-700"><?=htmlspecialchars($item['content'])?></p>
                <?php if(!empty($item['img'])): ?>
                    <img src="<?=htmlspecialchars($item['img'])?>" class="max-h-40 rounded mt-2">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
