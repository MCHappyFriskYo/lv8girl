<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "config.php";

if (!isset($_SESSION['uid']) || $_SESSION['role'] != 1) {
    $_SESSION['msg'] = "仅限教师访问";
    header("Location: index.php");
    exit;
}
$msg = '';

//删除记录
if (isset($_GET['del'])) {
    $delId = intval($_GET['del']);
    $pdo->prepare("DELETE FROM answer_record WHERE id=?")->execute([$delId]);
    header("Location: card_list.php");
    exit;
}

//保存小题得分，自动计算总分
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['arid'])) {
    $arid = intval($_POST['arid']);
    $pid = intval($_POST['paper_id']);
    $comment = trim($_POST['comment']);
    $scoreArr = [];
    $total = 0;

    $paperInfo = $pdo->prepare("SELECT question_nos FROM paper WHERE id=?");
    $paperInfo->execute([$pid]);
    $pdata = $paperInfo->fetch();
    $nosArr = empty($pdata['question_nos']) ? [] : explode(',', $pdata['question_nos']);

    foreach ($nosArr as $no) {
        $no = trim($no);
        if($no === '') continue;
        $s = isset($_POST['q_'.$no]) ? intval($_POST['q_'.$no]) : 0;
        $scoreArr[$no] = $s;
        $total += $s;
    }

    $jsonDetail = json_encode($scoreArr, JSON_UNESCAPED_UNICODE);
    $up = $pdo->prepare("UPDATE answer_record SET score_detail=?,score=?,comment=? WHERE id=?");
    $up->execute([$jsonDetail, $total, $comment, $arid]);
    $msg = "批改完成，总分：".$total." 分";
}

$pid = isset($_GET['pid']) ? intval($_GET['pid']) : 0;
$showRank = isset($_GET['rank']) ? intval($_GET['rank']) : 0;

$examList = $pdo->query("SELECT id,title FROM paper WHERE paper_type=1 AND is_publish=1 ORDER BY create_time DESC")->fetchAll();

//排行榜数据
$rankList = [];
if($showRank > 0){
    $rankSql = "
        SELECT u.username,ar.score,ar.submit_time
        FROM answer_record ar
        LEFT JOIN cho_user u ON ar.uid=u.id
        WHERE ar.paper_id=? AND ar.score IS NOT NULL
        ORDER BY ar.score DESC, ar.submit_time ASC
    ";
    $rankStmt = $pdo->prepare($rankSql);
    $rankStmt->execute([$showRank]);
    $rankList = $rankStmt->fetchAll();
}

//答题卡批改列表
$where = "p.paper_type=1";
$params = [];
if ($pid > 0) {
    $where .= " AND ar.paper_id=?";
    $params[] = $pid;
}
$sql = "
SELECT ar.*,u.username,p.title,p.question_nos
FROM answer_record ar
LEFT JOIN cho_user u ON ar.uid=u.id
LEFT JOIN paper p ON ar.paper_id=p.id
WHERE {$where} ORDER BY ar.submit_time DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>答题卡批改+成绩排行</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
<style>
.box{background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px;margin-bottom:16px;}
.btn{padding:7px 12px;border-radius:5px;font-size:13px;border:none;cursor:pointer;text-decoration:none;}
.btn-green{background:#0d9488;color:#fff;}
.btn-blue{background:#0ea5e9;color:#fff;}
.btn-gray{background:#eee;color:#333;}
.btn-red{background:#ef4444;color:#fff;}
.item-wait{background:#fffbeb;border:1px solid #fed7aa;border-radius:8px;padding:16px;margin:12px 0;}
.item-done{background:#f0fdfa;border:1px solid #bbf7d0;border-radius:8px;padding:16px;margin:12px 0;}
.thumb{width:90px;height:120px;object-fit:cover;border:1px solid #ccc;border-radius:4px;}
.score-input{width:70px;border:1px solid #ccc;padding:4px;text-align:center;border-radius:4px;}
</style>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">联考答题卡批改管理</h1>
        <div class="flex gap-3">
            <a href="admin.php" class="btn btn-gray">返回教师后台</a>
        </div>
    </div>

    <?php if($msg): ?>
    <div class="p-3 bg-green-100 text-green-700 rounded mb-4"><?=htmlspecialchars($msg)?></div>
    <?php endif; ?>

    <div class="box">
        <form method="get" class="flex flex-wrap gap-4 items-center">
            <span>选择试卷：</span>
            <select name="pid" id="pidSelect" class="border rounded p-2">
                <option value="0">全部联考</option>
                <?php foreach($examList as $ex): ?>
                <option value="<?=$ex['id']?>" <?= $pid==$ex['id']?'selected':'' ?>>
                    <?=htmlspecialchars($ex['title'])?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-green">查看答题卡</button>
            <?php if($pid>0): ?>
                <a href="?rank=<?=$pid?>" class="btn btn-blue">查看本次考试排行榜</a>
            <?php endif; ?>
            <a href="card_list.php" class="btn btn-gray">重置</a>
        </form>
    </div>

    <!-- 成绩排行榜区域 -->
    <?php if($showRank>0): ?>
    <div class="box">
        <h2 class="text-xl font-bold mb-4">📊 成绩排行榜（总分降序）</h2>
        <?php if(empty($rankList)): ?>
            <p class="text-gray-500">暂无已批改成绩</p>
        <?php else: ?>
        <table class="w-full border-collapse">
            <thead class="bg-gray-100">
                <tr>
                    <th class="border p-2">排名</th>
                    <th class="border p-2">学生姓名</th>
                    <th class="border p-2">总分</th>
                    <th class="border p-2">提交时间</th>
                </tr>
            </thead>
            <tbody>
                <?php $rank=1; foreach($rankList as $r): ?>
                <tr>
                    <td class="border p-2 text-center"><?=$rank++?></td>
                    <td class="border p-2"><?=htmlspecialchars($r['username'])?></td>
                    <td class="border p-2 text-center font-bold text-green-600"><?=$r['score']?></td>
                    <td class="border p-2 text-sm"><?=$r['submit_time']?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <a href="card_list.php?pid=<?=$showRank?>" class="btn btn-gray mt-4">返回批改页面</a>
    </div>
    <?php endif; ?>

    <?php if(empty($list) && $showRank==0): ?>
    <div class="box text-center py-10 text-gray-500">
        <i class="fa fa-file-image-o text-4xl text-gray-300 mb-3"></i>
        <p>暂无学生答题卡提交记录</p>
    </div>
    <?php else: ?>
        <?php foreach($list as $row): ?>
        <?php
        $isMark = $row['score']!==null;
        $uploadCount = 0;
        for($i=1;$i<=6;$i++){
            $key = "card_img".$i;
            if(!empty($row[$key])) $uploadCount++;
        }
        $scoreData = [];
        if(!empty($row['score_detail'])){
            $scoreData = json_decode($row['score_detail'],true);
        }
        $nosArr = empty($row['question_nos']) ? [] : explode(',', $row['question_nos']);
        ?>
        <div class="<?= $isMark ? 'item-done' : 'item-wait' ?>">
            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-bold text-lg"><?=htmlspecialchars($row['title'])?></p>
                            <p class="text-sm text-gray-600">学生：<?=htmlspecialchars($row['username'])?></p>
                            <p class="text-sm text-gray-600">提交时间：<?=$row['submit_time']?></p>
                            <p class="text-sm font-medium mt-1">已上传：<?=$uploadCount?> / 6 面</p>
                        </div>
                        <a href="?del=<?=$row['id']?>" onclick="return confirm('确定删除？')" class="btn btn-red">删除记录</a>
                    </div>

                    <div class="flex flex-wrap gap-2 mt-4">
                        <?php for($i=1;$i<=6;$i++):
                            $src = $row["card_img".$i];
                        ?>
                            <?php if(!empty($src)): ?>
                                <div class="text-center">
                                    <a href="<?=$src?>" target="_blank">
                                        <img src="<?=$src?>" class="thumb">
                                    </a>
                                    <p class="text-xs mt-1">第<?=$i?>页</p>
                                </div>
                            <?php else: ?>
                                <div class="w-[90px] h-[120px] bg-gray-200 flex items-center justify-center rounded text-xs text-gray-400">无图片</div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>

                <div>
                    <p class="font-medium mb-3">逐题打分（自动合计总分）</p>
                    <form method="post" onsubmit="return calcTotal(this)">
                        <input type="hidden" name="arid" value="<?=$row['id']?>">
                        <input type="hidden" name="paper_id" value="<?=$row['paper_id']?>">
                        <div class="flex flex-wrap gap-2 mb-4" id="scoreBox">
                            <?php foreach($nosArr as $no):
                                $no = trim($no);
                                if($no === '') continue;
                                $val = isset($scoreData[$no]) ? $scoreData[$no] : 0;
                            ?>
                            <div class="flex items-center gap-1">
                                <span>题<?=$no?>：</span>
                                <input class="score-input" type="number" min="0" name="q_<?=$no?>" value="<?=$val?>" oninput="calcTotal(this.form)">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-lg font-bold text-primary mb-3">
                            合计总分：<span id="totalScore"><?=$row['score'] ?? 0 ?></span>
                        </div>
                        <textarea name="comment" rows="2" class="w-full border rounded p-2 mb-3" placeholder="教师评语"><?=htmlspecialchars($row['comment']??'')?></textarea>
                        <button type="submit" class="btn btn-green">保存批改成绩</button>
                    </form>
                    <?php if($isMark): ?>
                        <p class="text-green-600 mt-2">✅ 已批改完毕</p>
                    <?php else: ?>
                        <p class="text-orange-500 mt-2">⏳ 待批改</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
//实时计算总分
function calcTotal(form){
    let total = 0;
    const inputs = form.querySelectorAll('.score-input');
    inputs.forEach(inp=>{
        let num = parseInt(inp.value) || 0;
        total += num;
    });
    document.getElementById('totalScore').innerText = total;
    return true;
}
</script>
</body>
</html>
