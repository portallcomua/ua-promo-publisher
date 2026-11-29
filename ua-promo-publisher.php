<?php
/**
 * Plugin Name: UA Promo Publisher
 * Plugin URI: https://uaserver.pp.ua/ua-promo-publisher
 * Description: Promotion resources, campaigns, link checks and publication tracking.
 * Version: 1.1.1
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua
 * License: GPL-2.0-or-later
 * Text Domain: ua-promo-publisher
 * Update URI: https://github.com/portallcomua/ua-promo-publisher/
 */
if (!defined('ABSPATH')) exit;
define('UAPP_VERSION','1.1.1');
define('UAPP_REPO','portallcomua/ua-promo-publisher');
final class UA_Promo_Publisher {
 const CRON='uapp_daily_link_check';
 static function table($n){global $wpdb;return $wpdb->prefix.'uapp_'.$n;}
 static function t($uk,$en){$l=get_option('uapp_language','auto');if($l==='auto')$l=(strpos(determine_locale(),'uk')===0?'uk':'en');return $l==='en'?$en:$uk;}
 static function init(){add_action('admin_menu',array(__CLASS__,'menu'));add_action('admin_footer',array(__CLASS__,'mailings_bridge'));foreach(array('save_resource','delete_resource','check','campaign','status','settings','check_updates') as $a)add_action('admin_post_uapp_'.$a,array(__CLASS__,$a));add_action(self::CRON,array(__CLASS__,'check_all'));add_action('admin_init',array(__CLASS__,'register_payment_service'),30);add_shortcode('ua_promo_publisher_payment',array(__CLASS__,'payment_shortcode'));if(!wp_next_scheduled(self::CRON))wp_schedule_event(time()+3600,'daily',self::CRON);}
 static function activate(){global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$c=$wpdb->get_charset_collate();dbDelta("CREATE TABLE ".self::table('resources')." (id bigint unsigned NOT NULL AUTO_INCREMENT,title varchar(255) NOT NULL,category varchar(30) NOT NULL DEFAULT 'wordpress',kind varchar(30) NOT NULL DEFAULT 'forum',submit_url text NOT NULL,home_url text NULL,instructions text NULL,active tinyint NOT NULL DEFAULT 1,http_code smallint NOT NULL DEFAULT 0,link_status varchar(20) NOT NULL DEFAULT 'unchecked',last_checked datetime NULL,created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY  (id),KEY category(category),KEY active(active)) $c;");dbDelta("CREATE TABLE ".self::table('campaigns')." (id bigint unsigned NOT NULL AUTO_INCREMENT,title varchar(255) NOT NULL,description longtext NULL,target_url text NULL,created_at datetime NOT NULL,PRIMARY KEY  (id)) $c;");dbDelta("CREATE TABLE ".self::table('items')." (id bigint unsigned NOT NULL AUTO_INCREMENT,campaign_id bigint unsigned NOT NULL,resource_id bigint unsigned NOT NULL,status varchar(24) NOT NULL DEFAULT 'queued',publication_url text NULL,moderator_reply text NULL,last_checked datetime NULL,published_at datetime NULL,created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY  (id),UNIQUE KEY campaign_resource(campaign_id,resource_id),KEY status(status)) $c;");add_option('uapp_language','auto');self::seed();}
 static function deactivate(){wp_clear_scheduled_hook(self::CRON);}
 static function seed(){global $wpdb;$t=self::table('resources');if((int)$wpdb->get_var("SELECT COUNT(*) FROM $t"))return;$rows=array(
 array('WordPress.org — Submit a Plugin','wordpress','directory','https://wordpress.org/plugins/developers/add/','https://wordpress.org/plugins/','Official plugin submission; review required.'),
 array('WordPress.org — Plugin Support Forum','wordpress','forum','https://wordpress.org/support/forum/plugins/','https://wordpress.org/support/','Relevant support discussion only; no promotional spam.'),
 array('WordPress.org — Requests and Feedback','wordpress','forum','https://wordpress.org/support/forum/requests-and-feedback/','https://wordpress.org/support/','Relevant feedback and requests only.'),
 array('WordPress Developer Handbook','wordpress','directory','https://developer.wordpress.org/plugins/','https://developer.wordpress.org/','Developer and submission documentation.'),
 array('WordPress Stack Exchange','wordpress','community','https://wordpress.stackexchange.com/questions/ask','https://wordpress.stackexchange.com/','Technical Q&A only.'),
 array('WordPress.com Forums','wordpress','forum','https://wordpress.com/forums/','https://wordpress.com/','Check community posting rules.'),
 array('WP Tavern','wordpress','community','https://wptavern.com/','https://wptavern.com/','Community news and discussion; check current rules.'),
 array('Advanced WordPress Community','wordpress','community','https://advancedwordpress.org/','https://advancedwordpress.org/','Developer community; verify current participation options.'),
 array('Joomla Extensions Directory — Submit','joomla','directory','https://extensions.joomla.org/submit-an-extension/','https://extensions.joomla.org/','Official extension submission; review required.'),
 array('Joomla Forum','joomla','forum','https://forum.joomla.org/','https://forum.joomla.org/','Choose relevant forum and follow its rules.'),
 array('Joomla Stack Exchange','joomla','community','https://joomla.stackexchange.com/questions/ask','https://joomla.stackexchange.com/','Technical Q&A only.'),
 array('Joomla Community Portal','joomla','community','https://community.joomla.org/','https://community.joomla.org/','Community resources and groups.'),
 array('SourceForge — Create Project','software','directory','https://sourceforge.net/create/','https://sourceforge.net/','Create a software project listing.'),
 array('AlternativeTo','apps','directory','https://alternativeto.net/','https://alternativeto.net/','Suggest a genuine app alternative.'),
 array('GitHub — New Repository','software','directory','https://github.com/new','https://github.com/','Publish source and project documentation.'),
 array('Product Hunt — Submit Product','apps','directory','https://www.producthunt.com/posts/new','https://www.producthunt.com/','Product launch submission; account and rules apply.'),
 array('Hacker News — Submit','software','community','https://news.ycombinator.com/submit','https://news.ycombinator.com/','Submit useful technical projects, not repetitive ads.'),
 array('Indie Hackers','apps','community','https://www.indiehackers.com/','https://www.indiehackers.com/','Founder community; follow self-promotion rules.'),
 array('Reddit — WordPress','wordpress','community','https://www.reddit.com/r/Wordpress/','https://www.reddit.com/r/Wordpress/','Read subreddit rules before sharing.'),
 array('Reddit — Joomla','joomla','community','https://www.reddit.com/r/joomla/','https://www.reddit.com/r/joomla/','Read subreddit rules before sharing.')
 );foreach($rows as $r)$wpdb->insert($t,array('title'=>$r[0],'category'=>$r[1],'kind'=>$r[2],'submit_url'=>$r[3],'home_url'=>$r[4],'instructions'=>$r[5],'created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')));}
 static function guard(){if(!current_user_can('manage_options'))wp_die('Access denied');check_admin_referer('uapp');}
 static function menu(){add_menu_page('UA Promo Publisher','Promo Publisher','manage_options','uapp',array(__CLASS__,'dashboard'),'dashicons-megaphone',58);add_submenu_page('uapp','Resources','Resources','manage_options','uapp-resources',array(__CLASS__,'resources'));add_submenu_page('uapp','Campaigns','Campaigns','manage_options','uapp-campaigns',array(__CLASS__,'campaigns'));add_submenu_page('uapp','Settings','Settings','manage_options','uapp-settings',array(__CLASS__,'settings_page'));}
 static function head($title){ob_start();echo '<div class="wrap"><h1>UA Promo Publisher — '.esc_html($title).'</h1><p><a href="admin.php?page=uapp">Overview</a> | <a href="admin.php?page=uapp-resources">Resources</a> | <a href="admin.php?page=uapp-campaigns">Campaigns</a> | <a href="admin.php?page=uapp-settings">Settings</a></p>';}
 static function end(){echo '</div>';$html=ob_get_clean();if(get_option('uapp_language','auto')==='auto')$lang=(strpos(determine_locale(),'uk')===0?'uk':'en');else $lang=get_option('uapp_language');if($lang==='uk'){$map=array('Overview'=>'Огляд','Resources'=>'Ресурси','Campaigns'=>'Кампанії','Settings'=>'Налаштування','Dashboard'=>'Панель керування','Add resource'=>'Додати ресурс','Edit resource'=>'Редагувати ресурс','Name'=>'Назва','Submission URL'=>'Посилання для публікації','Homepage'=>'Головна сторінка','Instructions'=>'Інструкція','Category'=>'Розділ','Type'=>'Тип','Save resource'=>'Зберегти ресурс','Check all links'=>'Перевірити всі посилання','All'=>'Усі','Software'=>'Програми','Apps'=>'Додатки','Link state'=>'Стан посилання','Checked'=>'Перевірено','Actions'=>'Дії','Edit'=>'Редагувати','Check'=>'Перевірити','Delete'=>'Видалити','Create campaign'=>'Створити кампанію','Title'=>'Заголовок','Description'=>'Опис','Project URL'=>'Посилання на проєкт','Select destinations'=>'Виберіть майданчики','Campaign history'=>'Історія кампаній','Open form'=>'Відкрити форму','Action required'=>'Потрібна дія','Submitted'=>'Надіслано','Pending review'=>'На розгляді','Published'=>'Розміщено','Rejected'=>'Відхилено','Failed'=>'Помилка','Published URL'=>'Посилання на публікацію','Moderator reply / reason'=>'Відповідь модератора / причина','Save'=>'Зберегти','Interface language'=>'Мова інтерфейсу','Automatic'=>'Автоматично','Saved'=>'Збережено','Deleted'=>'Видалено','Link check complete'=>'Перевірку посилань завершено');$html=strtr($html,$map);}echo $html;}
 static function msg(){if(isset($_GET['msg']))echo '<div class="notice notice-success"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['msg']))).'</p></div>';}
 static function dashboard(){global $wpdb;if(!current_user_can('manage_options'))return;self::head('Dashboard');self::msg();$r=self::table('resources');$c=self::table('campaigns');$i=self::table('items');echo '<div style="display:flex;gap:12px;flex-wrap:wrap">';foreach(array('Resources'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $r"),'Campaigns'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $c"),'Published'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status=\'published\'"),'Pending'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status IN (\'pending\',\'submitted\')")) as $k=>$v)echo '<div style="background:#fff;padding:18px;border:1px solid #ccd0d4"><strong style="font-size:26px">'.esc_html($v).'</strong><br>'.esc_html($k).'</div>';echo '</div><p>'.esc_html(self::t('Створи кампанію, вибери майданчики та відстежуй кожну публікацію. CAPTCHA, вхід і підтвердження потребують участі користувача.','Create a campaign, select destinations and track each publication. CAPTCHA, login and confirmation require user action.')).'</p>';self::end();}
 static function resources(){global $wpdb;self::head('Resources');self::msg();$t=self::table('resources');$id=absint($_GET['edit']??0);$e=$id?$wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",$id)):null;echo '<h2>'.($e?'Edit resource':'Add resource').'</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_save_resource"><input type="hidden" name="id" value="'.esc_attr($id).'">';wp_nonce_field('uapp');foreach(array('title'=>'Name','submit_url'=>'Submission URL','home_url'=>'Homepage','instructions'=>'Instructions') as $f=>$label){$v=$e?$e->$f:'';echo '<p><label>'.esc_html($label).'<br><input class="large-text" name="'.esc_attr($f).'" value="'.esc_attr($v).'" '.($f==='title'||$f==='submit_url'?'required':'').'></label></p>';}$cat=$e?$e->category:'wordpress';echo '<p><label>Category <select name="category">';foreach(array('wordpress'=>'WordPress','joomla'=>'Joomla','software'=>'Software','apps'=>'Apps') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($cat,$k,false).'>'.esc_html($v).'</option>';$kind=$e?$e->kind:'forum';echo '</select></label> <label>Type <select name="kind">';foreach(array('forum'=>'Forum','directory'=>'Directory','community'=>'Community','marketplace'=>'Marketplace','other'=>'Other') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($kind,$k,false).'>'.esc_html($v).'</option>';echo '</select></label></p><button class="button button-primary">Save resource</button></form><hr><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check"><input type="hidden" name="all" value="1">';wp_nonce_field('uapp');echo '<button class="button">Check all links</button></form><p>';foreach(array(''=>'All','wordpress'=>'WordPress','joomla'=>'Joomla','software'=>'Software','apps'=>'Apps') as $k=>$v)echo '<a class="button" style="margin:2px" href="'.esc_url(add_query_arg('cat',$k,admin_url('admin.php?page=uapp-resources'))).'">'.esc_html($v).'</a>';echo '</p><table class="widefat striped"><thead><tr><th>Name</th><th>Category</th><th>URL</th><th>Link state</th><th>Checked</th><th>Actions</th></tr></thead><tbody>';$f=sanitize_key($_GET['cat']??'');$rows=$wpdb->get_results("SELECT * FROM $t".($f?" WHERE category=\'".$wpdb->esc_sql($f)."\'":'')." ORDER BY category,title");foreach($rows as $x){$check=wp_nonce_url(admin_url('admin-post.php?action=uapp_check&id='.$x->id),'uapp');$del=wp_nonce_url(admin_url('admin-post.php?action=uapp_delete_resource&id='.$x->id),'uapp');echo '<tr><td><strong>'.esc_html($x->title).'</strong><br><small>'.esc_html($x->instructions).'</small></td><td>'.esc_html($x->category).'</td><td><a href="'.esc_url($x->submit_url).'" target="_blank" rel="noopener">'.esc_html($x->submit_url).'</a></td><td>'.esc_html($x->link_status).' ('.esc_html($x->http_code).')</td><td>'.esc_html($x->last_checked?:'—').'</td><td><a href="'.esc_url(add_query_arg('edit',$x->id,admin_url('admin.php?page=uapp-resources'))).'">Edit</a> | <a href="'.esc_url($check).'">Check</a> | <a href="'.esc_url($del).'" onclick="return confirm(\'Delete?\')">Delete</a></td></tr>';}echo '</tbody></table>';self::end();}
 static function campaigns(){global $wpdb;self::head('Campaigns');self::msg();$r=self::table('resources');$c=self::table('campaigns');$i=self::table('items');echo '<h2>Create campaign</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_campaign">';wp_nonce_field('uapp');echo '<p><input class="large-text" required name="title" placeholder="Title"></p><p><textarea class="large-text" rows="5" name="description" placeholder="Description"></textarea></p><p><input class="large-text" type="url" name="target_url" placeholder="Project URL"></p><h3>Select destinations</h3>';foreach($wpdb->get_results("SELECT * FROM $r WHERE active=1 ORDER BY category,title") as $x)echo '<label style="display:block;margin:5px"><input type="checkbox" name="ids[]" value="'.esc_attr($x->id).'"> '.esc_html($x->title).' <small>'.esc_html($x->category).'</small></label>';echo '<p><button class="button button-primary">Create campaign</button></p></form><hr><h2>Campaign history</h2>';foreach($wpdb->get_results("SELECT * FROM $c ORDER BY id DESC LIMIT 50") as $camp){echo '<section style="background:#fff;border:1px solid #ccd0d4;padding:14px;margin:12px 0"><h3>'.esc_html($camp->title).'</h3><p>'.esc_html($camp->description).'</p>';$its=$wpdb->get_results($wpdb->prepare("SELECT i.*,r.title,r.submit_url FROM $i i LEFT JOIN $r r ON r.id=i.resource_id WHERE campaign_id=%d",$camp->id));foreach($its as $it){echo '<div style="border-top:1px solid #eee;padding:10px"><strong>'.esc_html($it->title).'</strong> — '.esc_html($it->status).' <a class="button button-small" target="_blank" rel="noopener" href="'.esc_url($it->submit_url).'">Open form</a> ';foreach(array('needs_action'=>'Action required','submitted'=>'Submitted','pending'=>'Pending review','published'=>'Published','rejected'=>'Rejected','failed'=>'Failed') as $st=>$label){echo '<form style="display:inline" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_status"><input type="hidden" name="id" value="'.esc_attr($it->id).'"><input type="hidden" name="status" value="'.esc_attr($st).'">';wp_nonce_field('uapp');echo '<button class="button button-small">'.esc_html($label).'</button></form> ';}echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_status"><input type="hidden" name="id" value="'.esc_attr($it->id).'"><input type="hidden" name="status" value="'.esc_attr($it->status).'">';wp_nonce_field('uapp');echo '<input type="url" name="url" placeholder="Published URL" value="'.esc_attr($it->publication_url).'" style="width:32%"> <input name="reply" placeholder="Moderator reply / reason" value="'.esc_attr($it->moderator_reply).'" style="width:32%"> <button class="button button-small">Save</button></form></div>';}echo '</section>';}echo '<p>'.esc_html(self::t('Форма кожного сайту відкривається окремо. CAPTCHA та підтвердження потребують користувача. Для автоматичного надсилання потрібні окремі дозволені адаптери.','Each site form opens separately. CAPTCHA and confirmation require user action. Automatic submission requires site-specific permitted adapters.')).'</p>';self::end();}
 static function mailings_bridge(){
  if(!is_admin()||sanitize_key(wp_unslash($_GET['page']??''))!=='uapm-mailings')return;
  if(!current_user_can('manage_options')&&!current_user_can('uapm_manage_projects'))return;
  global $wpdb;
  $rows=$wpdb->get_results("SELECT id,title,description,target_url FROM ".self::table('campaigns')." ORDER BY id DESC LIMIT 100",ARRAY_A);
  if(!$rows)return;
  $data=array();
  foreach($rows as $row){$data[]=array('id'=>(int)$row['id'],'title'=>(string)$row['title'],'description'=>(string)$row['description'],'url'=>(string)$row['target_url']);}
  echo '<script>(function(){var campaigns='.wp_json_encode($data,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT).';var action=document.querySelector(\'form input[name="action"][value="uapm_save_mailing"]\');if(!action)return;var form=action.closest("form");if(!form)return;var box=document.createElement("div");box.className="notice notice-info";box.style.padding="12px 16px";var title=document.createElement("h3");title.textContent='.wp_json_encode(self::t("UA Promo Publisher — використати кампанію","UA Promo Publisher — use a campaign")).';box.appendChild(title);var select=document.createElement("select");select.style.minWidth="280px";select.style.marginRight="8px";var empty=document.createElement("option");empty.value="";empty.textContent='.wp_json_encode(self::t("Виберіть кампанію","Select a campaign")).';select.appendChild(empty);campaigns.forEach(function(c){var o=document.createElement("option");o.value=String(c.id);o.textContent=c.title;select.appendChild(o);});box.appendChild(select);var button=document.createElement("button");button.type="button";button.className="button button-primary";button.textContent='.wp_json_encode(self::t("Заповнити чернетку","Fill draft")).';button.style.marginLeft="8px";button.addEventListener("click",function(){var c=campaigns.find(function(x){return String(x.id)===select.value;});if(!c){window.alert('.wp_json_encode(self::t("Спочатку виберіть кампанію.","Please select a campaign first.")).');return;}var name=form.querySelector("[name=name]");var subject=form.querySelector("[name=subject]");var message=form.querySelector("[name=message]");if(name)name.value=c.title;if(subject)subject.value=c.title;var body=(c.description||"");if(c.url)body+=(body?"\n\n":"")+"Посилання на проєкт: "+c.url;if(message)message.value=body;form.scrollIntoView({behavior:"smooth",block:"center"});if(name)name.focus();});box.appendChild(button);var note=document.createElement("p");note.className="description";note.textContent='.wp_json_encode(self::t("Кампанія лише заповнює чернетку. Перевірте текст і отримувачів перед збереженням та відправленням.","The campaign only fills a draft. Review the text and recipients before saving and sending.")).';box.appendChild(note);form.parentNode.insertBefore(box,form);})();</script>';
 }
 static function check_updates(){self::guard();UA_Promo_Publisher_Updater::refresh();if(function_exists('wp_update_plugins'))wp_update_plugins();self::go('uapp-settings','Update check completed');}
 static function register_payment_service(){if(!current_user_can('manage_options')||!class_exists('\\UAPM\\PayBox\\UPB_Services'))return;$class='\\UAPM\\PayBox\\UPB_Services';$service=$class::by_slug('ua-promo-publisher');if(!$service){$class::register('ua-promo-publisher','UA Promo Publisher',array('service_type'=>'license','description'=>'UA Promo Publisher PRO — керування промокампаніями та публікаціями.','enabled'=>1));}}
 static function payment_service(){if(!class_exists('\\UAPM\\PayBox\\UPB_Services'))return null;$class='\\UAPM\\PayBox\\UPB_Services';$service=$class::by_slug('ua-promo-publisher');if(!$service)return null;$service['id']=absint($service['id']??0);return $service;}
 static function payment_url(){ $service=self::payment_service();if(!$service||empty($service['enabled'])||empty($service['freemius_product_id'])||empty($service['freemius_plan_id'])||empty($service['freemius_secret_key']))return '';if(class_exists('\\UAPM\\PayBox\\UPB_Freemius')){$fs='\\UAPM\\PayBox\\UPB_Freemius';return $fs::checkout_url($service);}return esc_url_raw($service['freemius_checkout_url']??'');}
 static function payment_shortcode($atts=array()){ $url=self::payment_url();if(!$url)return ''; $label=self::t('Придбати розширену версію','Get the Pro version');return '<a class="uapp-payment-button" href="'.esc_url($url).'" target="_blank" rel="nofollow sponsored noopener" style="display:inline-block;padding:12px 20px;background:#2271b1;color:#fff;text-decoration:none;border-radius:4px;font-weight:600">'.esc_html($label).'</a>';}
 static function payment_panel(){if(!class_exists('\\UAPM\\PayBox\\UPB_Services')){echo '<h2>'.esc_html(self::t('Оплата через UA Project Manager','Payments via UA Project Manager')).'</h2><p>'.esc_html(self::t('Для підключення оплати активуйте UA Project Manager на цьому сайті.','Activate UA Project Manager on this site to connect payments.')).'</p>';return;}self::register_payment_service();$service=self::payment_service();$id=$service?absint($service['id']):0;$manage=$id?admin_url('admin.php?page=uapm-paybox-services&action=edit&id='.$id):admin_url('admin.php?page=uapm-paybox-services');$url=self::payment_url();echo '<h2>'.esc_html(self::t('Оплата через Freemius / UA Project Manager','Payments via Freemius / UA Project Manager')).'</h2>';echo '<p>'.esc_html(self::t('Параметри продукту, тарифу, платіжного посилання та секретний ключ налаштовуються тільки в Pay Box менеджера. UA Promo Publisher не містить Freemius SDK і не зберігає секретні ключі.','Product, plan, checkout URL and secret key are configured only in the manager Pay Box. UA Promo Publisher does not include the Freemius SDK or store secret keys.')).'</p>';if($url){echo '<p><a class="button button-primary" href="'.esc_url($url).'" target="_blank" rel="nofollow sponsored noopener">'.esc_html(self::t('Перейти до оплати','Open checkout')).'</a> <a class="button" href="'.esc_url($manage).'">'.esc_html(self::t('Налаштувати в менеджері','Configure in Manager')).'</a></p>';echo '<p><strong>'.esc_html(self::t('Webhook URL для Freemius:','Freemius webhook URL:')).'</strong><br><code>'.esc_html(rest_url('upb/v1/freemius/webhook/'.$id)).'</code></p>';echo '<p class="description">'.esc_html(self::t('Після налаштування продукту та webhook менеджер прийматиме й перевірятиме події Freemius.','After configuring the product and webhook, the Manager receives and verifies Freemius events.')).'</p>';}else{echo '<p>'.esc_html(self::t('Послугу UA Promo Publisher створено в Pay Box. Відкрийте налаштування нижче та заповніть Product ID, Plan ID і Product Secret Key. Після збереження менеджер сформує Checkout URL.','The UA Promo Publisher service has been created in Pay Box. Open its settings below and enter Product ID, Plan ID and Product Secret Key. The Manager will generate the Checkout URL after saving.')).'</p><p><a class="button button-primary" href="'.esc_url($manage).'">'.esc_html(self::t('Відкрити налаштування оплати','Open payment settings')).'</a></p>';}}
 static function settings_page(){self::head('Settings');self::msg();echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_settings">';wp_nonce_field('uapp');echo '<p>Interface language <select name="language"><option value="auto">Automatic</option><option value="uk" '.selected(get_option('uapp_language'),'uk',false).'>Українська</option><option value="en" '.selected(get_option('uapp_language'),'en',false).'>English</option></select></p><button class="button button-primary">Save</button></form>';self::payment_panel();echo '<h2>Shortcode</h2><p><code>[ua_promo_publisher_payment]</code> — '.esc_html(self::t('кнопка переходу до Freemius Checkout на сторінці сайту.','displays a Freemius Checkout button on a site page.')).'</p>';UA_Promo_Publisher_Updater::render_panel();self::end();}
 static function save_resource(){self::guard();global $wpdb;$id=absint($_POST['id']??0);$d=array('title'=>sanitize_text_field(wp_unslash($_POST['title']??'')),'category'=>sanitize_key($_POST['category']??'wordpress'),'kind'=>sanitize_key($_POST['kind']??'forum'),'submit_url'=>esc_url_raw(wp_unslash($_POST['submit_url']??'')),'home_url'=>esc_url_raw(wp_unslash($_POST['home_url']??'')),'instructions'=>sanitize_textarea_field(wp_unslash($_POST['instructions']??'')),'updated_at'=>current_time('mysql'));if($id)$wpdb->update(self::table('resources'),$d,array('id'=>$id));else{$d['created_at']=current_time('mysql');$wpdb->insert(self::table('resources'),$d);}self::go('uapp-resources','Saved');}
 static function delete_resource(){self::guard();global $wpdb;$wpdb->delete(self::table('resources'),array('id'=>absint($_GET['id']??0)));self::go('uapp-resources','Deleted');}
 static function check(){self::guard();$id=absint($_GET['id']??0);if($id)self::check_one($id);else self::check_all();self::go('uapp-resources','Link check complete');}
 static function check_one($id){global $wpdb;$t=self::table('resources');$x=$wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",$id));if(!$x)return;$u=esc_url_raw($x->submit_url);if(!$u||!wp_http_validate_url($u)){$wpdb->update($t,array('http_code'=>0,'link_status'=>'invalid','last_checked'=>current_time('mysql'),'updated_at'=>current_time('mysql')),array('id'=>$id));return;}$res=wp_safe_remote_head($u,array('timeout'=>12,'redirection'=>5,'user-agent'=>'UA Promo Publisher'));if(is_wp_error($res)||in_array((int)wp_remote_retrieve_response_code($res),array(403,405,501),true))$res=wp_safe_remote_get($u,array('timeout'=>12,'redirection'=>5,'limit_response_size'=>2048,'user-agent'=>'UA Promo Publisher'));$code=is_wp_error($res)?0:(int)wp_remote_retrieve_response_code($res);$s=($code>=200&&$code<400)?'ok':(($code>=400&&$code<500)?'restricted':'error');$wpdb->update($t,array('http_code'=>$code,'link_status'=>$s,'last_checked'=>current_time('mysql'),'updated_at'=>current_time('mysql')),array('id'=>$id));}
 static function check_all(){global $wpdb;$ids=$wpdb->get_col("SELECT id FROM ".self::table('resources')." WHERE active=1 ORDER BY id LIMIT 100");foreach($ids as $id)self::check_one((int)$id);update_option('uapp_last_check',current_time('mysql'),false);}
 static function campaign(){self::guard();global $wpdb;$title=sanitize_text_field(wp_unslash($_POST['title']??''));if(!$title)self::go('uapp-campaigns','Title required');$wpdb->insert(self::table('campaigns'),array('title'=>$title,'description'=>wp_kses_post(wp_unslash($_POST['description']??'')),'target_url'=>esc_url_raw($_POST['target_url']??''),'created_at'=>current_time('mysql')));$cid=(int)$wpdb->insert_id;foreach(array_unique(array_filter(array_map('absint',(array)($_POST['ids']??array())))) as $rid){$exists=$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::table('resources').' WHERE id=%d AND active=1',$rid));if($exists)$wpdb->insert(self::table('items'),array('campaign_id'=>$cid,'resource_id'=>$rid,'status'=>'queued','created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')));}self::go('uapp-campaigns','Campaign created');}
 static function status(){self::guard();global $wpdb;$id=absint($_POST['id']??0);$s=sanitize_key($_POST['status']??'queued');if(!in_array($s,array('queued','needs_action','submitted','pending','published','rejected','failed'),true))$s='queued';$d=array('status'=>$s,'publication_url'=>esc_url_raw(wp_unslash($_POST['url']??'')),'moderator_reply'=>sanitize_textarea_field(wp_unslash($_POST['reply']??'')),'updated_at'=>current_time('mysql'));if($s==='published')$d['published_at']=current_time('mysql');$wpdb->update(self::table('items'),$d,array('id'=>$id));self::go('uapp-campaigns','Status updated');}
 static function settings(){self::guard();$l=sanitize_key($_POST['language']??'auto');if(!in_array($l,array('auto','uk','en'),true))$l='auto';update_option('uapp_language',$l);self::go('uapp-settings','Saved');}
 static function go($p,$m){wp_safe_redirect(add_query_arg('msg',rawurlencode($m),admin_url('admin.php?page='.$p)));exit;}
}
register_activation_hook(__FILE__,array('UA_Promo_Publisher','activate'));
register_deactivation_hook(__FILE__,array('UA_Promo_Publisher','deactivate'));
add_action('plugins_loaded',array('UA_Promo_Publisher','init'));

/**
 * GitHub Releases updater. Uses the permanent latest/download asset URL so
 * the installed plugin never depends on a version-specific download URL.
 */
final class UA_Promo_Publisher_Updater {
 const CACHE='uapp_release_metadata_v2';
 const PLUGIN='ua-promo-publisher';
 public static function init(){
  add_filter('update_plugins_github.com',array(__CLASS__,'update_uri'),10,4);
  add_filter('pre_set_site_transient_update_plugins',array(__CLASS__,'pre_set_transient'));
  add_filter('plugins_api',array(__CLASS__,'plugin_information'),20,3);
  add_filter('plugin_action_links_'.plugin_basename(__FILE__),array(__CLASS__,'action_links'));
  add_action('upgrader_process_complete',array(__CLASS__,'after_upgrade'),10,2);
 }
 public static function release($force=false){
  $cached=get_transient(self::CACHE);
  if(!$force&&is_array($cached)&&!empty($cached['tag_name']))return $cached;
  $url='https://api.github.com/repos/'.UAPP_REPO.'/releases/latest';
  $response=wp_remote_get($url,array('timeout'=>12,'redirection'=>3,'headers'=>array('Accept'=>'application/vnd.github+json','User-Agent'=>'UA-Promo-Publisher/'.UAPP_VERSION,'X-GitHub-Api-Version'=>'2022-11-28')));
  if(is_wp_error($response)||200!==(int)wp_remote_retrieve_response_code($response))return is_array($cached)?$cached:null;
  $data=json_decode(wp_remote_retrieve_body($response),true);
  if(!is_array($data)||empty($data['tag_name'])||!empty($data['draft'])||!empty($data['prerelease']))return is_array($cached)?$cached:null;
  $version=ltrim(sanitize_text_field($data['tag_name']),'v');
  if(!preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/',$version))return is_array($cached)?$cached:null;
  $data['clean_version']=$version;
  set_transient(self::CACHE,$data,6*HOUR_IN_SECONDS);
  return $data;
 }
 public static function refresh(){delete_transient(self::CACHE);return self::release(true);}
 private static function update_object(){
  $release=self::release();
  if(!$release||empty($release['clean_version'])||!version_compare($release['clean_version'],UAPP_VERSION,'>'))return false;
  return (object)array(
   'id'=>'github-'.self::PLUGIN,
   'slug'=>self::PLUGIN,
   'plugin'=>plugin_basename(__FILE__),
   'new_version'=>$release['clean_version'],
   'url'=>'https://github.com/'.UAPP_REPO,
   'package'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip',
   'requires'=>'6.0',
   'requires_php'=>'7.4'
  );
 }
 public static function update_uri($result,$plugin_file,$plugin_data,$translations){
  if($plugin_file!==plugin_basename(__FILE__))return $result;
  return self::update_object();
 }
 public static function pre_set_transient($transient){
  if(!is_object($transient)||empty($transient->checked))return $transient;
  $update=self::update_object();
  $file=plugin_basename(__FILE__);
  if($update){if(!isset($transient->response)||!is_array($transient->response))$transient->response=array();$transient->response[$file]=$update;}
  elseif(isset($transient->response[$file]))unset($transient->response[$file]);
  return $transient;
 }
 public static function plugin_information($result,$action,$args){
  if($action!=='plugin_information'||empty($args->slug)||$args->slug!==self::PLUGIN)return $result;
  $release=self::release();
  $version=$release['clean_version']??UAPP_VERSION;
  $body=!empty($release['body'])?wp_kses_post($release['body']):'UA Promo Publisher — campaign and promotion resource management.';
  return (object)array(
   'name'=>'UA Promo Publisher',
   'slug'=>self::PLUGIN,
   'version'=>$version,
   'author'=>'<a href="https://uaserver.pp.ua">UAServer</a>',
   'homepage'=>'https://uaserver.pp.ua/ua-promo-publisher',
   'requires'=>'6.0',
   'requires_php'=>'7.4',
   'download_link'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip',
   'sections'=>array('description'=>'Manage promotion resources, campaigns and publication tracking. Includes UA Project Manager mailing integration.','changelog'=>$body),
   'external'=>true
  );
 }
 public static function action_links($links){
  $url=admin_url('admin.php?page=uapp-settings');
  array_unshift($links,'<a href="'.esc_url($url).'">'.esc_html(UA_Promo_Publisher::t('Налаштування','Settings')).'</a>');
  return $links;
 }
 public static function after_upgrade($upgrader,$options){
  if(!is_array($options)||($options['action']??'')!=='update'||($options['type']??'')!=='plugin')return;
  $plugins=$options['plugins']??array();
  if(in_array(plugin_basename(__FILE__),(array)$plugins,true)){delete_transient(self::CACHE);delete_site_transient('update_plugins');}
 }
 public static function render_panel(){
  $release=self::release();
  $latest=$release['clean_version']??'—';
  $url='https://github.com/'.UAPP_REPO.'/releases';
  echo '<hr><h2>'.esc_html(UA_Promo_Publisher::t('Оновлення плагіна','Plugin updates')).'</h2>';
  echo '<p>'.esc_html(UA_Promo_Publisher::t('Встановлена версія:','Installed version:')).' <strong>'.esc_html(UAPP_VERSION).'</strong> &nbsp; '.esc_html(UA_Promo_Publisher::t('Остання версія GitHub:','Latest GitHub version:')).' <strong>'.esc_html($latest).'</strong></p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check_updates">';
  wp_nonce_field('uapp');
  echo '<button class="button button-secondary">'.esc_html(UA_Promo_Publisher::t('Перевірити оновлення зараз','Check for updates now')).'</button> <a class="button" href="'.esc_url($url).'" target="_blank" rel="noopener">'.esc_html(UA_Promo_Publisher::t('Історія версій','Release history')).'</a></form>';
  echo '<p class="description">'.esc_html(UA_Promo_Publisher::t('Оновлення встановлюються стандартним механізмом WordPress. Налаштування та база даних плагіна зберігаються.','Updates are installed through the standard WordPress updater. Plugin settings and database records are preserved.')).'</p>';
 }
}
UA_Promo_Publisher_Updater::init();
