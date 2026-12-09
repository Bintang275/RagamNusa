<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/config.php";

try {
    $categoryId = $_GET["category_id"] ?? null;
    $search = trim($_GET["search"] ?? "");

    $sql = "
        SELECT
            p.product_id,
            p.owner_id,
            p.category_id,
            p.name,
            p.description,
            p.product_images,
            p.price_per_day,
            p.deposit,
            p.stock,
            p.condition_status,
            p.location,
            p.status,
            p.create_at,
            p.update_at,
            c.category_name AS category_name
        FROM products p
        LEFT JOIN categories c
            ON c.category_id = p.category_id
        WHERE p.status = 'active'
          AND p.stock > 0
    ";

    $params = [];

    if ($categoryId !== null && $categoryId !== "") {
        if (
            filter_var($categoryId, FILTER_VALIDATE_INT) === false
            || (int) $categoryId <= 0
        ) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Kategori tidak valid."
            ]);
            exit;
        }

        $sql .= " AND p.category_id = :category_id";
        $params["category_id"] = (int) $categoryId;
    }

    if ($search !== "") {
        $sql .= " AND (
            p.name LIKE :search_name
            OR p.description LIKE :search_description
            OR p.location LIKE :search_location
        )";

        $keyword = "%" . $search . "%";

        $params["search_name"] = $keyword;
        $params["search_description"] = $keyword;
        $params["search_location"] = $keyword;
    }

    $sql .= " ORDER BY p.create_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$p) {
        $decoded = null;

        if (!empty($p["product_images"])) {
            $decoded = json_decode($p["product_images"], true);

            if (!is_array($decoded)) {
                $decoded = [$p["product_images"]];
            }
        }

        $p["photos"] = $decoded ?? [];
    }

    unset($p);

    echo json_encode([
        "success" => true,
        "data" => $products
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil data produk."
    ]);
}