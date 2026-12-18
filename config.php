<?php
$pdo=new PDO('mysql:host=localhost;dbname=travelmate_guides;charset=utf8mb4','root','',[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
 PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES=>false
]);
if(session_status()===PHP_SESSION_NONE) session_start();
/* DEMO ONLY: replace with Member 1's real login session during integration. */
if(!isset($_SESSION['user_id'])){$_SESSION['user_id']=1;$_SESSION['role']='traveller';$_SESSION['name']='Demo Traveller';}
function flash($m){$_SESSION['flash']=$m;}
function go($p='guide_search.php'){header("Location: $p");exit;}
?>
