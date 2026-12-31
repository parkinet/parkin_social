<?php
// Einmaliger Import über Novamira (execute-php), nicht dauerhaft auf dem Server. $B = Basisadresse am festen Commit, $W = Slugs, $U = bestehende Beiträge aktualisieren
require_once ABSPATH.'wp-admin/includes/image.php';
$J=json_decode(wp_remote_retrieve_body(wp_remote_get($B.'import.json',['timeout'=>40])),true);
if(home_url()!=='https://parkin.social'||!$J)return 'Abbruch';
$up=wp_upload_dir('2026/12');
$get=function($file,$name,$title,$alt)use($B,$up){
 $f=get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_ps_everyday','meta_value'=>$name,'fields'=>'ids','numberposts'=>1]);if($f)return $f[0];
 $d=wp_remote_retrieve_body(wp_remote_get($B.$file,['timeout'=>40]));if(strlen($d)<2000)throw new Exception('Datei fehlt '.$file);
 $n=wp_unique_filename($up['path'],$name);file_put_contents($up['path'].'/'.$n,$d);$p=$up['path'].'/'.$n;
 $id=wp_insert_attachment(['post_title'=>$title,'post_name'=>'file-'.pathinfo($n,PATHINFO_FILENAME),'post_mime_type'=>wp_check_filetype($n)['type'],'post_status'=>'inherit','post_author'=>1,'guid'=>$up['url'].'/'.$n],$p);
 wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$p));if($alt)update_post_meta($id,'_wp_attachment_image_alt',$alt);update_post_meta($id,'_ps_everyday',$name);return $id;};
$O=['move-every-day','sleep-better','keep-things-moving','talking-about-changes'];foreach($J['articles'] as $a)if(!in_array($a['slug'],$O))$O[]=$a['slug'];
$R=[];
foreach($J['articles'] as $a){$s=$a['slug'];if(!in_array($s,$W))continue;
 $e=get_posts(['post_type'=>'post','name'=>$s,'post_status'=>'any','fields'=>'ids']);if($e&&!$U){$R[$s]='da '.$e[0];continue;}
 preg_match_all('/\{\{(?:id|src):([a-z0-9-]+)\}\}/',$a['content'],$m);$c=$a['content'];
 foreach(array_unique($m[1]) as $k){
  if(str_starts_with($k,'pdf-'))$id=$get('sheets/'.substr($k,4).'-sheet.pdf',substr($k,4).'-sheet.pdf',$a['title'].' (printable sheet)','');
  else $id=$get('img/'.$k.'.webp','everyday-'.$k.'.webp',$k,str_starts_with($k,'step-')?$J['step_alt'][substr($k,5)]:'Preview of the printable sheet: '.$a['title']);
  $c=str_replace(['{{id:'.$k.'}}','{{src:'.$k.'}}'],[$id,wp_get_attachment_url($id)],$c);}
 $h=$get('img/hero-'.$s.'.jpg','everyday-hero-'.$s.'.jpg',$a['title'].' (picture)',$a['alt']);
 $c=preg_replace('/\{\{url:([a-z-]+)\}\}/',home_url('/2026/12/31/$1/'),$c);
 $q=['post_type'=>'post','post_status'=>'publish','post_author'=>1,'post_title'=>$a['title'],'post_name'=>$s,'post_excerpt'=>$a['excerpt'],'post_content'=>$c,'post_category'=>[88],'post_date'=>date('Y-m-d H:i:s',strtotime('2026-12-31 15:00:00')-120*array_search($s,$O)),'comment_status'=>'closed','ping_status'=>'closed','meta_input'=>['_thumbnail_id'=>$h]];
 if($e)$q['ID']=$e[0];
 $id=$e?wp_update_post(wp_slash($q),true):wp_insert_post(wp_slash($q),true);
 $R[$s]=is_wp_error($id)?$id->get_error_message():[$id,get_permalink($id),get_post_status($id),strpos(get_post($id)->post_content,'{{')];}
return $R;
