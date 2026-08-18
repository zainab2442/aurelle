<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

$slug = $_GET['slug'] ?? null;

// ---- Single product detail ----
if ($slug) {
    $stmt = $db->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.status = "active" LIMIT 1'
    );
    $stmt->execute([$slug]);
    $product = $stmt->fetch();

    if (!$product) {
        json_response(['success' => false, 'message' => 'Product not found.'], 404);
    }

    $images = $db->prepare('SELECT image_path, media_type FROM product_images WHERE product_id = ? ORDER BY sort_order');
    $images->execute([$product['id']]);
    $product['media'] = $images->fetchAll();
    // Kept for any older frontend code that expects a flat list of image paths.
    $product['images'] = array_column(array_filter($product['media'], fn($m) => $m['media_type'] === 'image'), 'image_path');

    $reviews = $db->prepare(
        'SELECT reviewer_name, rating, comment, created_at FROM reviews
         WHERE product_id = ? AND status = "approved" ORDER BY created_at DESC LIMIT 20'
    );
    $reviews->execute([$product['id']]);
    $product['reviews'] = $reviews->fetchAll();

    $ratingRow = $db->prepare('SELECT AVG(rating) avg_rating, COUNT(*) total FROM reviews WHERE product_id = ? AND status = "approved"');
    $ratingRow->execute([$product['id']]);
    $ratingData = $ratingRow->fetch();
    $product['average_rating'] = $ratingData['total'] > 0 ? round((float)$ratingData['avg_rating'], 1) : null;
    $product['review_count'] = (int)$ratingData['total'];

    $related = $db->prepare(
        'SELECT id, name, slug, price, model_type,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = products.id AND pi.media_type = "image" ORDER BY pi.sort_order LIMIT 1) AS thumbnail
         FROM products
         WHERE category_id = ? AND id != ? AND status = "active" LIMIT 4'
    );
    $related->execute([$product['category_id'], $product['id']]);
    $product['related'] = $related->fetchAll();

    json_response(['success' => true, 'product' => $product]);
}

// ---- Product listing with filters ----
$category = $_GET['category'] ?? null;
$search = trim((string)($_GET['q'] ?? ''));
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$where = ['p.status = "active"'];
$params = [];

if ($category) {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.gemstone LIKE ? OR p.metal LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (!empty($_GET['featured'])) $where[] = 'p.is_featured = 1';
if (!empty($_GET['new'])) $where[] = 'p.is_new = 1';
if (!empty($_GET['bestseller'])) $where[] = 'p.is_bestseller = 1';

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
    default      => 'p.created_at DESC',
};

$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$offset = ($page - 1) * $perPage;
$sql = "SELECT p.id, p.name, p.slug, p.price, p.compare_price, p.model_type, p.metal, p.gemstone,
               p.is_new, p.is_bestseller, c.name AS category_name,
               (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.media_type = 'image' ORDER BY pi.sort_order LIMIT 1) AS thumbnail
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

json_response([
    'success' => true,
    'products' => $products,
    'total' => $total,
    'page' => $page,
    'pages' => (int)ceil($total / $perPage),
]);
