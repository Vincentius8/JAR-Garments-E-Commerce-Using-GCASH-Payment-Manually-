<?php
require_once 'db_connection.php';

// PayMongo webhook signature header
$signatureHeader = $_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? '';

// TODO: Implement signature verification here based on PayMongo docs
// For now, just basic check:
if (!$signatureHeader) {
    http_response_code(400);
    exit('Missing signature');
}

$payload = file_get_contents('php://input');
$data    = json_decode($payload,true)['data'] ?? null;

if (!$data || ($data['attributes']['type'] ?? '') !== 'source.chargeable') {
    http_response_code(202); 
    exit('ignored');
}

$srcId = $data['id'] ?? '';
if (!$srcId) {
    http_response_code(400);
    exit('No source ID');
}

// Prepared statement to update orders
$stmt = mysqli_prepare($conn,
  "UPDATE orders
      SET pay_status='paid', status='paid'
    WHERE source_id=?"
);
mysqli_stmt_bind_param($stmt, 's', $srcId);
mysqli_stmt_execute($stmt);

http_response_code(200);
echo 'OK';
?>
