<?php
if($op==='admin-setting'){
 $actor=admin();
$key=$v['key']??'';
$value=$v['value']??null;
if(!in_array($key,['content','widgets','menus'],true)||!is_array($value)||strlen(json_encode($value))>65536)fail('Invalid setting');
q('INSERT INTO portal_settings(setting_key,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$key,json_encode($value)]);
q('INSERT INTO audit_log(actor,action,object_id) VALUES (?,?,?)',[$actor,'settings.update',$key]);
respond(true);

}
