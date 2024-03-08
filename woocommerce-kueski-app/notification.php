<?php 

define('WP_USE_THEMES', false);
require('../../../wp-blog-header.php');
$order = wc_get_order($_GET['order_id']);
$order->update_status('cancelled', "Orden cancelada por el usuario");
$order->save();
$callback_url = site_url( "/carrito/?cancel_order=true&order={$_GET['key']}&order_id={$_GET['order_id']}", 'https' );
header("Location: {$callback_url}");
exit;
