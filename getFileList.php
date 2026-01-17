<?php
// 服务器文件存储目录（网站根目录下的buding文件夹）
$fileDir = $_SERVER['DOCUMENT_ROOT'] . '/buding/';
// 允许的文件后缀（按需扩展）
$allowExts = ['zip', 'rar', 'exe', 'apk', 'txt', 'patch'];

// 跨域处理（如果前端和后端域名不同）
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

// 检查目录是否存在
if (!is_dir($fileDir)) {
    echo json_encode(['code' => 1, 'msg' => '文件目录不存在', 'data' => []]);
    exit;
}

$fileList = [];
$dir = opendir($fileDir);
while ($file = readdir($dir)) {
    // 排除.和..，以及非允许后缀的文件
    if ($file != '.' && $file != '..') {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $allowExts)) {
            // 文件名称 + 下载链接（指向downloadFile.php）
            $fileList[] = [
                'name' => $file,
                'url' => 'http://qiji.91kxyx.cn:81/downloadFile.php?file=' . urlencode($file)
            ];
        }
    }
}
closedir($dir);

// 按修改时间倒序排序（最新文件在前）
usort($fileList, function($a, $b) use ($fileDir) {
    $timeA = filemtime($fileDir . $a['name']);
    $timeB = filemtime($fileDir . $b['name']);
    return $timeB - $timeA;
});

echo json_encode(['code' => 0, 'msg' => 'success', 'data' => $fileList]);
?>