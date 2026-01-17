<?php
// 网站根目录下的buding文件夹
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/buding/';
// 允许的文件后缀（按需扩展）
$allowExts = ['zip', 'rar', 'exe', 'apk', 'txt', 'patch'];
// 最大文件大小（单位：MB，这里限制500MB）
$maxSize = 500 * 1024 * 1024;

// 跨域处理
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

// 检查目录是否存在，不存在则创建
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 检查是否有文件上传
if (!isset($_FILES['file'])) {
    echo json_encode(['code' => 1, 'msg' => '请选择要上传的文件']);
    exit;
}

$file = $_FILES['file'];
// 检查上传错误
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = '文件上传失败：';
    switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $errorMsg .= '文件大小超过限制';
            break;
        case UPLOAD_ERR_PARTIAL:
            $errorMsg .= '文件仅部分上传';
            break;
        case UPLOAD_ERR_NO_FILE:
            $errorMsg .= '未选择文件';
            break;
        default:
            $errorMsg .= '未知错误（错误码：' . $file['error'] . '）';
    }
    echo json_encode(['code' => 1, 'msg' => $errorMsg]);
    exit;
}

// 检查文件大小
if ($file['size'] > $maxSize) {
    echo json_encode(['code' => 1, 'msg' => '文件大小超过500MB限制']);
    exit;
}

// 获取文件后缀并校验
$fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($fileExt, $allowExts)) {
    echo json_encode(['code' => 1, 'msg' => '不允许的文件类型，仅支持：' . implode(',', $allowExts)]);
    exit;
}

// 生成唯一文件名（避免覆盖）：原文件名_时间戳.后缀
$fileName = pathinfo($file['name'], PATHINFO_FILENAME) . '_' . time() . '.' . $fileExt;
$filePath = $uploadDir . $fileName;

// 移动上传文件到目标目录
if (move_uploaded_file($file['tmp_name'], $filePath)) {
    echo json_encode([
        'code' => 0,
        'msg' => '文件上传成功',
        'data' => [
            'name' => $fileName,
            'url' => 'http://qiji.91kxyx.cn:81/downloadFile.php?file=' . urlencode($fileName)
        ]
    ]);
} else {
    echo json_encode(['code' => 1, 'msg' => '文件保存失败，请检查目录权限']);
    exit;
}
?>