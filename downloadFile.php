<?php
// 网站根目录下的buding文件夹
$fileDir = $_SERVER['DOCUMENT_ROOT'] . '/buding/';

// 获取要下载的文件名
$fileName = isset($_GET['file']) ? urldecode($_GET['file']) : '';
if (empty($fileName)) {
    die('参数错误：文件名称为空');
}

// 安全校验：防止目录遍历攻击
$fileName = basename($fileName);
$filePath = $fileDir . $fileName;

// 检查文件是否存在且是正常文件
if (!file_exists($filePath) || !is_file($filePath)) {
    die('文件不存在');
}

// 设置响应头，触发下载
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache');

// 输出文件内容
readfile($filePath);
exit;
?>