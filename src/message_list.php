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

// 查询所有聊天对象（去重）
$sql = "
SELECT DISTINCT IF(send_uid=?,recv_uid,send_uid) as chat_uid, u.username, p.avatar,
(SELECT msg_content FROM private_message 
WHERE (send_uid=chat_uid AND recv_uid=?) OR (send_uid=? AND recv_uid=chat_uid) 
ORDER BY create_time DESC LIMIT 1) last_msg,
MAX(create_time) last_time,
SUM(CASE WHEN recv_uid=? AND is_read=0 THEN 1 ELSE 0 END) unread
FROM private_message
LEFT JOIN cho_user u ON chat_uid = u.id
LEFT JOIN user_profile p ON chat_uid = p.uid
WHERE send_uid=? OR recv_uid=?
GROUP BY chat_uid
ORDER BY last_time DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$uid,$uid,$uid,$uid,$uid,$uid]);
$chatList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>私信列表</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-100 p-4 md:p-8">
<div class="max-w-2xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">我的私信</h2>
        <a href="community.php" class="px-3 py-2 bg-gray-200 rounded text-sm">返回社区</a>
    </div>

    <?php if(empty($chatList)): ?>
    <div class="bg-white p-10 rounded text-center text-gray-500">暂无私信会话</div>
    <?php else: ?>
    <?php foreach($chatList as $item): ?>
    <a href="chat.php?uid=<?=$item['chat_uid']?>" class="block bg-white rounded p-4 border mb-3 hover:bg-gray-50">
        <div class="flex items-center gap-3">
            <img src="<?=htmlspecialchars($item['avatar'])?>" class="w-12 h-12 rounded-full">
            <div class="flex-1">
                <div class="flex justify-between">
                    <span class="font-medium"><?=htmlspecialchars($item['username'])?></span>
                    <span class="text-xs text-gray-400"><?=$item['last_time']?></span>
                </div>
                <p class="text-sm text-gray-600 truncate mt-1"><?=htmlspecialchars($item['last_msg'])?></p>
            </div>
            <?php if($item['unread']>0): ?>
            <span class="bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center"><?=$item['unread']?></span>
            <?php endif; ?>
        </div>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
