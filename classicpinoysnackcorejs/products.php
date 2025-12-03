<?php
header('Content-Type: application/json');
$productsFile = __DIR__ . '/products.json';
if (!file_exists($productsFile)) {
  $seed = [
    [ 'name' => 'Chickadees', 'price' => 20, 'image' => 'https://smallgirlbigappetite.wordpress.com/wp-content/uploads/2011/07/junk-food-sept.jpg' ],
    [ 'name' => 'Pompoms', 'price' => 15, 'image' => 'https://tindahannimangpilousa.com/cdn/shop/files/IMG_6428.jpg?v=1694470212&width=713' ],
    [ 'name' => 'E-Aji', 'price' => 25, 'image' => 'https://img.21food.com/20110609/product/1306916289848.jpg' ]
  ];
  file_put_contents($productsFile, json_encode($seed, JSON_PRETTY_PRINT));
}
$products = json_decode(file_get_contents($productsFile), true) ?: [];
echo json_encode([ 'success'=>true, 'products'=>$products ]);
