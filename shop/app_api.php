<?php
declare(strict_types=1);
ini_set('display_errors', '0');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/shop_promos.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function reply(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function reject(string $message, int $status = 422): never { reply(['error' => $message], $status); }
function query(string $sql, array $args = []): PDOStatement {
    $q = db()->prepare($sql);
    $q->execute($args);
    return $q;
}
function text(array $in, string $key, int $max): string {
    $raw = $in[$key] ?? '';
    $value = is_string($raw) ? trim($raw) : '';
    if ($value === '' || strlen($value) > $max) reject('Check the ' . $key . ' field.');
    return $value;
}
function num(array $in, string $key, int $max = 2147483647): int {
    $raw = $in[$key] ?? null;
    $value = is_scalar($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]) : false;
    if ($value === false) reject('Invalid ' . $key . '.');
    return $value;
}
function limit_request(string $key, int $max): void {
    $bucket = hash('sha256', $key);
    $window = intdiv(time(), 900);
    query('INSERT INTO shop_app_limits (bucket,window_id) VALUES (?,?) ON DUPLICATE KEY UPDATE hits=hits+1', [$bucket,$window]);
    if ((int)query('SELECT hits FROM shop_app_limits WHERE bucket=? AND window_id=?', [$bucket,$window])->fetchColumn() > $max) reject('Too many requests. Try again later.',429);
    if (random_int(1,100) === 1) {
        query('DELETE FROM shop_app_limits WHERE window_id < ?', [$window - 96]);
        query('DELETE FROM shop_app_sessions WHERE expires < NOW() LIMIT 200');
    }
}
function profile(array $u): array { return ['id'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['role']]; }
function shop_asset(string $path): string {
    if ($path === '' || preg_match('#^https://#i', $path)) return $path;
    if (preg_match('#^/[^/]#', $path)) return 'https://almatechconsults.com' . $path;
    return '';
}

try {
    $route = $_GET['r'] ?? 'catalog';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $isRead = in_array($route, ['catalog','orders','threads','messages','couriers'], true);
    if ($method !== ($isRead ? 'GET' : 'POST')) reject('Method not allowed.',405);
    if ($route === 'catalog') {
        $page = isset($_GET['page']) ? num($_GET,'page',10000) : 1;
        $offset = ($page - 1) * 48;
        $scope = " FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status=1 AND c.status=1";
        if (setting('show_out_of_stock','1') !== '1') $scope .= ' AND (p.stock_qty IS NULL OR p.stock_qty>0)';
        $fields = 'SELECT p.id,p.name,p.slug,p.short_description,p.price,p.discount_price,p.stock_qty,p.main_image,c.name AS category';
        $shape = static function(array $p): array {
            $p['image'] = shop_asset(product_image_url($p['main_image']));
            unset($p['main_image']);
            return $p;
        };
        $slides = array_map(static fn($s) => [
            'title'=>(string)($s['title'] ?? 'Shop smarter'), 'text'=>(string)($s['text'] ?? ''),
            'eyebrow'=>(string)($s['eyebrow'] ?? ''), 'image'=>shop_asset((string)shop_hero_cover_url($s['image'] ?? '')),
            'link_label'=>(string)($s['link_label'] ?? ''), 'link'=>shop_asset((string)($s['link_url'] ?? '')),
        ], $page === 1 ? array_slice(shop_promotion_slides(),0,20) : []);
        $products = array_map($shape,query($fields . $scope . " ORDER BY p.created_at DESC,p.id DESC LIMIT 49 OFFSET $offset")->fetchAll());
        $offers = $page === 1 ? array_map($shape,query($fields . $scope . ' AND p.discount_price>0 AND p.discount_price<p.price ORDER BY p.created_at DESC,p.id DESC LIMIT 12')->fetchAll()) : [];
        reply(['slides'=>$slides,'products'=>array_slice($products,0,48),'offers'=>$offers,'has_more'=>count($products)>48,
            'currency'=>currency_label(),'whatsapp'=>preg_replace('/\D/','',whatsapp_number())]);
    }
    $in = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input', false, null, 0, 10001);
        if ($raw === false || strlen($raw)>10000) reject('Request too large.',413);
        $in = json_decode($raw,true);
        if (!is_array($in)) reject('Invalid request.',400);
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (in_array($route,['login','register'],true)) {
        limit_request('auth-ip:' . $ip,30);
        $email = strtolower(text($in,'email',190));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) reject('Enter a valid email.');
        limit_request('auth-email:' . $email,12);
        $pass = $in['password'] ?? null;
        if (!is_string($pass) || strlen($pass)>72 || strlen($pass)<1 || str_contains($pass,"\0")) reject('Invalid password.');
        if ($route === 'register') {
            if (strlen($pass)<12) reject('Use at least 12 characters.');
            try { query('INSERT INTO shop_accounts (name,email,password_hash) VALUES (?,?,?)',[text($in,'name',120),$email,password_hash($pass,PASSWORD_DEFAULT)]); }
            catch (PDOException $e) { if ($e->getCode() === '23000') reject('Unable to register with those details.',409); throw $e; }
        }
        $u = query('SELECT id,name,role,password_hash FROM shop_accounts WHERE email=? AND active=1',[$email])->fetch();
        if (!$u || !password_verify($pass,$u['password_hash'])) reject('Invalid sign-in details.',401);
        $token = bin2hex(random_bytes(32));
        query('INSERT INTO shop_app_sessions (token_hash,account_id,expires) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))',[hash('sha256',$token),$u['id']]);
        reply(['token'=>$token,'user'=>profile($u)]);
    }
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/\ABearer ([a-f0-9]{64})\z/i',$auth,$m)) reject('Sign in first.',401);
    $hash = hash('sha256',$m[1]);
    $u = query('SELECT a.id,a.name,a.role FROM shop_app_sessions s JOIN shop_accounts a ON a.id=s.account_id WHERE s.token_hash=? AND s.expires>NOW() AND a.active=1',[$hash])->fetch();
    if (!$u) reject('Sign in again.',401);
    $uid = (int)$u['id'];
    $role = $u['role'];
    $staff = in_array($role,['admin','seller'],true);
    if ($method === 'POST') limit_request('write:' . $uid,100);
    if ($route === 'logout') { query('DELETE FROM shop_app_sessions WHERE token_hash=?',[$hash]); reply(['ok'=>true]); }
    if ($route === 'couriers' && $staff) reply(['couriers'=>query("SELECT id,name FROM shop_accounts WHERE role='courier' AND active=1 ORDER BY name LIMIT 200")->fetchAll()]);
    if ($route === 'orders') {
        $where = $staff ? '' : ($role === 'courier' ? 'WHERE courier_id=?' : 'WHERE buyer_id=?');
        $orders = query("SELECT id,product_name,quantity,unit_price,currency,address,phone,status,feedback,created_at FROM shop_app_orders $where ORDER BY id DESC LIMIT 100",$staff ? [] : [$uid])->fetchAll();
        foreach ($orders as &$o) $o['tracking'] = query('SELECT status,created_at FROM shop_app_tracking WHERE order_id=? ORDER BY id',[$o['id']])->fetchAll();
        unset($o);
        reply(['orders'=>$orders]);
    }
    if (in_array($route,['place','assign','advance','feedback'],true)) {
        $productId = $route === 'place' ? num($in,'product_id') : 0;
        $id = $route !== 'place' ? num($in,'order_id') : 0;
        if (($route === 'place' || $route === 'feedback') && $role !== 'customer') reject('Unavailable for your role.',403);
        if ($route === 'assign' && !$staff || $route === 'advance' && $role !== 'courier') reject('Unavailable for your role.',403);
        db()->beginTransaction();
        if ($route === 'place') {
            $qty = num($in,'quantity',20);
            $p = query('SELECT p.name,p.price,p.discount_price,p.stock_qty FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.status=1 AND c.status=1',[$productId])->fetch();
            if (!$p || ($p['stock_qty'] !== null && (int)$p['stock_qty']<$qty)) reject('Item unavailable.',409);
            $price = $p['discount_price']>0 && $p['discount_price']<$p['price'] ? $p['discount_price'] : $p['price'];
            query('INSERT INTO shop_app_orders (buyer_id,product_id,product_name,quantity,unit_price,currency,address,phone) VALUES (?,?,?,?,?,?,?,?)',[$uid,$productId,$p['name'],$qty,$price,currency_label(),text($in,'address',500),text($in,'phone',32)]);
            $id = (int)db()->lastInsertId(); $status = 'placed';
        } else {
            $o = query('SELECT buyer_id,courier_id,status FROM shop_app_orders WHERE id=? FOR UPDATE',[$id])->fetch();
            if (!$o || (!$staff && (int)$o[$role === 'courier' ? 'courier_id' : 'buyer_id'] !== $uid)) reject('Order not found.',404);
            if ($route === 'assign') {
                $courier = num($in,'courier_id');
                if ($o['status'] !== 'placed' || !query("SELECT id FROM shop_accounts WHERE id=? AND role='courier' AND active=1",[$courier])->fetch()) reject('Cannot assign this order.',409);
                $status = 'assigned'; query('UPDATE shop_app_orders SET status=?,courier_id=? WHERE id=?',[$status,$courier,$id]);
            } elseif ($route === 'advance') {
                $status = ['assigned'=>'collected','collected'=>'out_for_delivery','out_for_delivery'=>'delivered'][$o['status']] ?? null;
                if (!$status || ($in['status'] ?? null) !== $status) reject('Tracking has changed. Refresh and try again.',409);
                query('UPDATE shop_app_orders SET status=? WHERE id=?',[$status,$id]);
            } else {
                if ($o['status'] !== 'delivered') reject('Feedback is available after delivery.',409);
                query('UPDATE shop_app_orders SET feedback=? WHERE id=?',[text($in,'feedback',1000),$id]);
                $status = null;
            }
        }
        if ($status) query('INSERT INTO shop_app_tracking (order_id,status) VALUES (?,?)',[$id,$status]);
        db()->commit(); reply(['id'=>$id]);
    }
    if ($role === 'courier') reject('Unavailable for your role.',403);
    if ($route === 'threads') {
        $where = $staff ? ($role === 'admin' ? '' : "WHERE kind='product'") : 'WHERE buyer_id=?';
        reply(['threads'=>query("SELECT id,subject,kind FROM shop_app_threads $where ORDER BY id DESC LIMIT 100",$staff?[]:[$uid])->fetchAll()]);
    }
    if ($route === 'thread' && $role === 'customer') {
        $kind = ($in['kind'] ?? '') === 'report' ? 'report' : 'product';
        $body = text($in,'message',2000);
        $subject = text($in,'subject',180);
        db()->beginTransaction();
        query('INSERT INTO shop_app_threads (buyer_id,subject,kind) VALUES (?,?,?)',[$uid,$subject,$kind]);
        $id = (int)db()->lastInsertId();
        query('INSERT INTO shop_app_messages (thread_id,author_id,body) VALUES (?,?,?)',[$id,$uid,$body]);
        db()->commit(); reply(['id'=>$id]);
    }
    if (in_array($route,['messages','message'],true)) {
        $id = num($route === 'messages' ? $_GET : $in,'thread_id');
        $thread = query('SELECT buyer_id,kind FROM shop_app_threads WHERE id=?',[$id])->fetch();
        if (!$thread || (!$staff && (int)$thread['buyer_id'] !== $uid) || ($role === 'seller' && $thread['kind'] !== 'product')) reject('Conversation not found.',404);
        if ($route === 'message') {
            query('INSERT INTO shop_app_messages (thread_id,author_id,body) VALUES (?,?,?)',[$id,$uid,text($in,'message',2000)]); reply(['ok'=>true]);
        }
        reply(['messages'=>array_reverse(query('SELECT m.body,m.created_at,a.name AS author FROM shop_app_messages m JOIN shop_accounts a ON a.id=m.author_id WHERE m.thread_id=? ORDER BY m.id DESC LIMIT 100',[$id])->fetchAll())]);
    }
    reject('Route unavailable.',404);
} catch (Throwable $e) {
    error_log('[shop-app] request failed: ' . get_class($e));
    reject('The shop service is temporarily unavailable.',503);
}
