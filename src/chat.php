<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";
if(!isset($_SESSION['uid'])){
    $_SESSION['msg'] = "请登录";
    header("Location: index.php");
    exit;
}
$myUid = $_SESSION['uid'];
$targetUid = intval($_GET['uid'] ?? 0);
if($targetUid <= 0 || $targetUid == $myUid){
    header("Location: message_list.php");
    exit;
}

// 发送消息
if($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['msg']))){
    $content = trim($_POST['msg']);
    $pdo->prepare("INSERT INTO private_message(send_uid,recv_uid,msg_content) VALUES (?,?,?)")->execute([$myUid,$targetUid,$content]);
    header("Location: chat.php?uid=".$targetUid);
    exit;
}

// 把对方未读消息全部标记已读
$pdo->prepare("UPDATE private_message SET is_read=1 WHERE recv_uid=? AND send_uid=? AND is_read=0")->execute([$myUid,$targetUid]);

// 获取聊天全部记录
$msgSql = "
SELECT pm.*,su.username send_name,su.avatar send_ava,ru.username recv_name,ru.avatar recv_ava
FROM private_message pm
LEFT JOIN user_profile su ON pm.send_uid = su.uid
LEFT JOIN cho_user suser ON pm.send_uid = suser.id
LEFT JOIN user_profile ru ON pm.recv_uid = ru.uid
LEFT JOIN cho_user ruser ON pm.recv_uid = ruser.id
WHERE (send_uid=? AND recv_uid=?) OR (send_uid=? AND recv_uid=?)
ORDER BY pm.create_time ASC
";
$msgs = $pdo->prepare($msgSql);
$msgs->execute([$myUid,$targetUid,$targetUid,$myUid]);
$msgList = $msgs->fetchAll();

// 获取对方昵称头像
$userInfo = $pdo->prepare("SELECT u.username,p.avatar FROM cho_user u LEFT JOIN user_profile p ON u.id=p.uid WHERE u.id=?");
$userInfo->execute([$targetUid]);
$targetUser = $userInfo->fetch();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>与<?=htmlspecialchars($targetUser['username'])?>聊天</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
<style>
.chat-self{background:#0d9488;color:white;border-radius:12px 12px 2px 12px;padding:8px 12px;max-w-[75%]}
.chat-other{background:#eee;color:#333;border-radius:12px 12px 12px 2px;padding:8px 12px;max-w-[75%]}
</style>
</head>
<body class="bg-gray-100 h-screen flex flex-col">
<div class="bg-white border-b p-3 flex items-center gap-3">
    <a href="message_list.php"><i class="fa fa-arrow-left text-lg"></i></a>
    <img src="<?=htmlspecialchars($targetUser['avatar'])?>" class="w-9 h-9 rounded-full">
    <span class="font-medium"><?=htmlspecialchars($targetUser['username'])?></span>
</div>

<!-- 聊天记录区域 -->
<div class="flex-1 overflow-y-auto p-4 space-y-3">
    <?php if(empty($msgList)): ?>
    <p class="text-center text-gray-400 mt-20">暂无聊天消息，打个招呼吧~</p>
    <?php else: ?>
    <?php foreach($msgList as $m): ?>
    <?php if($m['send_uid'] == $myUid): ?>
    <div class="flex justify-end">
        <div class="chat-self"><?=htmlspecialchars($m['msg_content'])?></div>
    </div>
    <?php else: ?>
    <div class="flex justify-start">
        <div class="chat-other"><?=htmlspecialchars($m['msg_content'])?></div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- 输入框底部 -->
<div class="bg-white border-t p-3">
    <form method="post" class="flex gap-2">
        <input type="text" name="msg" autocomplete="off" class="flex-1 border rounded p-2" placeholder="输入消息...">
        <button type="submit" class="bg-teal-600 text-white px-4 rounded">发送</button>
    </form>
</div>
<script>
// 页面滚动到底部
window.onload = ()=>{
    let box = document.querySelector('.flex-1');
    box.scrollTop = box.scrollHeight;
}
</script>
</body>
</html>
