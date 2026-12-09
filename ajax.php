<?php
/**
 * ws-i-like AJAX handler
 * 接收 POST 请求，递增指定文章的点赞数
 */

// 只接受 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 读取请求体
$input = json_decode(file_get_contents('php://input'), true);
$pageKey = isset($input['page_key']) ? trim($input['page_key']) : '';

if (empty($pageKey)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing page_key'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 安全检查：page_key 不能为空，不能包含路径遍历字符
if (empty($pageKey) || strpos($pageKey, '..') !== false || strpos($pageKey, '/') !== false || strpos($pageKey, '\\') !== false) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid page_key'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 数据文件路径（Bludit 标准：workspace 目录）
$dataFile = dirname(__DIR__, 2) . '/bl-content/workspaces/ws-i-like/likes.json';

// 读取现有数据
$likes = [];
if (file_exists($dataFile)) {
    $content = file_get_contents($dataFile);
    $likes = json_decode($content, true);
    if (!is_array($likes)) {
        $likes = [];
    }
}

// 递增点赞数
if (isset($likes[$pageKey])) {
    $likes[$pageKey] = (int)$likes[$pageKey] + 1;
} else {
    $likes[$pageKey] = 1;
}

// 写入文件
$result = file_put_contents(
    $dataFile,
    json_encode($likes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    LOCK_EX
);

if ($result === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 返回成功
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'likes' => $likes[$pageKey],
], JSON_UNESCAPED_UNICODE);
