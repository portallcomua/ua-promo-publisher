<?php
/**
 * Plugin Name: UA Promo Publisher
 * Plugin URI: https://uaserver.pp.ua/ua-promo-publisher
 * Description: Prepare, submit and track listings on directories, classified boards and communities.
 * Version: 1.3.2
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua
 * License: GPL-2.0-or-later
 * Text Domain: ua-promo-publisher
 * Update URI: https://github.com/portallcomua/ua-promo-publisher/
 */
if (!defined('ABSPATH')) exit;

define('UAPP_VERSION', '1.3.2');
define('UAPP_REPO', 'portallcomua/ua-promo-publisher');
// Release 1.3.1 archive includes the current bilingual installation documentation.

final class UA_Promo_Publisher {
    const SCHEMA = '1.3.2';
    const CRON_CHECK = 'uapp_daily_link_check';

    public static function table($name) {
        global $wpdb;
        return $wpdb->prefix . 'uapp_' . $name;
    }

    public static function t($uk, $en) {
        $lang = get_option('uapp_language', 'auto');
        if ($lang === 'auto') $lang = strpos(determine_locale(), 'uk') === 0 ? 'uk' : 'en';
        return $lang === 'en' ? $en : $uk;
    }

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'maybe_upgrade'));
        add_action('admin_init', array(__CLASS__, 'register_payment_service'), 30);
        add_action('admin_post_uapp_save_resource', array(__CLASS__, 'save_resource'));
        add_action('admin_post_uapp_delete_resource', array(__CLASS__, 'delete_resource'));
        add_action('admin_post_uapp_check', array(__CLASS__, 'check'));
        add_action('admin_post_uapp_campaign', array(__CLASS__, 'campaign'));
        add_action('admin_post_uapp_status', array(__CLASS__, 'status'));
        add_action('admin_post_uapp_publish_item', array(__CLASS__, 'publish_item'));
        add_action('admin_post_uapp_settings', array(__CLASS__, 'settings'));
        add_action('admin_post_uapp_check_updates', array(__CLASS__, 'check_updates'));
        add_action(self::CRON_CHECK, array(__CLASS__, 'check_all'));
        add_shortcode('ua_promo_publisher_payment', array(__CLASS__, 'payment_shortcode'));
        if (!wp_next_scheduled(self::CRON_CHECK)) wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_CHECK);
    }

    public static function schema() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $resources = self::table('resources');
        $campaigns = self::table('campaigns');
        $items = self::table('items');

        dbDelta("CREATE TABLE $resources (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            category varchar(30) NOT NULL DEFAULT 'wordpress',
            kind varchar(30) NOT NULL DEFAULT 'directory',
            submit_url text NOT NULL,
            home_url text NULL,
            contact_email varchar(190) NOT NULL DEFAULT '',
            contact_name varchar(190) NOT NULL DEFAULT '',
            instructions text NULL,
            publish_method varchar(20) NOT NULL DEFAULT 'guided',
            api_token text NULL,
            active tinyint(1) NOT NULL DEFAULT 1,
            http_code smallint(5) unsigned NOT NULL DEFAULT 0,
            link_status varchar(20) NOT NULL DEFAULT 'unchecked',
            check_message text NULL,
            last_checked datetime NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY category (category),
            KEY active (active),
            KEY link_status (link_status)
        ) $charset;");

        dbDelta("CREATE TABLE $campaigns (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description longtext NULL,
            target_url text NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset;");

        dbDelta("CREATE TABLE $items (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) unsigned NOT NULL,
            resource_id bigint(20) unsigned NOT NULL,
            status varchar(24) NOT NULL DEFAULT 'needs_action',
            publication_url text NULL,
            moderator_reply text NULL,
            contact_email varchar(190) NOT NULL DEFAULT '',
            publish_message text NULL,
            last_checked datetime NULL,
            published_at datetime NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY campaign_resource (campaign_id,resource_id),
            KEY status (status),
            KEY campaign_id (campaign_id)
        ) $charset;");

        update_option('uapp_schema_version', self::SCHEMA, false);
    }

    public static function activate() {
        self::schema();
        add_option('uapp_language', 'auto');
        add_option('uapp_contact_email', '');
        self::seed();
    }

    public static function maybe_upgrade() {
        if (get_option('uapp_schema_version') !== self::SCHEMA) {
            self::schema();
            self::seed();
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook(self::CRON_CHECK);
    }

    public static function seed() {
        global $wpdb;
        $table = self::table('resources');
        $rows = array(
            array('WordPress.org — Submit a Plugin','wordpress','directory','https://wordpress.org/plugins/developers/add/','https://wordpress.org/plugins/','Official plugin submission; account and review required.'),
            array('WordPress.org — Plugin Support Forum','wordpress','forum','https://wordpress.org/support/forum/plugins/','https://wordpress.org/support/','Relevant support only; no promotional spam.'),
            array('WordPress.org — Requests and Feedback','wordpress','forum','https://wordpress.org/support/forum/requests-and-feedback/','https://wordpress.org/support/','Relevant feedback and requests only.'),
            array('WordPress Developer Handbook','wordpress','directory','https://developer.wordpress.org/plugins/','https://developer.wordpress.org/','Developer and submission documentation.'),
            array('WordPress Stack Exchange','wordpress','community','https://wordpress.stackexchange.com/questions/ask','https://wordpress.stackexchange.com/','Technical Q&A only; follow community rules.'),
            array('WordPress.com Forums','wordpress','forum','https://wordpress.com/forums/','https://wordpress.com/','Check community posting rules.'),
            array('WP Tavern','wordpress','community','https://wptavern.com/','https://wptavern.com/','Community news and discussion; check current rules.'),
            array('Advanced WordPress Community','wordpress','community','https://advancedwordpress.org/','https://advancedwordpress.org/','Developer community; verify current participation options.'),
            array('Joomla Extensions Directory — Submit','joomla','directory','https://extensions.joomla.org/submit-an-extension/','https://extensions.joomla.org/','Official extension submission; review required.'),
            array('Joomla Forum','joomla','forum','https://forum.joomla.org/','https://forum.joomla.org/','Choose relevant forum and follow its rules.'),
            array('Joomla Stack Exchange','joomla','community','https://joomla.stackexchange.com/questions/ask','https://joomla.stackexchange.com/','Technical Q&A only.'),
            array('Joomla Community Portal','joomla','community','https://community.joomla.org/','https://community.joomla.org/','Community resources and groups.'),
            array('SourceForge — Create Project','software','directory','https://sourceforge.net/create/','https://sourceforge.net/','Create a genuine software project listing.'),
            array('AlternativeTo','apps','directory','https://alternativeto.net/','https://alternativeto.net/','Suggest a genuine app alternative.'),
            array('GitHub — New Repository','software','directory','https://github.com/new','https://github.com/','Publish source and project documentation.'),
            array('Product Hunt — Submit Product','apps','directory','https://www.producthunt.com/posts/new','https://www.producthunt.com/','Product launch submission; account and rules apply.'),
            array('Hacker News — Submit','software','community','https://news.ycombinator.com/submit','https://news.ycombinator.com/','Submit useful technical projects; avoid repetitive promotion.'),
            array('Indie Hackers','apps','community','https://www.indiehackers.com/','https://www.indiehackers.com/','Founder community; follow self-promotion rules.'),
            array('Reddit — WordPress','wordpress','community','https://www.reddit.com/r/Wordpress/','https://www.reddit.com/r/Wordpress/','Read subreddit rules before sharing.'),
            array('Reddit — Joomla','joomla','community','https://www.reddit.com/r/joomla/','https://www.reddit.com/r/joomla/','Read subreddit rules before sharing.')
        );
        foreach ($rows as $row) {
            $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE submit_url=%s LIMIT 1", $row[3]));
            if ($exists) continue;
            $wpdb->insert($table, array(
                'title'=>$row[0], 'category'=>$row[1], 'kind'=>$row[2],
                'submit_url'=>$row[3], 'home_url'=>$row[4], 'instructions'=>$row[5],
                'publish_method'=>'guided', 'active'=>1,
                'created_at'=>current_time('mysql'), 'updated_at'=>current_time('mysql')
            ));
        }
    }

    private static function guard() {
        if (!current_user_can('manage_options')) wp_die(esc_html(self::t('Недостатньо прав.','Insufficient permissions.')));
        check_admin_referer('uapp');
    }

    public static function menu() {
        add_menu_page('UA Promo Publisher','Promo Publisher','manage_options','uapp',array(__CLASS__,'dashboard'),'dashicons-megaphone',58);
        add_submenu_page('uapp','Resources','Resources','manage_options','uapp-resources',array(__CLASS__,'resources'));
        add_submenu_page('uapp','Listings and reports','Listings and reports','manage_options','uapp-campaigns',array(__CLASS__,'campaigns'));
        add_submenu_page('uapp','Settings','Settings','manage_options','uapp-settings',array(__CLASS__,'settings_page'));
    }

    private static function header($title) {
        echo '<div class="wrap"><h1>UA Promo Publisher — '.esc_html($title).'</h1>';
        echo '<p><a href="'.esc_url(admin_url('admin.php?page=uapp')).'">'.esc_html(self::t('Огляд','Overview')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-resources')).'">'.esc_html(self::t('Майданчики','Destinations')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-campaigns')).'">'.esc_html(self::t('Оголошення та звіти','Listings and reports')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-settings')).'">'.esc_html(self::t('Налаштування','Settings')).'</a></p>';
        if (!empty($_GET['msg'])) echo '<div class="notice notice-info"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['msg']))).'</p></div>';
    }

    private static function footer() { echo '</div>'; }

    public static function dashboard() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $r=self::table('resources'); $c=self::table('campaigns'); $i=self::table('items');
        $counts=array(
            self::t('Майданчики','Destinations')=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $r"),
            self::t('Оголошення','Listings')=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $c"),
            self::t('Опубліковано','Published')=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status='published'"),
            self::t('На модерації','Pending review')=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status IN ('submitted','pending')"),
            self::t('Потребують дії','Action needed')=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status IN ('needs_action','failed')")
        );
        self::header(self::t('Огляд','Overview'));
        echo '<div style="display:flex;gap:12px;flex-wrap:wrap">';
        foreach($counts as $label=>$value) echo '<div style="background:#fff;padding:18px 22px;border:1px solid #ccd0d4;min-width:130px"><strong style="font-size:26px">'.esc_html($value).'</strong><br>'.esc_html($label).'</div>';
        echo '</div><p>'.esc_html(self::t('Створюйте оголошення та готуйте їх до розміщення на каталогах, дошках оголошень і тематичних спільнотах. Для кожного майданчика налаштовується власний спосіб публікації.','Create listings and prepare them for directories, classified boards and relevant communities. Each destination has its own publishing method.')).'</p>';
        echo '<div class="notice notice-warning inline"><p>'.esc_html(self::t('Автоматична публікація можлива лише на майданчиках із сумісним API. На інших сайтах відкривається форма розміщення з підготовленими даними для копіювання. CAPTCHA, вхід, модерація та правила майданчиків залишаються під контролем самого сайту.','Automatic submission is available only where a compatible API exists. Other sites open their submission page with prepared copy-ready listing details. CAPTCHA, login, moderation and destination rules remain controlled by the destination.')).'</p></div>';
        self::footer();
    }

    public static function resources() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $table=self::table('resources');
        $id=absint($_GET['edit']??0);
        $item=$id?$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$id)):null;
        self::header(self::t('Майданчики для публікації','Publishing destinations'));
        echo '<h2>'.esc_html($item?self::t('Редагувати майданчик','Edit destination'):self::t('Додати майданчик','Add destination')).'</h2>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_save_resource"><input type="hidden" name="id" value="'.esc_attr($id).'">';
        wp_nonce_field('uapp');
        $fields=array(
            'title'=>array(self::t('Назва майданчика','Destination name'),'text'),
            'submit_url'=>array(self::t('Посилання на форму / API розміщення','Submission form / API URL'),'url'),
            'home_url'=>array(self::t('Головна сторінка','Homepage URL'),'url')
        );
        foreach($fields as $field=>$meta){
            $value=$item?$item->$field:'';
            echo '<p><label><strong>'.esc_html($meta[0]).'</strong><br><input class="regular-text" type="'.esc_attr($meta[1]).'" name="'.esc_attr($field).'" value="'.esc_attr($value).'" '.($field==='title'||$field==='submit_url'?'required':'').'></label></p>';
        }
        $method=$item?($item->publish_method?:'guided'):'guided';
        echo '<p><label><strong>'.esc_html(self::t('Спосіб публікації','Publishing method')).'</strong><br><select name="publish_method">';
        echo '<option value="guided" '.selected($method,'guided',false).'>'.esc_html(self::t('Підготовка оголошення та ручне розміщення','Prepare listing and submit manually')).'</option>';
        echo '<option value="api" '.selected($method,'api',false).'>'.esc_html(self::t('API — автоматичне надсилання JSON','API — automatic JSON submission')).'</option></select></label></p>';
        echo '<p class="description">'.esc_html(self::t('API обирайте лише якщо майданчик надає документацію та endpoint для створення оголошень. Універсального API для всіх дошок не існує.','Choose API only when the destination provides documentation and an endpoint for creating listings. There is no universal API for all boards.')).'</p>';
        echo '<p><label><strong>API token ('.esc_html(self::t('необов’язково','optional')).')</strong><br><input class="regular-text" type="password" name="api_token" value="" autocomplete="new-password" placeholder="'.esc_attr($item&&!empty($item->api_token)?self::t('Збережено — залиште порожнім без змін','Saved — leave blank to keep'):self::t('Токен авторизації API','API authorization token')).'"></label></p>';
        $instructions=$item?$item->instructions:'';
        echo '<p><label><strong>'.esc_html(self::t('Інструкція / правила майданчика','Destination instructions / rules')).'</strong><br><textarea class="large-text" rows="3" name="instructions">'.esc_textarea($instructions).'</textarea></label></p>';
        $category=$item?$item->category:'wordpress';
        echo '<p><label>'.esc_html(self::t('Категорія','Category')).' <select name="category">';
        foreach(array('wordpress'=>'WordPress','joomla'=>'Joomla','software'=>self::t('Програми','Software'),'apps'=>self::t('Додатки','Apps'),'classifieds'=>self::t('Дошки оголошень','Classifieds'),'other'=>self::t('Інше','Other')) as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($category,$key,false).'>'.esc_html($label).'</option>';
        echo '</select></label> ';
        $kind=$item?$item->kind:'directory';
        echo '<label>'.esc_html(self::t('Тип','Type')).' <select name="kind">';
        foreach(array('directory'=>self::t('Каталог','Directory'),'classifieds'=>self::t('Дошка оголошень','Classified board'),'forum'=>self::t('Форум','Forum'),'community'=>self::t('Спільнота','Community'),'marketplace'=>'Marketplace','other'=>self::t('Інше','Other')) as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($kind,$key,false).'>'.esc_html($label).'</option>';
        echo '</select></label></p><p><button class="button button-primary">'.esc_html(self::t('Зберегти майданчик','Save destination')).'</button></p></form>';

        echo '<hr><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check"><input type="hidden" name="all" value="1">';
        wp_nonce_field('uapp');
        echo '<button class="button">'.esc_html(self::t('Перевірити всі активні посилання','Check all active links')).'</button></form>';
        $rows=$wpdb->get_results("SELECT * FROM $table ORDER BY category,title");
        echo '<table class="widefat striped" style="margin-top:15px"><thead><tr><th>'.esc_html(self::t('Майданчик','Destination')).'</th><th>'.esc_html(self::t('Метод','Method')).'</th><th>URL</th><th>'.esc_html(self::t('Перевірка','Check')).'</th><th>'.esc_html(self::t('Дії','Actions')).'</th></tr></thead><tbody>';
        foreach($rows as $row){
            $check=wp_nonce_url(admin_url('admin-post.php?action=uapp_check&id='.$row->id),'uapp');
            $del=wp_nonce_url(admin_url('admin-post.php?action=uapp_delete_resource&id='.$row->id),'uapp');
            $ok=$row->link_status==='ok';
            $label=$ok?self::t('Доступне','Available'):($row->link_status==='restricted'?self::t('Обмежено','Restricted'):($row->link_status==='error'?self::t('Помилка','Error'):self::t('Не перевірено','Not checked')));
            echo '<tr><td><strong>'.esc_html($row->title).'</strong><br><small>'.esc_html($row->category).' / '.esc_html($row->kind).'</small></td>';
            echo '<td>'.esc_html($row->publish_method==='api'?'API':self::t('Ручне','Guided')).'</td>';
            echo '<td><a href="'.esc_url($row->submit_url).'" target="_blank" rel="noopener noreferrer">'.esc_html($row->submit_url).'</a></td>';
            echo '<td><strong style="color:'.($ok?'#16803c':'#b32d2e').'">'.esc_html($label).'</strong> '.($row->http_code?'HTTP '.esc_html($row->http_code):'').'<br><small>'.esc_html($row->check_message?:'').'</small><br><small>'.esc_html($row->last_checked?:'').'</small></td>';
            echo '<td><a class="button button-small" href="'.esc_url(add_query_arg('edit',$row->id,admin_url('admin.php?page=uapp-resources'))).'">'.esc_html(self::t('Редагувати','Edit')).'</a> <a class="button button-small" href="'.esc_url($check).'">'.esc_html(self::t('Перевірити','Check')).'</a> <a class="button button-small" href="'.esc_url($del).'" onclick="return confirm('.esc_attr(wp_json_encode(self::t('Видалити майданчик?','Delete destination?'))).')">'.esc_html(self::t('Видалити','Delete')).'</a></td></tr>';
        }
        if(!$rows) echo '<tr><td colspan="5">'.esc_html(self::t('Майданчиків ще немає.','No destinations yet.')).'</td></tr>';
        echo '</tbody></table>';
        self::footer();
    }

    public static function save_resource() {
        self::guard();
        global $wpdb;
        $table=self::table('resources');
        $id=absint($_POST['id']??0);
        $title=sanitize_text_field(wp_unslash($_POST['title']??''));
        $url=esc_url_raw(wp_unslash($_POST['submit_url']??''));
        if(!$title||!wp_http_validate_url($url)) self::redirect('uapp-resources',self::t('Перевірте назву та URL майданчика.','Check destination name and URL.'));
        $method=sanitize_key($_POST['publish_method']??'guided');
        if(!in_array($method,array('guided','api'),true)) $method='guided';
        $data=array(
            'title'=>$title,'submit_url'=>$url,'home_url'=>esc_url_raw(wp_unslash($_POST['home_url']??'')),
            'publish_method'=>$method,'instructions'=>sanitize_textarea_field(wp_unslash($_POST['instructions']??'')),
            'category'=>sanitize_key($_POST['category']??'other'),'kind'=>sanitize_key($_POST['kind']??'other'),
            'updated_at'=>current_time('mysql')
        );
        $token=sanitize_text_field(wp_unslash($_POST['api_token']??''));
        if($token!=='') $data['api_token']=$token;
        if($id) $wpdb->update($table,$data,array('id'=>$id)); else {$data['created_at']=current_time('mysql');$wpdb->insert($table,$data);}
        self::redirect('uapp-resources',self::t('Майданчик збережено.','Destination saved.'));
    }

    public static function delete_resource() {
        self::guard();
        global $wpdb;
        $id=absint($_GET['id']??0);
        $wpdb->delete(self::table('resources'),array('id'=>$id));
        self::redirect('uapp-resources',self::t('Майданчик видалено.','Destination deleted.'));
    }

    public static function check() {
        self::guard();
        global $wpdb;
        $table=self::table('resources');
        $id=absint($_GET['id']??$_POST['id']??0);
        if($id) self::check_one($id);
        elseif(!empty($_POST['all'])) self::check_all();
        self::redirect('uapp-resources',self::t('Перевірку посилань завершено.','Link check completed.'));
    }

    public static function check_all() {
        global $wpdb;
        $ids=$wpdb->get_col("SELECT id FROM ".self::table('resources')." WHERE active=1 ORDER BY id");
        foreach((array)$ids as $id) self::check_one((int)$id);
    }

    private static function check_one($id) {
        global $wpdb;
        $table=self::table('resources');
        $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$id));
        if(!$row) return;
        $url=wp_http_validate_url($row->submit_url);
        if(!$url){$code=0;$status='invalid';$message=self::t('Некоректний URL','Invalid URL');}
        else{
            $response=wp_safe_remote_head($url,array('timeout'=>12,'redirection'=>3,'user-agent'=>'UA Promo Publisher/'.UAPP_VERSION));
            if(is_wp_error($response)||in_array((int)wp_remote_retrieve_response_code($response),array(0,403,405,501),true)){
                $response=wp_safe_remote_get($url,array('timeout'=>12,'redirection'=>3,'user-agent'=>'UA Promo Publisher/'.UAPP_VERSION,'limit_response_size'=>2048));
            }
            if(is_wp_error($response)){$code=0;$status='error';$message=$response->get_error_message();}
            else{
                $code=(int)wp_remote_retrieve_response_code($response);
                if($code>=200&&$code<400){$status='ok';$message=self::t('Сервер відповідає. Це не підтверджує можливість публікації.','Server responds. This does not confirm posting access.');}
                elseif($code===401||$code===403||$code===429){$status='restricted';$message=self::t('Доступ обмежений або потрібна авторизація.','Access restricted or authentication required.');}
                else{$status='error';$message=self::t('Сервер повернув помилку HTTP ','Server returned HTTP ').$code;}
            }
        }
        $wpdb->update($table,array('http_code'=>$code,'link_status'=>$status,'check_message'=>$message,'last_checked'=>current_time('mysql'),'updated_at'=>current_time('mysql')),array('id'=>$id));
    }

    public static function campaign() {
        self::guard();
        global $wpdb;
        $title=sanitize_text_field(wp_unslash($_POST['title']??''));
        $description=sanitize_textarea_field(wp_unslash($_POST['description']??''));
        $url=esc_url_raw(wp_unslash($_POST['target_url']??''));
        if(!$title||!$description) self::redirect('uapp-campaigns',self::t('Вкажіть назву та опис оголошення.','Enter a listing title and description.'));
        if($url&&!wp_http_validate_url($url)) self::redirect('uapp-campaigns',self::t('Некоректне посилання оголошення.','Invalid listing URL.'));
        $campaigns=self::table('campaigns');$items=self::table('items');$resources=self::table('resources');
        $now=current_time('mysql');
        $wpdb->insert($campaigns,array('title'=>$title,'description'=>$description,'target_url'=>$url,'created_at'=>$now,'updated_at'=>$now));
        $cid=(int)$wpdb->insert_id;
        $email=sanitize_email(get_option('uapp_contact_email',''));
        $ids=array_map('absint',(array)($_POST['ids']??array()));
        foreach(array_unique($ids) as $rid){
            if(!$rid) continue;
            $exists=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $resources WHERE id=%d AND active=1",$rid));
            if(!$exists) continue;
            $wpdb->insert($items,array('campaign_id'=>$cid,'resource_id'=>$rid,'status'=>'needs_action','contact_email'=>$email,'created_at'=>$now,'updated_at'=>$now));
        }
        self::redirect('uapp-campaigns',self::t('Оголошення створено. Відкрийте кожен майданчик для розміщення.','Listing created. Open each destination to submit it.'));
    }

    public static function publish_item() {
        self::guard();
        global $wpdb;
        $id=absint($_POST['item_id']??0);
        $items=self::table('items');$campaigns=self::table('campaigns');$resources=self::table('resources');
        $row=$wpdb->get_row($wpdb->prepare("SELECT i.*,c.title,c.description,c.target_url,r.title AS resource_title,r.submit_url,r.publish_method,r.api_token FROM $items i JOIN $campaigns c ON c.id=i.campaign_id JOIN $resources r ON r.id=i.resource_id WHERE i.id=%d",$id));
        if(!$row||$row->publish_method!=='api') self::redirect('uapp-campaigns',self::t('Цей майданчик не налаштований для API.','This destination is not configured for API.'));
        $payload=array('title'=>$row->title,'description'=>$row->description,'url'=>$row->target_url,'contact_email'=>$row->contact_email,'site_name'=>get_bloginfo('name'));
        $headers=array('Content-Type'=>'application/json; charset=utf-8','Accept'=>'application/json','User-Agent'=>'UA Promo Publisher/'.UAPP_VERSION);
        if(!empty($row->api_token)) $headers['Authorization']='Bearer '.$row->api_token;
        $response=wp_safe_remote_post($row->submit_url,array('timeout'=>25,'redirection'=>0,'headers'=>$headers,'body'=>wp_json_encode($payload),'data_format'=>'body'));
        $now=current_time('mysql');
        if(is_wp_error($response)){
            $wpdb->update($items,array('status'=>'failed','publish_message'=>$response->get_error_message(),'moderator_reply'=>$response->get_error_message(),'updated_at'=>$now),array('id'=>$id));
        }else{
            $code=(int)wp_remote_retrieve_response_code($response);
            $body=wp_strip_all_tags(wp_remote_retrieve_body($response));
            $body=function_exists('mb_substr')?mb_substr($body,0,1500):substr($body,0,1500);
            if($code>=200&&$code<300){
                $message=self::t('API прийняв запит. Публікацію ще потрібно підтвердити на майданчику.','API accepted the request. Publication still needs confirmation at the destination.');
                $wpdb->update($items,array('status'=>'submitted','publish_message'=>$message.' HTTP '.$code.' '.$body,'moderator_reply'=>$message,'updated_at'=>$now),array('id'=>$id));
            }else{
                $message='HTTP '.$code.' '.$body;
                $wpdb->update($items,array('status'=>'failed','publish_message'=>$message,'moderator_reply'=>$message,'updated_at'=>$now),array('id'=>$id));
            }
        }
        self::redirect('uapp-campaigns',self::t('Запит оброблено. Перевірте фактичний статус на майданчику.','Request processed. Verify the actual status at the destination.'));
    }

    public static function status() {
        self::guard();
        global $wpdb;
        $id=absint($_POST['id']??0);
        $allowed=array('needs_action','submitted','pending','published','rejected','failed');
        $status=sanitize_key($_POST['status']??'needs_action');
        if(!in_array($status,$allowed,true)) $status='needs_action';
        $url=esc_url_raw(wp_unslash($_POST['url']??''));
        $reply=sanitize_textarea_field(wp_unslash($_POST['reply']??''));
        $data=array('status'=>$status,'moderator_reply'=>$reply,'updated_at'=>current_time('mysql'));
        if($url!=='') $data['publication_url']=$url;
        if($status==='published') $data['published_at']=current_time('mysql');
        $wpdb->update(self::table('items'),$data,array('id'=>$id));
        self::redirect('uapp-campaigns',self::t('Звіт оновлено.','Report updated.'));
    }

    public static function campaigns() {
        if(!current_user_can('manage_options')) return;
        global $wpdb;
        $resources=self::table('resources');$campaigns=self::table('campaigns');$items=self::table('items');
        self::header(self::t('Оголошення та звіти','Listings and reports'));
        echo '<h2>'.esc_html(self::t('Створити оголошення','Create a listing')).'</h2>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_campaign">';
        wp_nonce_field('uapp');
        echo '<p><label><strong>'.esc_html(self::t('Заголовок','Title')).'</strong><br><input class="large-text" required name="title"></label></p>';
        echo '<p><label><strong>'.esc_html(self::t('Опис оголошення','Listing description')).'</strong><br><textarea class="large-text" rows="7" required name="description"></textarea></label></p>';
        echo '<p><label><strong>'.esc_html(self::t('Посилання на сайт / продукт','Website / product URL')).'</strong><br><input class="large-text" type="url" name="target_url" placeholder="https://..."></label></p>';
        echo '<h3>'.esc_html(self::t('Виберіть майданчики','Select destinations')).'</h3>';
        $rows=$wpdb->get_results("SELECT id,title,category,kind,publish_method,link_status FROM $resources WHERE active=1 ORDER BY category,title");
        foreach($rows as $r){
            echo '<label style="display:block;padding:7px;border-bottom:1px solid #eee"><input type="checkbox" name="ids[]" value="'.esc_attr($r->id).'"> <strong>'.esc_html($r->title).'</strong> <small>'.esc_html($r->category).' · '.esc_html($r->kind).' · '.($r->publish_method==='api'?'API':self::t('ручне розміщення','guided submission')).' · '.esc_html($r->link_status).'</small></label>';
        }
        echo '<p><button class="button button-primary">'.esc_html(self::t('Створити оголошення','Create listing')).'</button></p></form><hr><h2>'.esc_html(self::t('Історія та звіти','History and reports')).'</h2>';
        foreach($wpdb->get_results("SELECT * FROM $campaigns ORDER BY id DESC LIMIT 50") as $campaign){
            $list=$wpdb->get_results($wpdb->prepare("SELECT i.*,r.title AS resource_title,r.submit_url,r.publish_method,r.instructions FROM $items i LEFT JOIN $resources r ON r.id=i.resource_id WHERE i.campaign_id=%d ORDER BY i.id",$campaign->id));
            $labels=array('needs_action'=>self::t('Потрібна дія','Action required'),'submitted'=>self::t('Запит надіслано','Submitted'),'pending'=>self::t('На модерації','Pending review'),'published'=>self::t('Опубліковано','Published'),'rejected'=>self::t('Відхилено','Rejected'),'failed'=>self::t('Помилка','Failed'));
            echo '<section style="background:#fff;border:1px solid #ccd0d4;padding:16px;margin:16px 0"><h3>'.esc_html($campaign->title).'</h3><p>'.nl2br(esc_html($campaign->description)).'</p>';
            if($campaign->target_url) echo '<p><a href="'.esc_url($campaign->target_url).'" target="_blank" rel="noopener">'.esc_html($campaign->target_url).'</a></p>';
            echo '<table class="widefat striped"><thead><tr><th>'.esc_html(self::t('Майданчик','Destination')).'</th><th>'.esc_html(self::t('Контактний email','Contact email')).'</th><th>'.esc_html(self::t('Статус','Status')).'</th><th>'.esc_html(self::t('Дія / результат','Action / result')).'</th><th>'.esc_html(self::t('Оновити звіт','Update report')).'</th></tr></thead><tbody>';
            foreach($list as $row){
                echo '<tr><td><strong>'.esc_html($row->resource_title?:self::t('Майданчик видалено','Destination deleted')).'</strong><br><a href="'.esc_url($row->submit_url).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::t('Відкрити майданчик','Open destination')).'</a>';
                if($row->instructions) echo '<br><small>'.esc_html($row->instructions).'</small>';
                echo '</td><td>'.($row->contact_email?'<a href="mailto:'.esc_attr($row->contact_email).'">'.esc_html($row->contact_email).'</a>':'—').'</td>';
                echo '<td><strong>'.esc_html($labels[$row->status]??$row->status).'</strong>'.($row->publish_message?'<br><small>'.esc_html($row->publish_message).'</small>':'').'</td><td>';
                if($row->publish_method==='api'){
                    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_publish_item"><input type="hidden" name="item_id" value="'.esc_attr($row->id).'">';
                    wp_nonce_field('uapp');
                    echo '<button class="button button-primary">'.esc_html(self::t('Надіслати через API','Submit via API')).'</button></form>';
                }else{
                    $prepared=$campaign->title."\n\n".$campaign->description.($campaign->target_url?"\n\n".$campaign->target_url:'').($row->contact_email?"\n\n".self::t('Контактний email:','Contact email:')." ".$row->contact_email:'');
                    echo '<textarea readonly rows="5" style="width:100%" id="uapp-copy-'.esc_attr($row->id).'">'.esc_textarea($prepared).'</textarea><button type="button" class="button" onclick="var e=document.getElementById(\'uapp-copy-'.esc_attr($row->id).'\');e.focus();e.select();try{document.execCommand(\'copy\');this.textContent='.esc_attr(wp_json_encode(self::t('Скопійовано','Copied'))).';}catch(x){}">'.esc_html(self::t('Копіювати оголошення','Copy listing')).'</button>';
                }
                echo '</td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_status"><input type="hidden" name="id" value="'.esc_attr($row->id).'">';
                wp_nonce_field('uapp');
                echo '<select name="status">';
                foreach($labels as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($row->status,$key,false).'>'.esc_html($label).'</option>';
                echo '</select><br><input type="url" name="url" placeholder="URL опублікованого оголошення" value="'.esc_attr($row->publication_url).'" style="width:100%;margin:4px 0">';
                echo '<input type="text" name="reply" placeholder="'.esc_attr(self::t('Примітка / відповідь модератора','Note / moderator response')).'" value="'.esc_attr($row->moderator_reply).'" style="width:100%;margin:4px 0"><button class="button button-small">'.esc_html(self::t('Зберегти','Save')).'</button></form></td></tr>';
            }
            if(!$list) echo '<tr><td colspan="5">'.esc_html(self::t('Для цього оголошення не вибрано майданчиків.','No destinations selected for this listing.')).'</td></tr>';
            echo '</tbody></table><p class="description">'.esc_html(self::t('Статус «Запит надіслано» означає лише прийняття запиту API. Позначайте «Опубліковано» тільки після перевірки реальної сторінки оголошення.','Submitted means the API accepted the request only. Mark Published only after verifying the actual listing page.')).'</p></section>';
        }
        self::footer();
    }

    public static function settings_page() {
        self::header(self::t('Налаштування','Settings'));
        echo '<h2>'.esc_html(self::t('Контактні дані автора оголошень','Listing author contact details')).'</h2>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_settings">';
        wp_nonce_field('uapp');
        echo '<p><label><strong>'.esc_html(self::t('Контактний email для оголошень','Contact email for listings')).'</strong><br><input class="regular-text" type="email" name="contact_email" value="'.esc_attr(get_option('uapp_contact_email','')).'" placeholder="'.esc_attr(self::t('Введіть ваш email','Enter your email')).'"></label></p>';
        echo '<p class="description">'.esc_html(self::t('Поле порожнє за замовчуванням. Вкажіть власну адресу — вона буде додаватися до нових оголошень там, де майданчик підтримує контактний email. Це не email-розсилка.','This field is blank by default. Enter your own address; it will be added to new listings where the destination supports a contact email. This is not an email campaign.')).'</p>';
        echo '<p>'.esc_html(self::t('Мова інтерфейсу','Interface language')).' <select name="language">';
        foreach(array('auto'=>self::t('Автоматично','Automatic'),'uk'=>'Українська','en'=>'English') as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected(get_option('uapp_language','auto'),$key,false).'>'.esc_html($label).'</option>';
        echo '</select></p><button class="button button-primary">'.esc_html(self::t('Зберегти налаштування','Save settings')).'</button></form>';
        self::payment_panel();
        echo '<h2>Shortcode</h2><p><code>[ua_promo_publisher_payment]</code></p>';
        UA_Promo_Publisher_Updater::render_panel();
        self::footer();
    }

    public static function settings() {
        self::guard();
        $email=sanitize_email(wp_unslash($_POST['contact_email']??''));
        if(!empty($_POST['contact_email'])&&!is_email($email)) self::redirect('uapp-settings',self::t('Вкажіть коректний email.','Enter a valid email.'));
        update_option('uapp_contact_email',$email);
        $lang=sanitize_key($_POST['language']??'auto');
        if(!in_array($lang,array('auto','uk','en'),true)) $lang='auto';
        update_option('uapp_language',$lang);
        self::redirect('uapp-settings',self::t('Налаштування збережено.','Settings saved.'));
    }

    public static function check_updates() {
        self::guard();
        UA_Promo_Publisher_Updater::refresh();
        if(function_exists('wp_update_plugins')) wp_update_plugins();
        self::redirect('uapp-settings',self::t('Перевірку оновлень виконано.','Update check completed.'));
    }

    private static function redirect($page,$message) {
        wp_safe_redirect(add_query_arg('msg',rawurlencode($message),admin_url('admin.php?page='.$page)));
        exit;
    }

    public static function register_payment_service() {
        if(!current_user_can('manage_options')||!class_exists('UAPM\\PayBox\\UPB_Services')) return;
        $class='UAPM\\PayBox\\UPB_Services';
        if(!$class::by_slug('ua-promo-publisher')) $class::register('ua-promo-publisher','UA Promo Publisher',array('service_type'=>'license','description'=>'UA Promo Publisher PRO — listing publication and tracking.','enabled'=>1));
    }

    private static function payment_service() {
        if(!class_exists('\\UAPM\\PayBox\\UPB_Services')) return null;
        $class='\\UAPM\\PayBox\\UPB_Services';
        $service=$class::by_slug('ua-promo-publisher');
        return $service?:null;
    }

    public static function payment_panel() {
        $service=self::payment_service();
        if(!$service){echo '<h2>'.esc_html(self::t('Оплата через UA Project Manager','Payments via UA Project Manager')).'</h2><p>'.esc_html(self::t('Для підключення оплати активуйте UA Project Manager.','Activate UA Project Manager to connect payments.')).'</p>';return;}
        $id=absint($service['id']??0);
        $manage=$id?admin_url('admin.php?page=uapm-paybox-services&action=edit&id='.$id):admin_url('admin.php?page=uapm-paybox-services');
        echo '<h2>'.esc_html(self::t('Оплата через Freemius / UA Project Manager','Payments via Freemius / UA Project Manager')).'</h2><p>'.esc_html(self::t('Product ID, Plan ID, Checkout URL та секретний ключ налаштовуються тільки в центральному Pay Box.','Product ID, Plan ID, Checkout URL and secret key are configured only in the central Pay Box.')).'</p><p><a class="button" href="'.esc_url($manage).'">'.esc_html(self::t('Відкрити налаштування оплати','Open payment settings')).'</a></p>';
    }

    public static function payment_shortcode() {
        $service=self::payment_service();
        if(!$service||empty($service['enabled'])||empty($service['freemius_product_id'])||empty($service['freemius_plan_id'])||empty($service['freemius_secret_key'])||!class_exists('\\UAPM\\PayBox\\UPB_Freemius')) return '';
        $class='\\UAPM\\PayBox\\UPB_Freemius';$url=$class::checkout_url($service);
        return $url?'<a href="'.esc_url($url).'" target="_blank" rel="nofollow sponsored noopener" class="button">'.esc_html(self::t('Придбати Pro','Get Pro')).'</a>':'';
    }
}

register_activation_hook(__FILE__,array('UA_Promo_Publisher','activate'));
register_deactivation_hook(__FILE__,array('UA_Promo_Publisher','deactivate'));
add_action('plugins_loaded',array('UA_Promo_Publisher','init'));

final class UA_Promo_Publisher_Updater {
    const CACHE='uapp_release_metadata_v4';
    const SLUG='ua-promo-publisher';

    public static function init() {
        add_filter('update_plugins_github.com',array(__CLASS__,'update_uri'),10,4);
        add_filter('pre_set_site_transient_update_plugins',array(__CLASS__,'pre_set_transient'));
        add_filter('plugins_api',array(__CLASS__,'plugin_information'),20,3);
        add_filter('plugin_action_links_'.plugin_basename(__FILE__),array(__CLASS__,'action_links'));
        add_action('upgrader_process_complete',array(__CLASS__,'after_upgrade'),10,2);
    }

    public static function release($force=false) {
        $cached=get_transient(self::CACHE);
        if(!$force&&is_array($cached)&&!empty($cached['clean_version'])) return $cached;
        $response=wp_remote_get('https://api.github.com/repos/'.UAPP_REPO.'/releases/latest',array('timeout'=>15,'redirection'=>3,'headers'=>array('Accept'=>'application/vnd.github+json','User-Agent'=>'UA-Promo-Publisher/'.UAPP_VERSION,'X-GitHub-Api-Version'=>'2022-11-28')));
        if(is_wp_error($response)||(int)wp_remote_retrieve_response_code($response)!==200) return is_array($cached)?$cached:null;
        $data=json_decode(wp_remote_retrieve_body($response),true);
        if(!is_array($data)||empty($data['tag_name'])||!empty($data['draft'])||!empty($data['prerelease'])) return is_array($cached)?$cached:null;
        $version=ltrim(sanitize_text_field($data['tag_name']),'v');
        if(!preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/',$version)) return is_array($cached)?$cached:null;
        $data['clean_version']=$version;set_transient(self::CACHE,$data,6*HOUR_IN_SECONDS);return $data;
    }

    public static function refresh(){delete_transient(self::CACHE);return self::release(true);}

    private static function update_object() {
        $release=self::release();
        if(!$release||empty($release['clean_version'])||!version_compare($release['clean_version'],UAPP_VERSION,'>')) return false;
        return (object)array('id'=>'github-'.self::SLUG,'slug'=>self::SLUG,'plugin'=>plugin_basename(__FILE__),'new_version'=>$release['clean_version'],'url'=>'https://github.com/'.UAPP_REPO,'package'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip','requires'=>'6.0','requires_php'=>'7.4');
    }

    public static function update_uri($result,$plugin_file,$plugin_data,$translations){return $plugin_file===plugin_basename(__FILE__)?self::update_object():$result;}

    public static function pre_set_transient($transient) {
        if(!is_object($transient)||empty($transient->checked)) return $transient;
        $file=plugin_basename(__FILE__);$update=self::update_object();
        if($update){if(!isset($transient->response)||!is_array($transient->response))$transient->response=array();$transient->response[$file]=$update;}
        elseif(isset($transient->response[$file]))unset($transient->response[$file]);
        return $transient;
    }

    public static function plugin_information($result,$action,$args) {
        if($action!=='plugin_information'||empty($args->slug)||$args->slug!==self::SLUG)return $result;
        $release=self::release();
        return (object)array('name'=>'UA Promo Publisher','slug'=>self::SLUG,'version'=>$release['clean_version']??UAPP_VERSION,'author'=>'<a href="https://uaserver.pp.ua">UAServer</a>','homepage'=>'https://uaserver.pp.ua/ua-promo-publisher','requires'=>'6.0','requires_php'=>'7.4','download_link'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip','sections'=>array('description'=>'Prepare, submit and track listings on directories, classified boards and communities.','changelog'=>!empty($release['body'])?wp_kses_post($release['body']):'See GitHub Releases.'),'external'=>true);
    }

    public static function action_links($links) {
        array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page=uapp-settings')).'">'.esc_html(UA_Promo_Publisher::t('Налаштування','Settings')).'</a>');
        return $links;
    }

    public static function after_upgrade($upgrader,$options) {
        if(!is_array($options)||($options['action']??'')!=='update'||($options['type']??'')!=='plugin')return;
        if(in_array(plugin_basename(__FILE__),(array)($options['plugins']??array()),true)){delete_transient(self::CACHE);delete_site_transient('update_plugins');}
    }

    public static function render_panel() {
        $release=self::release();$latest=$release['clean_version']??'—';
        echo '<hr><h2>'.esc_html(UA_Promo_Publisher::t('Оновлення плагіна','Plugin updates')).'</h2><p>'.esc_html(UA_Promo_Publisher::t('Встановлена версія:','Installed version:')).' <strong>'.esc_html(UAPP_VERSION).'</strong> · '.esc_html(UA_Promo_Publisher::t('Остання версія GitHub:','Latest GitHub version:')).' <strong>'.esc_html($latest).'</strong></p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check_updates">';
        wp_nonce_field('uapp');
        echo '<button class="button button-secondary">'.esc_html(UA_Promo_Publisher::t('Перевірити оновлення зараз','Check for updates now')).'</button> <a class="button" href="https://github.com/'.esc_attr(UAPP_REPO).'/releases" target="_blank" rel="noopener">'.esc_html(UA_Promo_Publisher::t('Історія версій','Release history')).'</a></form><p class="description">'.esc_html(UA_Promo_Publisher::t('Оновлення встановлюються через WordPress. Дані майданчиків та оголошень зберігаються.','Updates install through WordPress. Destination and listing data are preserved.')).'</p>';
    }
}
UA_Promo_Publisher_Updater::init();
