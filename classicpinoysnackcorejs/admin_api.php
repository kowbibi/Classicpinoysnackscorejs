<?php
require_once __DIR__ . '/auth.php';
require_login();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$usersFile = __DIR__ . '/users.json';
$productsFile = __DIR__ . '/products.json';

function read_json($path){ return file_exists($path) ? (json_decode(file_get_contents($path), true) ?: []) : []; }
function write_json($path,$data){ file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT)); }

switch ($action) {
  case 'list_users':
    require_role('superadmin');
    $users = read_json($usersFile);
    echo json_encode([ 'success'=>true, 'users'=>array_map(function($u){ return ['username'=>$u['username'],'role'=>$u['role'],'active'=>$u['active']??true]; }, $users) ]);
    break;
  case 'create_user':
    require_role('superadmin');
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $username = trim($body['username'] ?? ''); $password = $body['password'] ?? ''; $role = $body['role'] ?? 'admin';
    if ($username === '' || $password === '') { echo json_encode(['success'=>false,'message'=>'Username and password required']); break; }
    $users = read_json($usersFile);
    foreach ($users as $u) { if ($u['username'] === $username) { echo json_encode(['success'=>false,'message'=>'User already exists']); return; } }
    $users[] = [ 'username'=>$username, 'password'=>password_hash($password, PASSWORD_DEFAULT), 'role'=>$role, 'active'=>true ];
    write_json($usersFile,$users);
    echo json_encode(['success'=>true,'message'=>'User created']);
    break;
  case 'toggle_user':
    require_role('superadmin');
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $username = $body['username'] ?? '';
    $users = read_json($usersFile);
    foreach ($users as &$u) {
      if ($u['username'] === $username && $u['role'] !== 'superadmin') { $u['active'] = !($u['active'] ?? true); }
    }
    write_json($usersFile,$users);
    echo json_encode(['success'=>true,'message'=>'User status updated']);
    break;
  case 'add_product':
    // both admin and superadmin can add
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = trim($body['name'] ?? ''); $price = floatval($body['price'] ?? 0); $image = trim($body['image'] ?? '');
    if ($name === '' || $price <= 0) { echo json_encode(['success'=>false,'message'=>'Valid name and price required']); break; }
    $products = read_json($productsFile);
    foreach ($products as $p) { if (strcasecmp($p['name'],$name)===0) { echo json_encode(['success'=>false,'message'=>'Product already exists']); return; } }
    $products[] = [ 'name'=>$name, 'price'=>$price, 'image'=>$image ];
    write_json($productsFile,$products);
    echo json_encode(['success'=>true,'message'=>'Product added']);
    break;
  case 'remove_product':
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = $body['name'] ?? '';
    $products = read_json($productsFile);
    $products = array_values(array_filter($products, function($p) use ($name){ return strcasecmp($p['name'],$name)!==0; }));
    write_json($productsFile,$products);
    echo json_encode(['success'=>true,'message'=>'Product removed']);
    break;
  default:
    echo json_encode(['success'=>false,'message'=>'Unknown action']);
}
