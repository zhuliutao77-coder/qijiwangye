<?php
// 增加POST请求的最大数据量
ini_set('post_max_size', '50M');
ini_set('upload_max_filesize', '50M');
ini_set('max_input_time', '300');
ini_set('max_execution_time', '300');

// 设置上传目录
$uploadDir = dirname(__FILE__) . '/uploads/';

// 确保上传目录存在且可写
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(array(
            'code' => 1,
            'msg' => '创建上传目录失败，请检查权限',
            'data' => array()
        ));
        exit;
    }
}

// 检查目录是否可写
if (!is_writable($uploadDir)) {
    echo json_encode(array(
        'code' => 1,
        'msg' => '上传目录不可写，请检查权限',
        'data' => array()
    ));
    exit;
}

// 跨域处理
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// 添加详细日志记录
$logFile = dirname(__FILE__) . '/upload_log.txt';
$logData = date('Y-m-d H:i:s') . "\n";
$logData .= 'Request Method: ' . $_SERVER['REQUEST_METHOD'] . "\n";
$logData .= 'Content-Type: ' . (isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : 'not set') . "\n";
$logData .= 'Files: ' . print_r($_FILES, true) . "\n";
$logData .= 'Post: ' . print_r($_POST, true) . "\n";
$logData .= 'Headers: ' . print_r(getallheaders(), true) . "\n";
$logData .= '---\n';
file_put_contents($logFile, $logData, FILE_APPEND);

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array(
        'code' => 1,
        'msg' => '仅允许POST请求',
        'data' => array(
            'request_method' => $_SERVER['REQUEST_METHOD'],
            'expected' => 'POST'
        )
    ));
    exit;
}

// 检查是否有文件上传
if (!isset($_FILES['image'])) {
    echo json_encode(array(
        'code' => 1,
        'msg' => '没有文件上传',
        'data' => array(
            'files' => $_FILES,
            'post' => $_POST,
            'server' => array(
                'request_method' => $_SERVER['REQUEST_METHOD'],
                'content_type' => $_SERVER['CONTENT_TYPE']
            )
        )
    ));
    exit;
}

$file = $_FILES['image'];

// 检查上传错误
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = '文件上传失败: ';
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
    echo json_encode(array(
        'code' => 1,
        'msg' => $errorMsg,
        'data' => array()
    ));
    exit;
}

// 检查文件类型
$allowedTypes = array(
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/jpg'
);

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(array(
        'code' => 1,
        'msg' => '不允许的文件类型，仅支持JPG、PNG、GIF格式',
        'data' => array()
    ));
    exit;
}

// 检查文件大小（限制为5MB）
$maxSize = 5 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    echo json_encode(array(
        'code' => 1,
        'msg' => '文件大小超过5MB限制',
        'data' => array()
    ));
    exit;
}

// 生成唯一文件名
$fileName = uniqid() . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
$filePath = $uploadDir . $fileName;

// 移动上传文件
if (move_uploaded_file($file['tmp_name'], $filePath)) {
    // 生成访问URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $domain = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    $imgUrl = $protocol . '://' . $domain . $scriptDir . '/uploads/' . $fileName;
    
    echo json_encode(array(
        'code' => 0,
        'msg' => '文件上传成功',
        'data' => array(
            'name' => $fileName,
            'url' => $imgUrl,
            'size' => $file['size'],
            'type' => $file['type']
        )
    ));
} else {
    echo json_encode(array(
        'code' => 1,
        'msg' => '文件保存失败，请检查目录权限',
        'data' => array()
    ));
}
?>