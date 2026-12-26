<?php
require_once "config.php";

// 退出登录
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);

$isLogin = isset($_SESSION['uid']);
$loginName = $_SESSION['username'] ?? '';
$isTeacher = ($isLogin && ($_SESSION['role'] ?? 0) == 1);

// 平台公告
$noticeList = $pdo->query("SELECT content,create_time FROM notice ORDER BY create_time DESC LIMIT 3")->fetchAll();

// 周常小测（paper_type=2）
$weekList = $pdo->query("SELECT id,title,time_limit,full_score FROM paper WHERE paper_type=2 AND is_publish=1 ORDER BY create_time DESC")->fetchAll();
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
  .plain-card{background:#fff;border:1px solid #d1d5db;border-radius:8px;padding:20px;box-shadow:0 1px 4px #eee;}
  .btn{padding:8px 14px;border-radius:6px;font-size:14px;border:0;cursor:pointer;}
  .btn-primary{background:#0d9488;color:#fff;}
  .btn-primary:hover{background:#0f766e;}
  .btn-outline{border:1px solid #d1d5db;background:#fff;}
  .btn-outline:hover{background:#f9fafb;}
  .head-nav-link{padding:0 4px;padding-bottom:4px;transition:0.2s;color:#4b5568;}
  .head-nav-link:hover{color:#0d9488;}
  .nav-active{color:#0d9488;border-bottom:2px solid #0d9488;}
</style>
</head>
<body class="bg-[#f4f6f8]">

<!-- 顶部导航 -->
<header class="sticky top-0 z-50 bg-white border-b border-[#d1d5db]">
  <div class="container mx-auto px-4 py-4 flex items-center justify-between">
    <a href="#" class="text-xl font-bold text-[#0d9488] flex items-center gap-2">
      <i class="fa fa-flask"></i>LunaticChO
    </a>
    <!-- 电脑端导航 -->
    <div class="hidden md:flex gap-6 items-center">
      <a href="#" class="py-1 cursor-pointer head-nav-link nav-active">主页</a>
      <a href="exam_download.php" class="py-1 head-nav-link">联考下载</a>
      <a href="#magazine" class="py-1 head-nav-link">燕石博物志</a>
      <a href="#weekly" class="py-1 head-nav-link">周常小测</a>
      <a href="community.php" class="py-1 head-nav-link">社区</a>
    </div>
    <div class="hidden md:flex gap-3 items-center">
      <?php if(!$isLogin): ?>
        <button class="btn btn-outline" onclick="openModal('login')">登录</button>
        <button class="btn btn-primary" onclick="openModal('register')">注册</button>
      <?php else: ?>
        <span class="text-[#0d9488] font-medium"><?=htmlspecialchars($loginName)?></span>
        <?php if($isTeacher): ?>
          <a href="admin.php" class="btn btn-primary text-sm">教师后台</a>
        <?php endif; ?>
        <a href="?logout=1" class="btn btn-outline">退出</a>
      <?php endif; ?>
    </div>
    <button class="md:hidden text-xl" onclick="toggleMobileMenu()">
      <i class="fa fa-bars"></i>
    </button>
  </div>
  <!-- 移动端下拉菜单 -->
  <div id="mobileMenu" class="hidden md:hidden px-4 pb-4 flex flex-col gap-3 border-t">
    <a href="#" class="py-2 border-b cursor-pointer">主页</a>
    <a href="exam_download.php" class="py-2 border-b">联考下载</a>
    <a href="#magazine" class="py-2 border-b">燕石博物志</a>
    <a href="#weekly" class="py-2 border-b">周常小测</a>
    <a href="community.php" class="py-2 border-b">社区</a>
    <?php if(!$isLogin): ?>
      <div class="flex gap-3 mt-2">
        <button class="btn btn-outline flex-1" onclick="openModal('login')">登录</button>
        <button class="btn btn-primary flex-1" onclick="openModal('register')">注册</button>
      </div>
    <?php endif; ?>
  </div>
</header>

<main class="container mx-auto px-4 py-8">
  <div class="max-w-4xl mx-auto">

    <!-- 页头 -->
    <h1 class="text-3xl font-bold mb-2">LunaticChO 化学竞赛平台</h1>
    <p class="text-gray-500 mb-6">周常在线答题 | 联考文件单独下载 | 竞赛刊物阅读</p>

    <!-- 功能入口 -->
    <div class="plain-card mb-6">
      <h2 class="text-lg font-semibold mb-3">功能入口</h2>
      <div class="grid md:grid-cols-3 gap-4">
        <div class="p-4 bg-gray-50 rounded border cursor-pointer hover:bg-gray-100" onclick="location.href='exam_download.php'">
          <i class="fa fa-download text-[#0d9488] text-xl mb-2"></i>
          <h3 class="font-medium">联考下载</h3>
          <p class="text-xs text-gray-500">下载试卷&答题卡PDF</p>
        </div>
        <div class="p-4 bg-gray-50 rounded border cursor-pointer hover:bg-gray-100" onclick="location.href='#weekly'">
          <i class="fa fa-list-alt text-[#0d9488] text-xl mb-2"></i>
          <h3 class="font-medium">周常小测</h3>
          <p class="text-xs text-gray-500">在线作答提交批改</p>
        </div>
        <div class="p-4 bg-gray-50 rounded border cursor-pointer hover:bg-gray-100" onclick="location.href='#magazine'">
          <i class="fa fa-book text-[#0d9488] text-xl mb-2"></i>
          <h3 class="font-medium">燕石博物志</h3>
          <p class="text-xs text-gray-500">在线阅读化学刊物</p>
        </div>
      </div>
    </div>

    <!-- 平台公告 -->
    <div class="plain-card mb-6">
      <h2 class="text-lg font-semibold mb-3">平台公告</h2>
      <?php if(empty($noticeList)): ?>
        <p class="text-gray-500">暂无公告</p>
      <?php else: foreach($noticeList as $n): ?>
        <div class="mb-3 flex gap-3">
          <span class="text-[#0d9488]">▸</span>
          <div>
            <p><?=nl2br(htmlspecialchars($n['content']))?></p>
            <p class="text-xs text-gray-500 mt-1">发布时间：<?=htmlspecialchars($n['create_time'])?></p>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- 燕石博物志 -->
    <section id="magazine" class="mb-6">
      <h2 class="text-2xl font-bold mb-4">燕石博物志｜社团化学刊物</h2>
      <div class="plain-card mb-4">
        <p class="text-gray-500">内部化学竞赛专题刊物，PDF格式在线翻阅</p>
      </div>
      <div class="grid md:grid-cols-4 gap-4">
        <div class="plain-card">
          <div class="h-28 bg-gray-100 rounded flex items-center justify-center mb-3">
            <i class="fa fa-file-pdf-o text-3xl text-red-500"></i>
          </div>
          <h3 class="font-medium text-sm mb-1">燕石博物志 第一刊</h3>
          <p class="text-xs text-gray-500 mb-3">竞赛知识点合集</p>
          <a href="pdf/vol1.pdf" target="_blank" class="btn btn-primary w-full text-xs inline-block text-center">在线阅读</a>
        </div>
      </div>
    </section>

    <!-- 周常小测 -->
    <section id="weekly">
      <h2 class="text-2xl font-bold mb-4">周常小测 在线训练</h2>
      <div class="plain-card mb-4">
        <p class="text-gray-500">在线完成题目作答，提交后等待教师批改查看分数与评语</p>
      </div>
      <?php if(empty($weekList)): ?>
        <div class="plain-card"><p class="text-gray-500">暂无已发布的周常试卷</p></div>
      <?php else: ?>
        <div class="grid md:grid-cols-2 gap-4">
          <?php foreach($weekList as $w): ?>
            <div class="plain-card">
              <h3 class="font-medium mb-2"><?=htmlspecialchars($w['title'])?></h3>
              <p class="text-xs text-gray-500 mb-4">限时<?=(int)$w['time_limit']?>分钟 | 满分<?=(int)$w['full_score']?></p>
              <button class="btn btn-primary w-full" onclick="openModal('quiz')">开始作答</button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </div>
</main>

<!-- 页脚 -->
<footer class="border-t border-[#d1d5db] bg-white mt-8">
  <div class="container mx-auto px-4 py-6 text-center text-gray-500 text-sm">
    LunaticChO © 2026 化学竞赛学习平台
  </div>
</footer>

<!-- 登录/注册/作答弹窗 -->
<div id="modal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
  <div class="bg-white rounded-lg w-full max-w-sm p-6">
    <div id="modal-login">
      <h3 class="text-lg font-semibold mb-4">账号登录</h3>
      <form action="auth.php" method="post">
        <label class="block text-sm text-gray-600 mb-1">用户名</label>
        <input type="text" name="username" required class="w-full border border-gray-300 rounded px-3 py-2 mb-3">
        <label class="block text-sm text-gray-600 mb-1">密码</label>
        <input type="password" name="password" required class="w-full border border-gray-300 rounded px-3 py-2 mb-4">
        <button name="login" type="submit" class="btn btn-primary w-full mb-2">登录</button>
      </form>
      <p class="text-center text-sm text-gray-500">没有账号？<a href="#" class="text-[#0d9488]" onclick="openModal('register');return false;">去注册</a></p>
    </div>
    <div id="modal-register" class="hidden">
      <h3 class="text-lg font-semibold mb-4">账号注册</h3>
      <form action="auth.php" method="post">
        <label class="block text-sm text-gray-600 mb-1">用户名</label>
        <input type="text" name="username" required class="w-full border border-gray-300 rounded px-3 py-2 mb-3">
        <label class="block text-sm text-gray-600 mb-1">密码</label>
        <input type="password" name="password" required class="w-full border border-gray-300 rounded px-3 py-2 mb-3">
        <label class="block text-sm text-gray-600 mb-1">确认密码</label>
        <input type="password" name="password2" required class="w-full border border-gray-300 rounded px-3 py-2 mb-4">
        <button name="register" type="submit" class="btn btn-primary w-full mb-2">注册账号</button>
      </form>
      <p class="text-center text-sm text-gray-500">已有账号？<a href="#" class="text-[#0d9488]" onclick="openModal('login');return false;">去登录</a></p>
    </div>
    <div id="modal-quiz" class="hidden">
      <h3 class="text-lg font-semibold mb-4">试题内容：</h3>
      <form action="submit.php" method="post">
        <textarea name="stu_answer" class="w-full border border-gray-300 rounded px-3 py-2 mb-3" rows="6" placeholder="你的作答内容" required></textarea>
        <button type="submit" class="btn btn-primary w-full">提交作答</button>
      </form>
    </div>
    <button class="block ml-auto text-gray-400 hover:text-gray-600 mt-2" onclick="closeModal()">
      <i class="fa fa-times"></i>
    </button>
  </div>
</div>

<script>
  function toggleMobileMenu(){
    document.getElementById('mobileMenu').classList.toggle('hidden');
  }
  function openModal(type){
    document.getElementById('modal').classList.remove('hidden');
    ['login','register','quiz'].forEach(t => {
      document.getElementById('modal-' + t).classList.toggle('hidden', t !== type);
    });
  }
  function closeModal(){
    document.getElementById('modal').classList.add('hidden');
  }
  document.getElementById('modal').addEventListener('click', function(e){
    if(e.target === this) closeModal();
  });
</script>
</body>
</html>
