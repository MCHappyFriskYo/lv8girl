<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

$msg = "";

// 登录处理
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])){
    $username = trim($_POST['username']);
    $pwd = trim($_POST['password']);

    $res = $pdo->prepare("SELECT id,username,password,role FROM cho_user WHERE username = ?");
    $res->execute([$username]);
    $user = $res->fetch();

    if($user && $user['password'] === $pwd){
        $_SESSION['uid'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $msg = "登录成功！";
        header("Refresh: 1; url=index.php");
        exit;
    }else{
        $msg = "用户名或密码错误";
    }
}

// 退出登录
if(isset($_GET['logout'])){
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
body{
    background: #f4f6f8;
}
.card-box{
    transition: 0.2s all ease;
}
.card-box:hover{
    transform: translateY(-3px);
    box-shadow: 0 3px 10px #dddddd;
}
</style>
</head>
<body class="px-4 py-10">
<div class="max-w-4xl mx-auto">
    <!-- 网站标题 -->
    <div class="text-center mb-8">
        <h1 class="text-[#0d9488] text-3xl font-bold mb-2">LunaticChO 化学竞赛平台</h1>
        <p class="text-gray-500">线上联考作答 | 答题卡批改 | 社区交流 | 私信聊天</p>
    </div>

    <!-- 提示消息 -->
    <?php if(!empty($msg)): ?>
    <div class="p-3 rounded mb-5 text-center <?=str_contains($msg,'成功') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'?>">
        <?=htmlspecialchars($msg)?>
    </div>
    <?php endif; ?>

    <!-- 顶部状态栏 -->
    <div class="bg-white border rounded p-4 flex justify-between items-center mb-6">
        <?php if($isLogin): ?>
            <div>
                欢迎：<span class="font-medium"><?=htmlspecialchars($_SESSION['username'])?></span>
                <?php if($_SESSION['role'] == 1): ?>
                    <span class="ml-2 text-xs bg-teal-100 text-teal-700 px-2 py-1 rounded">教师</span>
                <?php endif; ?>
            </div>
            <a href="index.php?logout" class="text-red-500 text-sm">退出登录</a>
        <?php else: ?>
            <span class="text-gray-500">游客访问，登录后解锁全部功能</span>
            <span class="text-sm text-teal-600">下方可登录账号</span>
        <?php endif; ?>
    </div>

    <!-- 登录表单 未登录显示 -->
    <?php if(!$isLogin): ?>
    <div class="bg-white border rounded p-6 max-w-md mx-auto mb-8">
        <h2 class="text-xl font-semibold text-center mb-5">账号登录</h2>
        <form method="post">
            <div class="mb-4">
                <label class="block mb-1 text-sm">用户名</label>
                <input type="text" name="username" required class="w-full border rounded p-2">
            </div>
            <div class="mb-5">
                <label class="block mb-1 text-sm">密码</label>
                <input type="password" name="password" required class="w-full border rounded p-2">
            </div>
            <button name="login_submit" type="submit" class="w-full bg-[#0d9488] text-white py-2 rounded">登录</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- 全部功能卡片区域 -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <!-- 原有联考功能 -->
        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='exam_download.php'">
            <i class="fa fa-file-text-o text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">联考试卷下载</h3>
            <p class="text-xs text-gray-500 mt-1">下载试卷与答题卡PDF</p>
        </div>

        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='upload_card.php'">
            <i class="fa fa-cloud-upload text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">上传答题卡</h3>
            <p class="text-xs text-gray-500 mt-1">提交6面手写答卷等待批改</p>
        </div>

        <!-- 教师专属后台 仅登录教师可见 -->
        <?php if($isLogin && $_SESSION['role'] === 1): ?>
        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='admin.php'">
            <i class="fa fa-cog text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">教师管理后台</h3>
            <p class="text-xs text-gray-500 mt-1">创建试卷、批改成绩、管理答题卡</p>
        </div>
        <?php endif; ?>

        <!-- 新增社区三套入口 -->
        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='community.php'">
            <i class="fa fa-comments text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">社区广场</h3>
            <p class="text-xs text-gray-500 mt-1">发布帖子、浏览评论交流</p>
        </div>

        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='profile.php'">
            <i class="fa fa-user text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">个人中心</h3>
            <p class="text-xs text-gray-500 mt-1">修改头像签名、关注粉丝、我的帖子</p>
        </div>

        <div class="card-box bg-white border rounded p-5 cursor-pointer" onclick="location.href='message_list.php'">
            <i class="fa fa-envelope text-[#0d9488] text-2xl mb-2"></i>
            <h3 class="font-medium">私信消息</h3>
            <p class="text-xs text-gray-500 mt-1">好友一对一聊天对话</p>
        </div>
    </div>

    <!-- 页脚 -->
    <div class="mt-12 text-center text-sm text-gray-400">
        LunaticChO © 2026 化学竞赛学习平台
    </div>
</div>
</body>
</html>
