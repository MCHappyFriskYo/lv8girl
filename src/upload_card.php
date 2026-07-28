<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

// 未登录拦截
if (!isset($_SESSION['uid'])) {
    $_SESSION['msg'] = "请先登录账号";
    header("Location: index.php");
    exit;
}
$uid = $_SESSION['uid'];
$defaultPaperId = isset($_GET['pid']) ? intval($_GET['pid']) : 0;
$msg = '';

// 编辑作答记录ID
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$editData = null;
if ($editId > 0) {
    $res = $pdo->prepare("SELECT * FROM answer_record WHERE id=? AND uid=?");
    $res->execute([$editId, $uid]);
    $editData = $res->fetch();
}

// 表单提交处理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paperId = intval($_POST['paper_id'] ?? 0);
    if ($paperId <= 0) {
        $msg = "请选择需要提交的试卷";
    } else {
        $saveImages = [];
        // 单张最大10MB
        $maxOneSize = 10 * 1024 * 1024;
        $allowMime = ['image/jpeg', 'image/png'];

        // 循环接收最多6张上传图片
        for ($i = 1; $i <= 6; $i++) {
            $key = "img_" . $i;
            $oldPath = trim($_POST['old_' . $i] ?? '');
            // 没有上传新图片，沿用旧图片
            if (!isset($_FILES[$key]) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) {
                $saveImages[$i] = $oldPath;
                continue;
            }

            $file = $_FILES[$key];
            // 上传出错直接沿用旧图
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $saveImages[$i] = $oldPath;
                continue;
            }
            // 文件大小超限
            if ($file['size'] > $maxOneSize) {
                $msg = "第{$i}张图片不能超过10MB";
                break;
            }
            $tmp = trim($file['tmp_name']);
            // 临时文件不存在 跳过校验
            if ($tmp === '' || !is_file($tmp) || filesize($tmp) <= 0) {
                $saveImages[$i] = $oldPath;
                continue;
            }
            // 校验图片类型
            $mime = mime_content_type($tmp);
            if (!in_array($mime, $allowMime)) {
                $msg = "第{$i}张仅支持JPG、PNG图片格式";
                break;
            }

            // 保存图片目录
            $uploadDir = "upload/card/";
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = md5(time() . $uid . $i . rand(1, 999)) . "." . $ext;
            $fullPath = $uploadDir . $fileName;
            move_uploaded_file($tmp, $fullPath);
            $saveImages[$i] = $fullPath;
        }

        if ($msg === '') {
            $img1 = $saveImages[1];
            $img2 = $saveImages[2];
            $img3 = $saveImages[3];
            $img4 = $saveImages[4];
            $img5 = $saveImages[5];
            $img6 = $saveImages[6];

            if ($editId > 0) {
                // 修改原有提交记录
                $updateSql = "UPDATE answer_record
                SET paper_id=?,card_img1=?,card_img2=?,card_img3=?,card_img4=?,card_img5=?,card_img6=?,update_time=NOW()
                WHERE id=? AND uid=?";
                $stmt = $pdo->prepare($updateSql);
                $stmt->execute([$paperId, $img1, $img2, $img3, $img4, $img5, $img6, $editId, $uid]);
                $msg = "答题卡修改保存成功！等待教师批改";
            } else {
                // 新建提交记录
                $insertSql = "INSERT INTO answer_record
                (uid,paper_id,card_img1,card_img2,card_img3,card_img4,card_img5,card_img6,submit_time)
                VALUES (?,?,?,?,?,?,?,?,NOW())";
                $stmt = $pdo->prepare($insertSql);
                $stmt->execute([$uid, $paperId, $img1, $img2, $img3, $img4, $img5, $img6]);
                $msg = "6面答题卡提交完成，耐心等待老师打分~";
            }
            header("Refresh:1; url=index.php");
            exit;
        }
    }
}

// 获取所有可提交联考试卷
$paperList = $pdo->query("
SELECT id,title,time_limit,full_score FROM paper
WHERE paper_type=1 AND is_publish=1 ORDER BY create_time DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>上传答题卡（共6面）</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
<style>
.loading-mask {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 16px;
}
</style>
</head>
<body class="bg-[#f4f6f8] px-4 py-8">
<div class="max-w-xl mx-auto">
    <a href="index.php" class="text-[#0d9488] mb-4 inline-block"><i class="fa fa-arrow-left"></i> 返回首页</a>
    <h2 class="text-2xl font-bold mb-6 text-center">答题卡拍照上传（6面完整提交）</h2>

    <!-- 提示消息 -->
    <?php if (!empty($msg)): ?>
    <div class="p-4 rounded mb-5 text-center <?=str_contains($msg, '成功') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'?>">
        <?=htmlspecialchars($msg)?>
    </div>
    <?php endif; ?>

    <!-- 提交加载遮罩 -->
    <div class="loading-mask" id="submitLoading">
        <div class="bg-white/20 rounded px-6 py-4">
            <i class="fa fa-spinner fa-spin text-2xl mr-2"></i>
            正在上传图片，请不要退出页面...
        </div>
    </div>

    <div class="bg-white rounded-lg border p-5 shadow-sm">
        <form method="post" enctype="multipart/form-data" id="uploadForm">
            <!-- 选择试卷 -->
            <div class="mb-5">
                <label class="block mb-2 font-medium">选择本次提交的联考试卷</label>
                <select name="paper_id" class="w-full border rounded p-3" required>
                    <option value="">-- 请选择试卷 --</option>
                    <?php foreach ($paperList as $p): ?>
                    <option value="<?=$p['id']?>"
                        <?= (($editData ? $editData['paper_id'] : $defaultPaperId) == $p['id']) ? 'selected' : '' ?>>
                        <?=htmlspecialchars($p['title'])?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 图片上传区域 动态最多6项 -->
            <div class="mb-6">
                <label class="block mb-2 font-medium">上传答题卡照片（总共需要6张正反面）</label>
                <p class="text-xs text-gray-500 mb-3">单张图片≤10MB，仅支持JPG/PNG；可分次选择，最多6张</p>
                <div id="imgWrap" class="space-y-3">
                    <!-- JS自动生成上传框 -->
                </div>
                <button type="button" id="addBtn" class="mt-3 px-4 py-2 border rounded text-sm text-[#0d9488]">
                    <i class="fa fa-plus"></i> 添加上传图片
                </button>
            </div>

            <!-- 隐藏域：存放原有图片地址 -->
            <?php for ($i=1;$i<=6;$i++): ?>
            <input type="hidden" name="old_<?=$i?>" value="<?=htmlspecialchars($editData['card_img'.$i] ?? '')?>">
            <?php endfor; ?>

            <button type="submit" class="w-full bg-[#0d9488] text-white py-3 rounded-lg font-medium">
                确认提交全部答题卡
            </button>
        </form>
    </div>

    <div class="mt-6 text-sm text-gray-500 bg-white p-4 rounded border">
        <p class="font-medium text-gray-700 mb-2">📌 上传小贴士：</p>
        <p>1. 光线充足拍摄，字迹清晰不要歪斜</p>
        <p>2. 无需修改的页面可以不上传，会保留原有照片</p>
        <p>3. 原图过大也可直接上传，最大支持10MB单张</p>
    </div>
</div>

<script>
const wrap = document.getElementById('imgWrap');
const addBtn = document.getElementById('addBtn');
const maxNum = 6;
let count = 0;
const loading = document.getElementById('submitLoading');
const form = document.getElementById('uploadForm');
// 单张限制10MB
const MAX_SIZE = 10 * 1024 * 1024;

// 初始化原有图片（编辑模式回填预览）
const oldImgs = [];
<?php for($i=1;$i<=6;$i++): ?>
oldImgs.push("<?= $editData['card_img'.$i] ?? '' ?>");
<?php endfor; ?>

// 渲染上传项
function createItem(index, previewSrc = '') {
    const div = document.createElement('div');
    div.className = 'border rounded p-3';
    div.innerHTML = `
        <div class="flex justify-between items-center mb-2">
            <span class="text-sm font-medium">第${index}面答题卡</span>
            <button type="button" class="del-btn text-red-500 text-sm">删除</button>
        </div>
        <input type="file" name="img_${index}" accept="image/jpeg,image/png" class="file-input w-full text-sm">
        <div class="preview mt-2"></div>
    `;
    // 删除按钮
    div.querySelector('.del-btn').onclick = () => {
        wrap.removeChild(div);
        count--;
        addBtn.style.display = count >= maxNum ? 'none' : 'block';
    };
    // 图片预览 + 大小校验
    const fileInput = div.querySelector('.file-input');
    const previewBox = div.querySelector('.preview');
    if (previewSrc) {
        previewBox.innerHTML = `<img src="${previewSrc}" class="max-h-36 rounded border">`;
    }
    fileInput.onchange = (e) => {
        const file = e.target.files[0];
        if (!file) return;
        // 前端大小校验 10MB
        if (file.size > MAX_SIZE) {
            alert('图片不能超过10MB');
            e.target.value = '';
            return;
        }
        // 预览图片
        const reader = new FileReader();
        reader.onload = ev => {
            previewBox.innerHTML = `<img src="${ev.target.result}" class="max-h-36 rounded border">`;
        };
        reader.readAsDataURL(file);
    };
    wrap.appendChild(div);
    count++;
    addBtn.style.display = count >= maxNum ? 'none' : 'block';
}

// 编辑模式回填已有图片
oldImgs.forEach((src, idx) => {
    if (src) createItem(idx+1, src);
});
// 没有图片默认生成1个上传框
if (count === 0) createItem(1);

// 添加更多上传项
addBtn.onclick = () => {
    if (count < maxNum) createItem(count + 1);
};

// 提交加载弹窗
form.onsubmit = () => {
    loading.style.display = 'flex';
    return true;
};
</script>
</body>
</html>
