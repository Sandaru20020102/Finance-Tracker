<?php
require 'db_connect.php';
session_start();
if (!isset($_SESSION['email'])) return;
$email = $_SESSION['email'];
$today = new DateTime(); $today->setTime(0,0);

foreach ($db->recurring_transactions->find(['email'=>$email,'active'=>true]) as $p) {
  $last = $p['last_generated']->toDateTime();
  $interval = ($p['repeat']==='monthly'? 'P1M':($p['repeat']==='weekly'?'P7D':'P30D'));
  $next = (clone $last)->add(new DateInterval($interval));
  while ($next <= $today) {
    $insert = [
      'email'=>$email,
      'amount'=>$p['amount'],
      'date'=>new MongoDB\BSON\UTCDateTime($next->getTimestamp()*1000),
      'category'=>$p['category']
    ];
    if ($p['type']==='salary') $db->salaries->insertOne($insert);
    else $db->additional_expenses->insertOne($insert);

    $db->recurring_transactions->updateOne(
      ['_id'=>$p['_id']],
      ['$set'=>['last_generated'=>new MongoDB\BSON\UTCDateTime($next->getTimestamp()*1000)]]
    );
    $last = $next;
    $next = (clone $last)->add(new DateInterval($interval));
  }
}
