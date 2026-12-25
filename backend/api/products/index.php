<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/../../config/database.php';

try {

    $query = "SELECT
                products.id,
                products.category_id,
                categories.name AS category_name,
                products.name,
                products.slug,
                products.description,
                products.price,
                products.stock,
                products.image,
                products.status,
                products.low_stock_threshold,
                products.created_at,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = products.id AND r.is_visible = 1) AS rating,
                (SELECT COUNT(*) FROM reviews r WHERE r.product_id = products.id AND r.is_visible = 1) AS review_count
              FROM products
              LEFT JOIN categories
              ON products.category_id = categories.id
              WHERE products.status = 'aktif'
              ORDER BY products.id ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $products = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "message" => "Data produk berhasil diambil",
        "total" => count($products),
        "data" => $products
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {

    error_log('[CHARMY] products: ' . $e->getMessage());
    json_error('Gagal mengambil data produk', 500);
}
