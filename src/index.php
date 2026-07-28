<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

$msg = '';
// 登录逻辑
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT id, username, password, role FROM cho_user WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && $user['password'] === $password) {
        $_SESSION['uid'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $msg = "登录成功";
        header("Refresh:1;url=index.php");
    } else {
        $msg = "用户名或密码错误";
    }
}

// 退出登录
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$isLogin = isset($_SESSION['uid']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LunaticChO 化学竞赛平台</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
<style>
body {
    background-color: #f4f6f8;
}
.card-item {
    transition: all 0.2s;
}
.card-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 12px #ddd;
}
</style>
</head>
<body class="py-10 px-4">
<div class="max-w-4xl mx-auto">
    <div class="text-center mb-10">
        <h1 class="text-[#0d9488] text-3xl font-bold mb-2">LunaticChO 化学竞赛平台</h1>
        <p class="text-gray-500">刷题 · 联考作答 · 社区交流 · 私信聊天</p>
    </div>

    <!-- 系统提示消息 -->
    <?php if (!empty($msg)): ?>
    <div class="mb-6 p-4 rounded text-center <?=str_contains($msg,'成功') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'?>">
        <?=htmlspecialchars($msg)?>
    </div>
    <?php endif; ?>

    <?php if (!$isLogin): ?>
    <!-- 未登录：登录表单 -->
    <div class="bg-white rounded-lg border p-6 max-w-md mx-auto">
        <h2 class="text-xl font-bold text-center mb-6">账号登录</h2>
        <form method="post">
            <div class="mb-4">
                <label class="block mb-2 text-sm font-medium">用户名</label>
                <input type="text" name="username" required class="w-full border rounded p-2">
            </div>
            <div class="mb-6">
                <label class="block mb-2 text-sm font-medium">密码</label>
                <input type="password" name="password" required class="w-full border rounded p-2">
            </div>
            <button name="login" type="submit" class="w-full bg-[#0d9488] text-white py-2 rounded">登录</button>
        </form>
    </div>

    <?php else: ?>
    <!-- 已登录用户信息栏 -->
    <div class="bg-white rounded border p-4 flex justify-between items-center mb-6">
        <div>
            <span class="font-medium">欢迎你：<?=htmlspecialchars($_SESSION['username']) ?></span>
            <?php if ($_SESSION['role'] == 1): ?>
                <span class="ml-2 text-xs bg-teal-100 text-teal-700 px-2 py-1 rounded">教师管理员</span>
            <?php endif; ?>
        </div>
        <a href="index.php?logout=1" class="text-red-500 text-sm">退出登录</a>
    </div>

    <!-- 功能卡片网格 -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <!-- 原有联考相关 -->
        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='exam_download.php'">
            <i class="fa fa-file-text-o text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">联考试卷下载</h3>
            <p class="text-xs text-gray-500 mt-1">下载PDF试卷与答题卡</p>
        </div>

        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='upload_card.php'">
            <i class="fa fa-cloud-upload text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">上传答题卡</h3>
            <p class="text-xs text-gray-500 mt-1">提交6面手写答卷等待批改</p>
        </div>

        <?php if ($_SESSION['role'] == 1): ?>
        <!-- 教师专属后台入口 -->
        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='admin.php'">
            <i class="fa fa-cog text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">教师后台</h3>
            <p class="text-xs text-gray-500 mt-1">创建试卷、批改成绩</p>
        </div>
        <?php endif; ?>

        <!-- 新增社区三大功能 -->
        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='community.php'">
            <i class="fa fa-comments text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">社区广场</h3>
            <p class="text-xs text-gray-500 mt-1">发帖交流、浏览评论</p>
        </div>

        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='profile.php'">
            <i class="fa fa-user text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">个人中心</h3>
            <p class="text-xs text-gray-500 mt-1">头像、签名、关注粉丝</p>
        </div>

        <div class="card-item p-5 bg-white rounded border cursor-pointer" onclick="location.href='message_list.php'">
            <i class="fa fa-envelope text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">私信消息</h3>
            <p class="text-xs text-gray-500 mt-1">一对一聊天对话</p>
        </div>
    </div>
    <?php endif; ?>

    <footer class="mt-12 text-center text-sm text-gray-400">
        LunaticChO © 2026 化学竞赛学习平台
    </footer>
</div>
</body>
</html>
