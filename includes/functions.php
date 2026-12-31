<?php
function e($v){return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
function tables(){return ['customer','employee','product','sale','warranty','service_request','repair','part','part_usage','expense','service_bill','condition_history','resale_listing','resale_transaction','scrap_sale'];}
function label($t){return ucwords(str_replace('_',' ',$t));}
function cols($db,$t){$r=$db->query("SHOW COLUMNS FROM `$t`");$a=[];while($r&&$x=$r->fetch_assoc())$a[]=$x;return $a;}
function pk($cs){foreach($cs as $c)if($c['Key']==='PRI')return $c['Field'];return $cs[0]['Field'];}
function fks($db,$t){$s=$db->prepare("SELECT COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL");$s->bind_param('s',$t);$s->execute();$r=$s->get_result();$a=[];while($x=$r->fetch_assoc())$a[$x['COLUMN_NAME']]=$x;return $a;}
function enums($type){preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/",$type,$m);return $m[1]??[];}
function go($u){header("Location: $u");exit;}
