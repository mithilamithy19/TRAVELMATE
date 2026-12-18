<?php
require 'config.php';
if(isset($_GET['as'])){
 $id=(int)$_GET['as'];$s=$pdo->prepare("SELECT user_id,name,role FROM User WHERE user_id=?");$s->execute([$id]);$u=$s->fetch();
 if($u){$_SESSION['user_id']=$u['user_id'];$_SESSION['name']=$u['name'];$_SESSION['role']=$u['role'];}
 go();
}
if(isset($_POST['request'])){
 if($_SESSION['role']!=='traveller'){flash('Only travellers can request guides.');go();}
 $gid=(int)$_POST['guide_id'];$tid=(int)$_POST['trip_id'];$from=$_POST['start_date'];$to=$_POST['end_date'];
 if(!$gid||!$tid||!$from||!$to||$to<$from){flash('Enter valid booking details.');go();}
 $s=$pdo->prepare("SELECT t.start_date,t.end_date FROM Trip t JOIN Trip_Member tm ON tm.trip_id=t.trip_id WHERE t.trip_id=? AND tm.user_id=? AND tm.invite_status='accepted'");
 $s->execute([$tid,$_SESSION['user_id']]);$trip=$s->fetch();
 if(!$trip||$from<$trip['start_date']||$to>$trip['end_date']){flash('You must be an accepted trip member, and booking dates must be inside trip dates.');go();}
 $s=$pdo->prepare("SELECT daily_fee FROM Guide_Profile WHERE user_id=?");$s->execute([$gid]);$g=$s->fetch();
 if(!$g){flash('Guide not found.');go();}
 $s=$pdo->prepare("SELECT COUNT(*) FROM Guide_Availability WHERE user_id=? AND available_from<=? AND available_to>=?");
 $s->execute([$gid,$from,$to]);if(!$s->fetchColumn()){flash('Guide is not available for the full date range.');go();}
 $s=$pdo->prepare("SELECT COUNT(*) FROM Guide_Booking WHERE trip_id=? AND guide_id=? AND status IN('requested','accepted')");
 $s->execute([$tid,$gid]);if($s->fetchColumn()){flash('A request or booking already exists for this guide and trip.');go();}
 $days=(new DateTime($from))->diff(new DateTime($to))->days+1;$fee=$days*(float)$g['daily_fee'];
 $s=$pdo->prepare("INSERT INTO Guide_Booking(trip_id,guide_id,requested_by,start_date,end_date,agreed_fee,status) VALUES(?,?,?,?,?,?,'requested')");
 $s->execute([$tid,$gid,$_SESSION['user_id'],$from,$to,$fee]);flash('Hire request sent. Estimated fee: BDT '.number_format($fee,2));go();
}
if(isset($_POST['respond'])){
 if($_SESSION['role']!=='tour_guide'){flash('Only guide accounts can respond.');go();}
 $bid=(int)$_POST['booking_id'];$decision=$_POST['decision'];
 if(!in_array($decision,['accepted','rejected'],true)){flash('Invalid action.');go();}
 $s=$pdo->prepare("SELECT * FROM Guide_Booking WHERE booking_id=? AND guide_id=? AND status='requested'");
 $s->execute([$bid,$_SESSION['user_id']]);$b=$s->fetch();
 if(!$b){flash('Pending request not found.');go();}
 if($decision==='accepted'){
  $s=$pdo->prepare("SELECT COUNT(*) FROM Guide_Booking WHERE guide_id=? AND status='accepted' AND start_date<=? AND end_date>=?");
  $s->execute([$_SESSION['user_id'],$b['end_date'],$b['start_date']]);
  if($s->fetchColumn()){flash('Cannot accept: dates overlap another accepted booking.');go();}
 }
 $s=$pdo->prepare("UPDATE Guide_Booking SET status=? WHERE booking_id=? AND guide_id=?");$s->execute([$decision,$bid,$_SESSION['user_id']]);
 flash("Request $decision.");go();
}
$notice=$_SESSION['flash']??'';unset($_SESSION['flash']);
$role=$_SESSION['role'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>TravelMATE Guide Search & Booking</title><link rel="stylesheet" href="style.css"></head><body><main>
<header><div><h1>TRAVELMATE</h1><p>Guide search and booking</p></div><div><b><?=htmlspecialchars($_SESSION['name'])?></b><br><a href="index.php?as=1">Demo Traveller</a> | <a href="index.php?as=2">Cox's Bazar Guide</a> | <a href="index.php?as=3">Sylhet Guide</a></div></header>
<?php if($notice):?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif;?>
<?php if($role==='traveller'):?>
<h2>Search local tour guides</h2>
<form method="get" class="filters"><label>District<input name="district" value="<?=htmlspecialchars($_GET['district']??'')?>" placeholder="Coxs Bazar"></label><label>Language<select name="language"><option value="">Any</option><?php foreach($pdo->query("SELECT DISTINCT language FROM Guide_Language ORDER BY language") as $l):?><option <?=($_GET['language']??'')===$l['language']?'selected':''?>><?=htmlspecialchars($l['language'])?></option><?php endforeach;?></select></label><label>Maximum daily fee (BDT)<input type="number" min="0" step=".01" name="max_fee" value="<?=htmlspecialchars($_GET['max_fee']??'')?>"></label><button>Search</button></form>
<?php
$sql="SELECT gp.user_id guide_id,u.name,gp.bio,gp.base_district,gp.daily_fee,GROUP_CONCAT(DISTINCT gl.language SEPARATOR ', ') languages FROM Guide_Profile gp JOIN User u ON u.user_id=gp.user_id LEFT JOIN Guide_Language gl ON gl.user_id=gp.user_id WHERE 1=1";$p=[];
if(trim($_GET['district']??'')!==''){$sql.=" AND gp.base_district LIKE ?";$p[]='%'.trim($_GET['district']).'%';}
if(trim($_GET['language']??'')!==''){$sql.=" AND EXISTS(SELECT 1 FROM Guide_Language x WHERE x.user_id=gp.user_id AND x.language=?)";$p[]=trim($_GET['language']);}
if(($_GET['max_fee']??'')!==''&&is_numeric($_GET['max_fee'])&&(float)$_GET['max_fee']>=0){$sql.=" AND gp.daily_fee<=?";$p[]=(float)$_GET['max_fee'];}
$sql.=" GROUP BY gp.user_id,u.name,gp.bio,gp.base_district,gp.daily_fee ORDER BY gp.daily_fee";$s=$pdo->prepare($sql);$s->execute($p);$guides=$s->fetchAll();
$ts=$pdo->prepare("SELECT t.* FROM Trip t JOIN Trip_Member tm ON tm.trip_id=t.trip_id WHERE tm.user_id=? AND tm.invite_status='accepted'");$ts->execute([$_SESSION['user_id']]);$trips=$ts->fetchAll();
foreach($guides as $g):?>
<article class="card"><h3><?=htmlspecialchars($g['name'])?></h3><p><?=htmlspecialchars($g['bio'])?></p><p><b>District:</b> <?=htmlspecialchars($g['base_district'])?> | <b>Languages:</b> <?=htmlspecialchars($g['languages']??'')?></p><h3>৳<?=number_format($g['daily_fee'],2)?> / day</h3>
<form method="post"><input type="hidden" name="request" value="1"><input type="hidden" name="guide_id" value="<?=$g['guide_id']?>"><label>Trip<select name="trip_id" required><option value="">Select trip</option><?php foreach($trips as $t):?><option value="<?=$t['trip_id']?>"><?=htmlspecialchars($t['trip_name'])?> (<?=$t['start_date']?> to <?=$t['end_date']?>)</option><?php endforeach;?></select></label><label>Start date<input type="date" name="start_date" required></label><label>End date<input type="date" name="end_date" required></label><button>Send hire request</button></form></article>
<?php endforeach;?>
<h2>My booking requests</h2><?php $s=$pdo->prepare("SELECT b.*,t.trip_name,u.name guide_name FROM Guide_Booking b JOIN Trip t ON t.trip_id=b.trip_id JOIN User u ON u.user_id=b.guide_id WHERE b.requested_by=? ORDER BY b.requested_at DESC");$s->execute([$_SESSION['user_id']]);?>
<table><tr><th>Trip</th><th>Guide</th><th>Dates</th><th>Fee</th><th>Status</th></tr><?php foreach($s as $b):?><tr><td><?=htmlspecialchars($b['trip_name'])?></td><td><?=htmlspecialchars($b['guide_name'])?></td><td><?=$b['start_date']?> to <?=$b['end_date']?></td><td>৳<?=number_format($b['agreed_fee'],2)?></td><td><?=htmlspecialchars($b['status'])?></td></tr><?php endforeach;?></table>
<?php else:?>
<h2>Incoming guide hire requests</h2><table><tr><th>Trip</th><th>Traveller</th><th>Dates</th><th>Fee</th><th>Status / Action</th></tr>
<?php $s=$pdo->prepare("SELECT b.*,t.trip_name,u.name traveller FROM Guide_Booking b JOIN Trip t ON t.trip_id=b.trip_id JOIN User u ON u.user_id=b.requested_by WHERE b.guide_id=? ORDER BY b.requested_at DESC");$s->execute([$_SESSION['user_id']]);foreach($s as $b):?><tr><td><?=htmlspecialchars($b['trip_name'])?></td><td><?=htmlspecialchars($b['traveller'])?></td><td><?=$b['start_date']?> to <?=$b['end_date']?></td><td>৳<?=number_format($b['agreed_fee'],2)?></td><td><?php if($b['status']==='requested'):?><form method="post"><input type="hidden" name="respond" value="1"><input type="hidden" name="booking_id" value="<?=$b['booking_id']?>"><button name="decision" value="accepted">Accept</button><button class="red" name="decision" value="rejected">Reject</button></form><?php else:?><?=htmlspecialchars($b['status'])?><?php endif;?></td></tr><?php endforeach;?></table>
<?php endif;?></main></body></html>
