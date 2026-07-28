<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

$msg = "";

// 用户登录
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $stmt = $pdo->prepare("SELECT id,username,password,role FROM cho_user WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if($user && $user['password'] === $password){
        $_SESSION['uid'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $msg = "登录成功";
        header("Refresh:1;url=index.php");
        exit;
    }else{
        $msg = "账号或密码错误";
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
    background:#f4f6f8;
}
.nav-btn{
    padding: 8px 14px;
    border-radius:6px;
    font-size:14px;
    text-decoration:none;
    transition:0.2s;
}
.nav-btn:hover{
    background:#0d9488;
    color:#fff;
}
.card-item{
    transition:0.2s all;
}
.card-item:hover{
    transform: translateY(-4px);
    box-shadow: 0 4px 12px #ddd;
}
</style>
</head>
<body class="px-4 py-6">
<div class="max-w-5xl mx-auto">

<!-- ========== 顶部导航栏 完整还原 ========== -->
<div class="bg-white border rounded-lg p-3 mb-6 flex flex-wrap justify-between items-center gap-2">
    <div class="flex flex-wrap gap-1">
        <a href="index.php" class="nav-btn bg-teal-100 text-teal-700">首页</a>
        <a href="exam_download.php" class="nav-btn text-gray-700">联考试卷下载</a>
        <a href="upload_card.php" class="nav-btn text-gray-700">上传答题卡</a>
        <a href="community.php" class="nav-btn text-gray-700">社区广场</a>
        <a href="profile.php" class="nav-btn text-gray-700">个人中心</a>
        <a href="message_list.php" class="nav-btn text-gray-700">私信消息</a>
        <?php if($isLogin && $_SESSION['role'] == 1): ?>
        <a href="admin.php" class="nav-btn text-gray-700">教师后台</a>
        <?php endif; ?>
    </div>

    <!-- 右上角 登录/注册/退出按钮 -->
    <div>
        <?php if($isLogin): ?>
            <span class="text-sm mr-2">欢迎：<?=htmlspecialchars($_SESSION['username'])?></span>
            <a href="index.php?logout" class="nav-btn bg-red-50 text-red-600">退出登录</a>
        <?php else: ?>
            <a href="#" class="nav-btn bg-gray-100 text-gray-700" id="openLogin">登录</a>
        <?php endif; ?>
    </div>
</div>

<!-- ========== 公告区域 ========== -->
<div class="bg-teal-50 border border-teal-200 rounded-lg p-4 mb-6 text-center text-teal-800">
    <i class="fa fa-bullhorn mr-2"></i>
    平台公告：支持答题卡6面上传、教师逐题打分、社区发帖交流、私信聊天，欢迎大家使用！
</div>

<!-- 系统提示消息弹窗 -->
<?php if(!empty($msg)): ?>
<div class="p-4 rounded mb-5 text-center <?=str_contains($msg,'成功')?'bg-green-100 text-green-700':'bg-red-100 text-red-600'?>">
    <?=htmlspecialchars($msg)?>
</div>
<?php endif; ?>

<!-- ========== 登录弹窗盒子（未登录点击右上角登录弹出） ========== -->
<div id="loginBox" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-[90%] max-w-sm">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold">账号登录</h3>
            <span id="closeLogin" class="cursor-pointer text-gray-400 text-xl">&times;</span>
        </div>
        <form method="post">
            <div class="mb-4">
                <label class="text-sm block mb-1">用户名</label>
                <input type="text" name="username" required class="w-full border rounded p-2">
            </div>
            <div class="mb-5">
                <label class="text-sm block mb-1">密码</label>
                <input type="password" name="password" required class="w-full border rounded p-2">
            </div>
            <button name="login" type="submit" class="w-full bg-[#0d9488] text-white py-2 rounded">登录</button>
        </form>
    </div>
</div>

<!-- ========== 功能卡片区域 ========== -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-5">
    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='exam_download.php'">
        <i class="fa fa-file-text-o text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">联考试卷下载</h3>
        <p class="text-xs text-gray-500 mt-1">下载试卷、答题卡PDF文件</p>
    </div>

    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='upload_card.php'">
        <i class="fa fa-cloud-upload text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">上传答题卡</h3>
        <p class="text-xs text-gray-500 mt-1">6面答题卡拍照提交，可随时修改</p>
    </div>

    <?php if($isLogin && $_SESSION['role'] == 1): ?>
    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='admin.php'">
        <i class="fa fa-cog text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">教师管理后台</h3>
        <p class="text-xs text-gray-500 mt-1">创建试卷、设置题号、批改成绩排行</p>
    </div>
    <?php endif; ?>

    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='community.php'">
        <i class="fa fa-comments text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">社区广场</h3>
        <p class="text-xs text-gray-500 mt-1">发帖分享、评论互动交流</p>
    </div>

    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='profile.php'">
        <i class="fa fa-user text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">个人中心</h3>
        <p class="text-xs text-gray-500 mt-1">更换头像、个性签名、关注粉丝</p>
    </div>

    <div class="card-item bg-white border rounded p-5 cursor-pointer" onclick="location.href='message_list.php'">
        <i class="fa fa-envelope text-[#0d9488] text-2xl mb-2"></i>
        <h3 class="font-medium">私信消息</h3>
        <p class="text-xs text-gray-500 mt-1">一对一私聊，查看未读消息</p>
    </div>
</div>

<!-- 页脚 -->
<div class="mt-14 text-center text-sm text-gray-400">
    LunaticChO © 2026 化学竞赛学习平台
</div>
</div>

<script>
// 登录弹窗开关
const openBtn = document.getElementById('openLogin');
const closeBtn = document.getElementById('closeLogin');
const box = document.getElementById('loginBox');
if(openBtn){
    openBtn.onclick = (e)=>{
        e.preventDefault();
        box.classList.remove('hidden');
    }
}
closeBtn.onclick = ()=>{
    box.classList.add('hidden');
}
box.onclick = (e)=>{
    if(e.target === box) box.classList.add('hidden');
}
</script>
</body>
</html>
