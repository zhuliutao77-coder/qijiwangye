<?php
// 增加POST请求的最大数据量
ini_set('post_max_size', '50M');
ini_set('upload_max_filesize', '50M');
ini_set('max_input_time', '300');
ini_set('max_execution_time', '300');

// 数据存储目录
$dataDir = dirname(__FILE__) . '/data/';

// 确保数据目录存在
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// 跨域处理
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// API响应函数
function response($code, $msg, $data = array()) {
    echo json_encode(array(
        'code' => $code,
        'msg' => $msg,
        'data' => $data
    ));
    exit;
}

// 获取请求类型
$action = isset($_GET['action']) ? $_GET['action'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';

// 获取数据文件路径
function getDataFilePath($type) {
    global $dataDir;
    return $dataDir . $type . '.json';
}

// 读取数据
function readData($type) {
    $filePath = getDataFilePath($type);
    if (file_exists($filePath)) {
        $content = file_get_contents($filePath);
        return json_decode($content, true);
    }
    return null;
}

// 写入数据
function writeData($type, $data) {
    $filePath = getDataFilePath($type);
    $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return file_put_contents($filePath, $content);
}

// 处理获取数据请求
if ($action === 'getData' && $type) {
    try {
        $data = readData($type);
        if ($data !== null) {
            response(0, '获取成功', $data);
        } else {
            response(0, '获取成功', array());
        }
    } catch (Exception $e) {
        response(1, '获取失败: ' . $e->getMessage());
    }
}

// 处理保存数据请求
if ($action === 'saveData' && $type && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input === null) {
            response(1, '无效的请求数据');
        }
        
        if (writeData($type, $input) !== false) {
            response(0, '保存成功');
        } else {
            response(1, '保存失败');
        }
    } catch (Exception $e) {
        response(1, '保存失败: ' . $e->getMessage());
    }
}

// 处理更新数据请求（合并现有数据）
if ($action === 'updateData' && $type && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input === null) {
            response(1, '无效的请求数据');
        }
        
        // 读取现有数据
        $existingData = readData($type) || array();
        
        // 合并数据
        $mergedData = array_merge($existingData, $input);
        
        if (writeData($type, $mergedData) !== false) {
            response(0, '更新成功');
        } else {
            response(1, '更新失败');
        }
    } catch (Exception $e) {
        response(1, '更新失败: ' . $e->getMessage());
    }
}

// 处理添加数据请求（用于数组类型数据）
if ($action === 'addData' && $type && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input === null) {
            response(1, '无效的请求数据');
        }
        
        // 读取现有数据
        $existingData = readData($type) || array();
        
        // 确保现有数据是数组
        if (!is_array($existingData)) {
            $existingData = array();
        }
        
        // 添加新数据
        $existingData[] = $input;
        
        if (writeData($type, $existingData) !== false) {
            response(0, '添加成功');
        } else {
            response(1, '添加失败');
        }
    } catch (Exception $e) {
        response(1, '添加失败: ' . $e->getMessage());
    }
}

// 处理删除数据请求
if ($action === 'deleteData' && $type && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $index = isset($input['index']) ? $input['index'] : -1;
        
        if ($index < 0) {
            response(1, '无效的索引');
        }
        
        // 读取现有数据
        $existingData = readData($type) || array();
        
        // 确保现有数据是数组
        if (!is_array($existingData)) {
            response(1, '数据类型错误');
        }
        
        // 删除指定索引的数据
        if (isset($existingData[$index])) {
            array_splice($existingData, $index, 1);
            if (writeData($type, $existingData) !== false) {
                response(0, '删除成功');
            } else {
                response(1, '删除失败');
            }
        } else {
            response(1, '索引不存在');
        }
    } catch (Exception $e) {
        response(1, '删除失败: ' . $e->getMessage());
    }
}

// 默认响应
response(1, '无效的请求');
?>