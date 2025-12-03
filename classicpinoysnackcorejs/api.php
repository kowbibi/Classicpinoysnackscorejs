<?php
header('Content-Type: application/json');

// Read raw JSON body
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
  echo json_encode(["success" => false, "message" => "Invalid request body."]); 
  exit;
}

$snack = isset($input['snack']) ? trim($input['snack']) : '';
$price = isset($input['price']) ? floatval($input['price']) : 0.0;
$cash = isset($input['cash']) ? floatval($input['cash']) : 0.0;
$quantity = isset($input['quantity']) ? intval($input['quantity']) : 0;

if ($snack === '' || $price <= 0 || $quantity <= 0) {
  echo json_encode(["success" => false, "message" => "Please provide valid snack, price, and quantity."]); 
  exit;
}

if ($cash <= 0) {
  echo json_encode(["success" => false, "message" => "Please enter a valid cash amount."]); 
  exit;
}

$total = $price * $quantity;

if ($cash < $total) {
  $needed = number_format($total - $cash, 2);
  echo json_encode(["success" => false, "message" => "Insufficient cash. You need ₱{$needed} more."]); 
  exit;
}

$change = $cash - $total;

// Persist order to a simple JSON file for basic reporting
$order = [
  'snack' => $snack,
  'price' => $price,
  'quantity' => $quantity,
  'total' => $total,
  'cash' => $cash,
  'change' => $change,
  'created_at' => date('c'),
  'added_by' => 'guest'
];

$ordersFile = __DIR__ . DIRECTORY_SEPARATOR . 'orders.json';
if (file_exists($ordersFile)) {
  $existing = json_decode(file_get_contents($ordersFile), true);
  if (!is_array($existing)) { $existing = []; }
} else {
  $existing = [];
}
$existing[] = $order;
file_put_contents($ordersFile, json_encode($existing, JSON_PRETTY_PRINT));

echo json_encode([
  'success' => true,
  'snack' => $snack,
  'total' => number_format($total, 2),
  'change' => number_format($change, 2),
  'message' => 'Transaction successful!'
]);
?>
