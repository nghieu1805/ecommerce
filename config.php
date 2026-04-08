<?php
define ('BASE_URL', 'http://localhost/ecommerce/');
define ('DB_HOST', 'localhost');
define ('DB_USER', 'root');
define ('DB_PASS', '');     
define ('DB_NAME', 'ecommerce');

$dbconnection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$dbconnection) {
    die("Connection failed: " . mysqli_connect_error());
}

/**
 * Lấy sản phẩm mới nhất (New arrivals)
 * @param int $limit
 * @return mysqli_result|false
 */
function get_new_arrivals($limit = 8)
{
    global $dbconnection;

    $limit = max(1, (int) $limit);

    $query = "SELECT p.*, c.category_name,
                     (SELECT filename FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.id ASC LIMIT 1) AS image
              FROM product p
              LEFT JOIN categories c ON p.category_id = c.id
              ORDER BY p.id DESC
              LIMIT $limit";

    return mysqli_query($dbconnection, $query);
}

/**
 * Lấy sản phẩm theo id
 * @param int $id
 * @return array|null
 */
function get_product_by_id($id)
{
    global $dbconnection;

    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }

    $query = "SELECT p.*, c.category_name,
                     (SELECT filename FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.id ASC LIMIT 1) AS image
              FROM product p
              LEFT JOIN categories c ON p.category_id = c.id
              WHERE p.id = $id
              LIMIT 1";

    $result = mysqli_query($dbconnection, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}

/**
 * Lấy danh mục theo id
 * @param int $id
 * @return array|null
 */
function get_category_by_id($id)
{
    global $dbconnection;

    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }

    $query = "SELECT * FROM categories WHERE id = $id LIMIT 1";
    $result = mysqli_query($dbconnection, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}
