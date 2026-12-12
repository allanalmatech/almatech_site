<?php
declare(strict_types=1);

/** Business Manager catalogue sync. Website marketing fields are deliberately not changed. */

function bm_sync_ensure_columns(): void
{
    $pdo = db();
    $columns = [];
    foreach ($pdo->query("SHOW COLUMNS FROM products")->fetchAll() as $column) {
        $columns[(string)$column['Field']] = true;
    }

    if (!isset($columns['business_manager_id'])) {
        $pdo->exec('ALTER TABLE products ADD COLUMN business_manager_id INT UNSIGNED NULL AFTER id');
    }
    if (!isset($columns['business_manager_sku'])) {
        $pdo->exec('ALTER TABLE products ADD COLUMN business_manager_sku VARCHAR(64) NULL AFTER business_manager_id');
    }
    if (!isset($columns['business_manager_updated_at'])) {
        $pdo->exec('ALTER TABLE products ADD COLUMN business_manager_updated_at DATETIME NULL AFTER business_manager_sku');
    }

    $indexes = $pdo->query("SHOW INDEX FROM products")->fetchAll();
    $hasBmIdIndex = false;
    foreach ($indexes as $index) {
        if ((string)$index['Key_name'] === 'idx_products_business_manager_id') {
            $hasBmIdIndex = true;
            break;
        }
    }
    if (!$hasBmIdIndex) {
        $pdo->exec('ALTER TABLE products ADD INDEX idx_products_business_manager_id (business_manager_id)');
    }
}

function bm_sync_config(): array
{
    $url = trim((string)env_value('BM_CATALOG_API_URL', ''));
    $key = trim((string)env_value('BM_CATALOG_API_KEY', ''));
    if ($url === '' || $key === '') {
        throw new RuntimeException('Business Manager catalogue API is not configured. Set BM_CATALOG_API_URL and BM_CATALOG_API_KEY.');
    }
    return [$url, $key, max(5, (int)env_value('BM_CATALOG_TIMEOUT', '30'))];
}

function bm_sync_request(int $page, int $limit): array
{
    [$baseUrl, $key, $timeout] = bm_sync_config();
    $separator = strpos($baseUrl, '?') === false ? '?' : '&';
    $url = $baseUrl . $separator . http_build_query(['page' => $page, 'limit' => $limit]);
    $body = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $key],
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException('Business Manager request failed: ' . ($error ?: 'connection error'));
        }
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'header' => "Accept: application/json\r\nAuthorization: Bearer {$key}\r\n",
            'timeout' => $timeout,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) {
                $status = (int)$match[1];
                break;
            }
        }
        if ($body === false) throw new RuntimeException('Business Manager request failed.');
    }

    $decoded = json_decode((string)$body, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
        $message = is_array($decoded) ? (string)($decoded['error'] ?? 'Invalid API response.') : 'Invalid API response.';
        throw new RuntimeException('Business Manager API error (' . $status . '): ' . $message);
    }
    return $decoded;
}

function bm_sync_category_id(string $name): int
{
    $name = trim($name);
    if ($name === '') $name = 'Uncategorized';
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(:name) LIMIT 1');
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();
    if ($id !== false) return (int)$id;

    $slug = make_unique_slug('categories', slugify($name));
    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, status, created_at) VALUES (:name, :slug, 1, NOW())');
    $stmt->execute([':name' => $name, ':slug' => $slug]);
    return (int)$pdo->lastInsertId();
}

function bm_sync_datetime(?string $value): ?string
{
    if (!$value) return null;
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
    } catch (Throwable $e) {
        return null;
    }
}

function bm_sync_images(int $productId, array $images): void
{
    $pdo = db();
    $paths = [];
    foreach ($images as $image) {
        $url = trim((string)($image['url'] ?? ''));
        if ($url !== '' && !in_array($url, $paths, true)) $paths[] = $url;
    }
    if (!$paths) return;

    $pdo->prepare('DELETE FROM product_images WHERE product_id = :id')->execute([':id' => $productId]);
    $stmt = $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order, created_at) VALUES (:product_id, :image_path, :sort_order, NOW())');
    foreach (array_slice($paths, 1) as $position => $path) {
        $stmt->execute([':product_id' => $productId, ':image_path' => $path, ':sort_order' => $position]);
    }
}

function bm_sync_run(): array
{
    bm_sync_config();
    bm_sync_ensure_columns();
    $pdo = db();
    $page = 1;
    $limit = 100;
    $stats = ['created' => 0, 'updated' => 0, 'disabled' => 0, 'with_images' => 0, 'pages' => 0];

    do {
        $response = bm_sync_request($page, $limit);
        $items = is_array($response['data'] ?? null) ? $response['data'] : [];
        $stats['pages']++;

        foreach ($items as $item) {
            if (!is_array($item) || (int)($item['id'] ?? 0) <= 0) continue;
            $bmId = (int)$item['id'];
            $sku = trim((string)($item['sku'] ?? ''));
            $name = trim((string)($item['name'] ?? ''));
            if ($name === '') continue;

            $categoryId = bm_sync_category_id((string)($item['category']['name'] ?? ''));
            $stockQty = max(0, (int)floor((float)($item['stock']['qty'] ?? 0)));
            $active = !empty($item['is_active']) ? 1 : 0;
            $images = is_array($item['images'] ?? null) ? $item['images'] : [];
            $mainImage = trim((string)($images[0]['url'] ?? ''));
            $description = trim((string)($item['description'] ?? ''));
            $shortDescription = function_exists('mb_substr') ? mb_substr($description, 0, 255) : substr($description, 0, 255);
            if ($mainImage !== '') {
                $stats['with_images']++;
            }
            $updatedAt = bm_sync_datetime(isset($item['updated_at']) ? (string)$item['updated_at'] : null);

            $stmt = $pdo->prepare('SELECT * FROM products WHERE business_manager_id = :bm_id LIMIT 1');
            $stmt->execute([':bm_id' => $bmId]);
            $product = $stmt->fetch();
            if (!$product && $sku !== '') {
                $stmt = $pdo->prepare('SELECT * FROM products WHERE business_manager_sku = :sku LIMIT 1');
                $stmt->execute([':sku' => $sku]);
                $product = $stmt->fetch();
            }
            if (!$product) {
                $stmt = $pdo->prepare('SELECT * FROM products WHERE business_manager_id IS NULL AND name = :name LIMIT 1');
                $stmt->execute([':name' => $name]);
                $product = $stmt->fetch();
            }

            if ($product) {
                $productId = (int)$product['id'];
                $sql = 'UPDATE products SET category_id = :category_id, name = :name, price = :price, stock_qty = :stock_qty, status = :status, business_manager_id = :bm_id, business_manager_sku = :sku, business_manager_updated_at = :bm_updated';
                $params = [
                    ':category_id' => $categoryId,
                    ':name' => $name,
                    ':price' => (float)($item['price']['retail'] ?? 0),
                    ':stock_qty' => $stockQty,
                    ':status' => $active,
                    ':bm_id' => $bmId,
                    ':sku' => $sku !== '' ? $sku : null,
                    ':bm_updated' => $updatedAt,
                    ':id' => $productId,
                ];
                if ($mainImage !== '') {
                    $sql .= ', main_image = :main_image';
                    $params[':main_image'] = $mainImage;
                }
                // Business Manager supplies a fallback only when the Shop has no copy yet.
                if ($description !== '') {
                    $sql .= ', description = CASE WHEN TRIM(COALESCE(description, \'\')) = \'\' THEN :description ELSE description END';
                    $sql .= ', short_description = CASE WHEN TRIM(COALESCE(short_description, \'\')) = \'\' THEN :short_description ELSE short_description END';
                    $params[':description'] = $description;
                    $params[':short_description'] = $shortDescription;
                }
                $sql .= ', updated_at = NOW() WHERE id = :id';
                $pdo->prepare($sql)->execute($params);
                bm_sync_images($productId, $images);
                $stats['updated']++;
                if ($active === 0) $stats['disabled']++;
                continue;
            }

            $slug = make_unique_slug('products', slugify($name));
            $mainImage = $mainImage !== '' ? $mainImage : 'placeholder.svg';
            $stmt = $pdo->prepare('INSERT INTO products (category_id, business_manager_id, business_manager_sku, business_manager_updated_at, name, slug, short_description, description, price, discount_price, stock_qty, status, featured, main_image, created_at, updated_at) VALUES (:category_id, :bm_id, :sku, :bm_updated, :name, :slug, :short_description, :description, :price, NULL, :stock_qty, :status, 0, :main_image, NOW(), NOW())');
            $stmt->execute([
                ':category_id' => $categoryId,
                ':bm_id' => $bmId,
                ':sku' => $sku !== '' ? $sku : null,
                ':bm_updated' => $updatedAt,
                ':name' => $name,
                ':slug' => $slug,
                ':short_description' => $shortDescription,
                ':description' => $description,
                ':price' => (float)($item['price']['retail'] ?? 0),
                ':stock_qty' => $stockQty,
                ':status' => $active,
                ':main_image' => $mainImage,
            ]);
            bm_sync_images((int)$pdo->lastInsertId(), $images);
            $stats['created']++;
            if ($active === 0) $stats['disabled']++;
        }

        $meta = is_array($response['meta'] ?? null) ? $response['meta'] : [];
        $totalPages = max(1, (int)($meta['total_pages'] ?? 1));
        $page++;
    } while ($page <= $totalPages && $items);

    return $stats;
}
