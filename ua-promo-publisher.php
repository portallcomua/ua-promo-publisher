<?php
/**
 * Plugin Name: UA Promo Publisher
 * Plugin URI: https://uaserver.pp.ua/ua-promo-publisher
 * Description: Promotion resources, link diagnostics, controlled outreach and publication reports.
 * Version: 1.2.0
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua
 * License: GPL-2.0-or-later
 * Text Domain: ua-promo-publisher
 * Update URI: https://github.com/portallcomua/ua-promo-publisher/
 */
if (!defined('ABSPATH')) exit;

define('UAPP_VERSION', '1.2.0');
define('UAPP_REPO', 'portallcomua/ua-promo-publisher');

final class UA_Promo_Publisher {
    const SCHEMA = '1.2.0';
    const CRON_CHECK = 'uapp_daily_link_check';
    const CRON_MAIL = 'uapp_send_mail_batch';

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
        add_action('admin_post_uapp_send_campaign', array(__CLASS__, 'send_campaign'));
        add_action('admin_post_uapp_retry_campaign', array(__CLASS__, 'retry_campaign'));
        add_action('admin_post_uapp_settings', array(__CLASS__, 'settings'));
        add_action('admin_post_uapp_check_updates', array(__CLASS__, 'check_updates'));
        add_action(self::CRON_CHECK, array(__CLASS__, 'check_all'));
        add_action(self::CRON_MAIL, array(__CLASS__, 'send_batch'), 10, 1);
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
            kind varchar(30) NOT NULL DEFAULT 'forum',
            submit_url text NOT NULL,
            home_url text NULL,
            contact_email varchar(190) NOT NULL DEFAULT '',
            contact_name varchar(190) NOT NULL DEFAULT '',
            instructions text NULL,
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
            mail_subject varchar(255) NOT NULL DEFAULT '',
            mail_message longtext NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset;");

        dbDelta("CREATE TABLE $items (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) unsigned NOT NULL,
            resource_id bigint(20) unsigned NOT NULL,
            status varchar(24) NOT NULL DEFAULT 'queued',
            publication_url text NULL,
            moderator_reply text NULL,
            contact_email varchar(190) NOT NULL DEFAULT '',
            mail_status varchar(20) NOT NULL DEFAULT 'not_sent',
            mail_error text NULL,
            sent_at datetime NULL,
            last_checked datetime NULL,
            published_at datetime NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY campaign_resource (campaign_id,resource_id),
            KEY status (status),
            KEY mail_status (mail_status),
            KEY campaign_id (campaign_id)
        ) $charset;");

        update_option('uapp_schema_version', self::SCHEMA, false);
    }

    public static function activate() {
        self::schema();
        add_option('uapp_language', 'auto');
        self::seed();
    }

    public static function maybe_upgrade() {
        if (get_option('uapp_schema_version') !== self::SCHEMA) self::schema();
    }

    public static function deactivate() {
        wp_clear_scheduled_hook(self::CRON_CHECK);
        wp_clear_scheduled_hook(self::CRON_MAIL);
    }

    public static function seed() {
        global $wpdb;
        $table = self::table('resources');
        if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $table")) return;
        $rows = array(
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
        );
        foreach ($rows as $row) {
            $wpdb->insert($table, array(
                'title' => $row[0], 'category' => $row[1], 'kind' => $row[2],
                'submit_url' => $row[3], 'home_url' => $row[4], 'instructions' => $row[5],
                'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')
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
        add_submenu_page('uapp','Campaigns and reports','Campaigns and reports','manage_options','uapp-campaigns',array(__CLASS__,'campaigns'));
        add_submenu_page('uapp','Settings','Settings','manage_options','uapp-settings',array(__CLASS__,'settings_page'));
    }

    private static function header($title) {
        echo '<div class="wrap"><h1>UA Promo Publisher — '.esc_html($title).'</h1>';
        echo '<p><a href="'.esc_url(admin_url('admin.php?page=uapp')).'">'.esc_html(self::t('Огляд','Overview')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-resources')).'">'.esc_html(self::t('Ресурси','Resources')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-campaigns')).'">'.esc_html(self::t('Кампанії та звіти','Campaigns and reports')).'</a> | ';
        echo '<a href="'.esc_url(admin_url('admin.php?page=uapp-settings')).'">'.esc_html(self::t('Налаштування','Settings')).'</a></p>';
        if (!empty($_GET['msg'])) echo '<div class="notice notice-info"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['msg']))).'</p></div>';
    }

    private static function footer() { echo '</div>'; }

    public static function dashboard() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $r = self::table('resources'); $c = self::table('campaigns'); $i = self::table('items');
        $counts = array(
            self::t('Ресурси','Resources') => (int)$wpdb->get_var("SELECT COUNT(*) FROM $r"),
            self::t('Кампанії','Campaigns') => (int)$wpdb->get_var("SELECT COUNT(*) FROM $c"),
            self::t('Розміщено','Published') => (int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status='published'"),
            self::t('Відхилено','Rejected') => (int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE status='rejected'"),
            self::t('Листів надіслано','Emails sent') => (int)$wpdb->get_var("SELECT COUNT(*) FROM $i WHERE mail_status='sent'")
        );
        self::header(self::t('Огляд','Overview'));
        echo '<div style="display:flex;gap:12px;flex-wrap:wrap">';
        foreach ($counts as $label => $value) echo '<div style="background:#fff;padding:18px 22px;border:1px solid #ccd0d4;min-width:115px"><strong style="font-size:26px">'.esc_html($value).'</strong><br>'.esc_html($label).'</div>';
        echo '</div><p>'.esc_html(self::t('Перевіряйте доступність ресурсів, створюйте кампанії, надсилайте персональні листи контактам і ведіть окремий облік фактичних публікацій.','Check resource availability, create campaigns, send individual emails to contacts and track actual publications separately.')).'</p>';
        self::footer();
    }

    public static function resources() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $table = self::table('resources');
        $id = absint($_GET['edit'] ?? 0);
        $item = $id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id)) : null;
        self::header(self::t('Ресурси','Resources'));
        echo '<h2>'.esc_html($item ? self::t('Редагувати ресурс','Edit resource') : self::t('Додати ресурс','Add resource')).'</h2>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_save_resource"><input type="hidden" name="id" value="'.esc_attr($id).'">';
        wp_nonce_field('uapp');
        $fields = array(
            'title' => array(self::t('Назва','Name'),'text'),
            'submit_url' => array(self::t('Посилання для розміщення','Submission URL'),'url'),
            'home_url' => array(self::t('Головна сторінка','Homepage URL'),'url'),
            'contact_email' => array(self::t('Email контакту ресурсу','Resource contact email'),'email'),
            'contact_name' => array(self::t('Ім’я контакту (необов’язково)','Contact name (optional)'),'text')
        );
        foreach ($fields as $field => $meta) {
            $value = $item ? $item->$field : '';
            echo '<p><label><strong>'.esc_html($meta[0]).'</strong><br><input class="regular-text" type="'.esc_attr($meta[1]).'" name="'.esc_attr($field).'" value="'.esc_attr($value).'" '.($field === 'title' || $field === 'submit_url' ? 'required' : '').'></label></p>';
        }
        $instructions = $item ? $item->instructions : '';
        echo '<p><label><strong>'.esc_html(self::t('Інструкція / правила майданчика','Instructions / posting rules')).'</strong><br><textarea class="large-text" rows="3" name="instructions">'.esc_textarea($instructions).'</textarea></label></p>';
        $category = $item ? $item->category : 'wordpress';
        echo '<p><label>'.esc_html(self::t('Категорія','Category')).' <select name="category">';
        foreach (array('wordpress'=>'WordPress','joomla'=>'Joomla','software'=>self::t('Програми','Software'),'apps'=>self::t('Додатки','Apps')) as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($category,$key,false).'>'.esc_html($label).'</option>';
        echo '</select></label> ';
        $kind = $item ? $item->kind : 'forum';
        echo '<label>'.esc_html(self::t('Тип','Type')).' <select name="kind">';
        foreach (array('forum'=>self::t('Форум','Forum'),'directory'=>self::t('Каталог','Directory'),'community'=>self::t('Спільнота','Community'),'marketplace'=>'Marketplace','other'=>self::t('Інше','Other')) as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($kind,$key,false).'>'.esc_html($label).'</option>';
        echo '</select></label></p><p><button class="button button-primary">'.esc_html(self::t('Зберегти ресурс','Save resource')).'</button></p></form>';

        echo '<hr><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check"><input type="hidden" name="all" value="1">';
        wp_nonce_field('uapp');
        echo '<button class="button button-primary">'.esc_html(self::t('Перевірити всі активні посилання','Check all active links')).'</button></form>';
        $filter = sanitize_key($_GET['cat'] ?? '');
        $sql = "SELECT * FROM $table";
        if ($filter) $sql .= $wpdb->prepare(" WHERE category=%s", $filter);
        $rows = $wpdb->get_results($sql . " ORDER BY category,title");
        echo '<table class="widefat striped" style="margin-top:15px"><thead><tr>';
        foreach (array('Ресурс|Resource','Контакт|Contact','Посилання|URL','Результат перевірки|Link check','Дії|Actions') as $label) echo '<th>'.esc_html(self::t(explode('|',$label)[0],explode('|',$label)[1])).'</th>';
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $check_url = wp_nonce_url(admin_url('admin-post.php?action=uapp_check&id='.$row->id), 'uapp');
            $delete_url = wp_nonce_url(admin_url('admin-post.php?action=uapp_delete_resource&id='.$row->id), 'uapp');
            $ok = $row->link_status === 'ok';
            $status_label = $ok ? self::t('Доступне','Available') : ($row->link_status === 'restricted' ? self::t('Обмежено','Restricted') : ($row->link_status === 'invalid' ? self::t('Некоректне посилання','Invalid URL') : ($row->link_status === 'error' ? self::t('Помилка','Error') : self::t('Не перевірено','Not checked'))));
            $color = $ok ? '#16803c' : ($row->link_status === 'unchecked' ? '#666' : '#b32d2e');
            echo '<tr><td><strong>'.esc_html($row->title).'</strong><br><small>'.esc_html($row->category).' / '.esc_html($row->kind).'</small></td>';
            echo '<td>'.($row->contact_email ? '<a href="mailto:'.esc_attr($row->contact_email).'">'.esc_html($row->contact_email).'</a>' : '<span style="color:#888">—</span>').'</td>';
            echo '<td><a href="'.esc_url($row->submit_url).'" target="_blank" rel="noopener noreferrer">'.esc_html($row->submit_url).'</a></td>';
            echo '<td><strong style="color:'.esc_attr($color).'">'.esc_html($status_label).'</strong> '.($row->http_code ? '<span>HTTP '.esc_html($row->http_code).'</span>' : '').'<br><small>'.esc_html($row->check_message ?: self::t('Ще не перевірялося','Not checked yet')).'</small><br><small>'.esc_html($row->last_checked ?: '').'</small></td>';
            echo '<td><a class="button button-small" href="'.esc_url(add_query_arg('edit',$row->id,admin_url('admin.php?page=uapp-resources'))).'">'.esc_html(self::t('Редагувати','Edit')).'</a> ';
            echo '<a class="button button-small '.($ok ? 'button-primary' : '').'" href="'.esc_url($check_url).'">'.($ok ? '✓ '.esc_html(self::t('Перевірено','Verified')) : esc_html(self::t('Перевірити','Check'))).'</a> ';
            echo '<a class="button button-small" href="'.esc_url($delete_url).'" onclick="return confirm('.esc_attr(wp_json_encode(self::t('Видалити ресурс?','Delete this resource?'))).')">'.esc_html(self::t('Видалити','Delete')).'</a></td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="5">'.esc_html(self::t('Ресурсів не знайдено.','No resources found.')).'</td></tr>';
        echo '</tbody></table>';
        self::footer();
    }

    public static function check() {
        self::guard();
        $id = absint($_GET['id'] ?? 0);
        if ($id) {
            $result = self::check_one($id);
            self::redirect('uapp-resources', $result['message']);
        }
        $result = self::check_all();
        self::redirect('uapp-resources', sprintf(self::t('Перевірено: %1$d; доступні: %2$d; обмежені: %3$d; помилки: %4$d.','Checked: %1$d; available: %2$d; restricted: %3$d; errors: %4$d.'), $result['checked'], $result['ok'], $result['restricted'], $result['errors']));
    }

    private static function check_one($id) {
        global $wpdb;
        $table = self::table('resources');
        $resource = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id));
        if (!$resource) return array('message'=>self::t('Ресурс не знайдено.','Resource not found.'),'status'=>'error');
        $url = esc_url_raw($resource->submit_url);
        $code = 0; $message = ''; $status = 'invalid';
        if (!$url || !wp_http_validate_url($url)) {
            $message = self::t('URL не пройшов перевірку безпечності або має неправильний формат.','URL failed safety validation or has an invalid format.');
        } else {
            $args = array('timeout'=>10,'redirection'=>5,'user-agent'=>'Mozilla/5.0 (compatible; UA-Promo-Publisher/'.UAPP_VERSION.')');
            $response = wp_safe_remote_head($url, $args);
            if (is_wp_error($response) || in_array((int)wp_remote_retrieve_response_code($response), array(403,405,429,501), true)) {
                $response = wp_safe_remote_get($url, $args + array('limit_response_size'=>2048));
            }
            if (is_wp_error($response)) {
                $message = sanitize_text_field($response->get_error_message());
                $status = 'error';
            } else {
                $code = (int)wp_remote_retrieve_response_code($response);
                $message = $code ? sprintf(self::t('Сервер відповів кодом HTTP %d.','Server responded with HTTP %d.'), $code) : self::t('Сервер не повернув HTTP-код.','Server returned no HTTP status code.');
                if ($code >= 200 && $code < 400) $status = 'ok';
                elseif (in_array($code, array(401,403,404,405,407,408,429), true)) $status = 'restricted';
                else $status = 'error';
            }
        }
        $wpdb->update($table, array(
            'http_code'=>$code,'link_status'=>$status,'check_message'=>$message,
            'last_checked'=>current_time('mysql'),'updated_at'=>current_time('mysql')
        ), array('id'=>$id));
        $label = $status === 'ok' ? self::t('Посилання доступне','Link is available') : ($status === 'restricted' ? self::t('Доступ обмежений сайтом','Access is restricted by the site') : self::t('Перевірка виявила помилку','The check found an error'));
        return array('status'=>$status,'message'=>$resource->title.': '.$label.'. HTTP '.$code.'. '.$message);
    }

    public static function check_all() {
        global $wpdb;
        $ids = $wpdb->get_col("SELECT id FROM ".self::table('resources')." WHERE active=1 ORDER BY id LIMIT 100");
        $result = array('checked'=>0,'ok'=>0,'restricted'=>0,'errors'=>0);
        foreach ($ids as $id) {
            $one = self::check_one((int)$id);
            $result['checked']++;
            if ($one['status'] === 'ok') $result['ok']++;
            elseif ($one['status'] === 'restricted') $result['restricted']++;
            else $result['errors']++;
        }
        update_option('uapp_last_check', current_time('mysql'), false);
        return $result;
    }

    public static function save_resource() {
        self::guard();
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $data = array(
            'title'=>sanitize_text_field(wp_unslash($_POST['title'] ?? '')),
            'category'=>sanitize_key($_POST['category'] ?? 'wordpress'),
            'kind'=>sanitize_key($_POST['kind'] ?? 'forum'),
            'submit_url'=>esc_url_raw(wp_unslash($_POST['submit_url'] ?? '')),
            'home_url'=>esc_url_raw(wp_unslash($_POST['home_url'] ?? '')),
            'contact_email'=>sanitize_email(wp_unslash($_POST['contact_email'] ?? '')),
            'contact_name'=>sanitize_text_field(wp_unslash($_POST['contact_name'] ?? '')),
            'instructions'=>sanitize_textarea_field(wp_unslash($_POST['instructions'] ?? '')),
            'updated_at'=>current_time('mysql')
        );
        if (!$data['title'] || !$data['submit_url'] || !wp_http_validate_url($data['submit_url'])) self::redirect('uapp-resources', self::t('Вкажіть назву та коректний URL.','Enter a name and a valid URL.'));
        if ($id) $wpdb->update(self::table('resources'), $data, array('id'=>$id));
        else { $data['created_at']=current_time('mysql'); $wpdb->insert(self::table('resources'), $data); }
        self::redirect('uapp-resources', self::t('Ресурс збережено.','Resource saved.'));
    }

    public static function delete_resource() {
        self::guard();
        global $wpdb;
        $wpdb->delete(self::table('resources'), array('id'=>absint($_GET['id'] ?? 0)));
        self::redirect('uapp-resources', self::t('Ресурс видалено. Історія кампаній збережена.','Resource deleted. Campaign history is preserved.'));
    }

    public static function campaign() {
        self::guard();
        global $wpdb;
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        if (!$title) self::redirect('uapp-campaigns', self::t('Вкажіть назву кампанії.','Enter a campaign title.'));
        $description = wp_kses_post(wp_unslash($_POST['description'] ?? ''));
        $target = esc_url_raw(wp_unslash($_POST['target_url'] ?? ''));
        $subject = sanitize_text_field(wp_unslash($_POST['mail_subject'] ?? ''));
        $message = sanitize_textarea_field(wp_unslash($_POST['mail_message'] ?? ''));
        $wpdb->insert(self::table('campaigns'), array(
            'title'=>$title,'description'=>$description,'target_url'=>$target,
            'mail_subject'=>$subject ?: $title,'mail_message'=>$message,
            'created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')
        ));
        $campaign_id = (int)$wpdb->insert_id;
        $ids = array_unique(array_filter(array_map('absint', (array)($_POST['ids'] ?? array()))));
        foreach ($ids as $resource_id) {
            $resource = $wpdb->get_row($wpdb->prepare("SELECT id,contact_email FROM ".self::table('resources')." WHERE id=%d AND active=1", $resource_id));
            if (!$resource) continue;
            $wpdb->insert(self::table('items'), array(
                'campaign_id'=>$campaign_id,'resource_id'=>$resource_id,'contact_email'=>sanitize_email($resource->contact_email),
                'status'=>'queued','mail_status'=>$resource->contact_email && is_email($resource->contact_email) ? 'queued' : 'no_email',
                'created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')
            ));
        }
        self::redirect('uapp-campaigns', self::t('Кампанію створено. Перевірте список контактів перед відправленням.','Campaign created. Review the contact list before sending.'));
    }

    public static function status() {
        self::guard();
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $status = sanitize_key($_POST['status'] ?? 'queued');
        $allowed = array('queued','needs_action','submitted','pending','published','rejected','failed');
        if (!in_array($status, $allowed, true)) $status = 'queued';
        $data = array(
            'status'=>$status,
            'publication_url'=>esc_url_raw(wp_unslash($_POST['url'] ?? '')),
            'moderator_reply'=>sanitize_textarea_field(wp_unslash($_POST['reply'] ?? '')),
            'updated_at'=>current_time('mysql')
        );
        if ($status === 'published') $data['published_at'] = current_time('mysql');
        $wpdb->update(self::table('items'), $data, array('id'=>$id));
        self::redirect('uapp-campaigns', self::t('Результат ресурсу збережено.','Resource result saved.'));
    }

    public static function send_campaign() {
        self::guard();
        global $wpdb;
        $campaign_id = absint($_POST['campaign_id'] ?? 0);
        $items = self::table('items');
        $wpdb->query($wpdb->prepare(
            "UPDATE $items SET mail_status='queued',mail_error='',updated_at=%s WHERE campaign_id=%d AND mail_status IN ('not_sent','failed') AND contact_email<>''",
            current_time('mysql'), $campaign_id
        ));
        $wpdb->query($wpdb->prepare(
            "UPDATE $items SET mail_status='no_email',updated_at=%s WHERE campaign_id=%d AND (contact_email='' OR contact_email IS NULL) AND mail_status<>'sent'",
            current_time('mysql'), $campaign_id
        ));
        self::send_batch($campaign_id);
        self::redirect('uapp-campaigns', self::t('Пакет оброблено. Наступні листи надсилатимуться чергою за розкладом WordPress.','Batch processed. Remaining emails will be sent by the WordPress scheduled queue.'));
    }

    public static function retry_campaign() {
        self::guard();
        global $wpdb;
        $campaign_id = absint($_POST['campaign_id'] ?? 0);
        $wpdb->query($wpdb->prepare(
            "UPDATE ".self::table('items')." SET mail_status='queued',mail_error='',updated_at=%s WHERE campaign_id=%d AND mail_status='failed' AND contact_email<>''",
            current_time('mysql'), $campaign_id
        ));
        self::send_batch($campaign_id);
        self::redirect('uapp-campaigns', self::t('Повторну відправку невдалих листів запущено.','Retry of failed emails started.'));
    }

    public static function send_batch($campaign_id) {
        global $wpdb;
        $campaign_id = absint($campaign_id);
        if (!$campaign_id || get_transient('uapp_mail_lock_'.$campaign_id)) return;
        set_transient('uapp_mail_lock_'.$campaign_id, 1, 3 * MINUTE_IN_SECONDS);
        $campaign = $wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table('campaigns')." WHERE id=%d", $campaign_id));
        if (!$campaign) { delete_transient('uapp_mail_lock_'.$campaign_id); return; }
        $items_table = self::table('items');
        $batch = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $items_table WHERE campaign_id=%d AND mail_status='queued' ORDER BY id ASC LIMIT 5",
            $campaign_id
        ));
        foreach ($batch as $item) {
            $wpdb->update($items_table, array('mail_status'=>'sending','updated_at'=>current_time('mysql')), array('id'=>$item->id));
            $resource = $wpdb->get_row($wpdb->prepare("SELECT title,submit_url,contact_name FROM ".self::table('resources')." WHERE id=%d", $item->resource_id));
            $resource_name = $resource ? $resource->title : self::t('ресурс','resource');
            $subject = $campaign->mail_subject ?: $campaign->title;
            $body = $campaign->mail_message;
            if (!$body) $body = $campaign->description;
            if (!$body) $body = $campaign->title;
            $replace = array(
                '{site_name}'=>$resource_name,
                '{contact_name}'=>$resource && $resource->contact_name ? $resource->contact_name : '',
                '{project_name}'=>$campaign->title,
                '{project_url}'=>$campaign->target_url,
                '{resource_url}'=>$resource ? $resource->submit_url : ''
            );
            $body = strtr($body, $replace);
            if ($campaign->target_url && strpos($body, $campaign->target_url) === false) $body .= "\n\n".$campaign->target_url;
            $sent = is_email($item->contact_email) && wp_mail($item->contact_email, $subject, $body, array('Content-Type: text/plain; charset=UTF-8'));
            $wpdb->update($items_table, array(
                'mail_status'=>$sent ? 'sent' : 'failed',
                'mail_error'=>$sent ? '' : self::t('wp_mail не підтвердив передачу листа поштовому транспорту WordPress. Перевірте SMTP/поштовий сервер.','wp_mail did not confirm handoff to the WordPress mail transport. Check SMTP/mail server.'),
                'sent_at'=>$sent ? current_time('mysql') : null,
                'updated_at'=>current_time('mysql')
            ), array('id'=>$item->id));
        }
        $remaining = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items_table WHERE campaign_id=%d AND mail_status='queued'", $campaign_id));
        delete_transient('uapp_mail_lock_'.$campaign_id);
        if ($remaining && !wp_next_scheduled(self::CRON_MAIL, array($campaign_id))) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::CRON_MAIL, array($campaign_id));
        }
    }

    public static function campaigns() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $resources = self::table('resources'); $campaigns = self::table('campaigns'); $items = self::table('items');
        self::header(self::t('Кампанії та звіти','Campaigns and reports'));
        echo '<h2>'.esc_html(self::t('Створити кампанію','Create campaign')).'</h2>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_campaign">';
        wp_nonce_field('uapp');
        echo '<p><label>'.esc_html(self::t('Назва кампанії','Campaign name')).'<br><input class="large-text" required name="title"></label></p>';
        echo '<p><label>'.esc_html(self::t('Опис пропозиції','Offer description')).'<br><textarea class="large-text" rows="4" name="description"></textarea></label></p>';
        echo '<p><label>'.esc_html(self::t('Посилання на проєкт','Project URL')).'<br><input class="large-text" type="url" name="target_url"></label></p>';
        echo '<details style="margin:12px 0"><summary>'.esc_html(self::t('Налаштування email-листа','Email message settings')).'</summary>';
        echo '<p><label>'.esc_html(self::t('Тема листа (порожньо = назва кампанії)','Email subject (blank = campaign name)')).'<br><input class="large-text" name="mail_subject"></label></p>';
        echo '<p><label>'.esc_html(self::t('Текст листа','Email body')).'<br><textarea class="large-text" rows="7" name="mail_message" placeholder="{contact_name}, {site_name}, {project_name}, {project_url}, {resource_url}"></textarea></label></p>';
        echo '<p class="description">'.esc_html(self::t('Змінні: {contact_name}, {site_name}, {project_name}, {project_url}, {resource_url}. Якщо текст листа порожній, використовується опис пропозиції.','Variables: {contact_name}, {site_name}, {project_name}, {project_url}, {resource_url}. If the message is blank, the offer description is used.')).'</p></details>';
        echo '<h3>'.esc_html(self::t('Виберіть ресурси','Select resources')).'</h3>';
        foreach ($wpdb->get_results("SELECT id,title,category,contact_email,link_status FROM $resources WHERE active=1 ORDER BY category,title") as $resource) {
            echo '<label style="display:block;padding:5px;border-bottom:1px solid #eee"><input type="checkbox" name="ids[]" value="'.esc_attr($resource->id).'"> <strong>'.esc_html($resource->title).'</strong> <small>'.esc_html($resource->category).' · '.esc_html($resource->contact_email ?: self::t('email не вказано','no email')).' · '.esc_html($resource->link_status).'</small></label>';
        }
        echo '<p><button class="button button-primary">'.esc_html(self::t('Створити кампанію','Create campaign')).'</button></p></form><hr><h2>'.esc_html(self::t('Історія кампаній та звіти','Campaign history and reports')).'</h2>';

        foreach ($wpdb->get_results("SELECT * FROM $campaigns ORDER BY id DESC LIMIT 50") as $campaign) {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT i.*,r.title,r.submit_url FROM $items i LEFT JOIN $resources r ON r.id=i.resource_id WHERE i.campaign_id=%d ORDER BY i.id", $campaign->id));
            $sent = 0; $failed = 0; $published = 0; $rejected = 0; $pending = 0; $queued = 0;
            foreach ($rows as $row) {
                if ($row->mail_status === 'sent') $sent++;
                if ($row->mail_status === 'failed') $failed++;
                if ($row->status === 'published') $published++;
                elseif ($row->status === 'rejected') $rejected++;
                elseif (in_array($row->status, array('queued','needs_action','submitted','pending'), true)) $pending++;
                if ($row->mail_status === 'queued' || $row->mail_status === 'sending') $queued++;
            }
            echo '<section style="background:#fff;border:1px solid #ccd0d4;padding:16px;margin:16px 0">';
            echo '<h3>'.esc_html($campaign->title).'</h3><p>'.nl2br(esc_html($campaign->description)).'</p>';
            echo '<p><strong>'.esc_html(self::t('Email:','Email:')).'</strong> '.esc_html(sprintf(self::t('надіслано %1$d · помилки %2$d · у черзі %3$d','sent %1$d · failed %2$d · queued %3$d'),$sent,$failed,$queued));
            echo ' &nbsp; | &nbsp; <strong>'.esc_html(self::t('Публікації:','Publications:')).'</strong> '.esc_html(sprintf(self::t('розміщено %1$d · відхилено %2$d · очікує %3$d','published %1$d · rejected %2$d · pending %3$d'),$published,$rejected,$pending)).'</p>';
            echo '<form style="display:inline-block;margin:0 8px 10px 0" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_send_campaign"><input type="hidden" name="campaign_id" value="'.esc_attr($campaign->id).'">';
            wp_nonce_field('uapp');
            echo '<button class="button button-primary" onclick="return confirm('.esc_attr(wp_json_encode(self::t('Надіслати листи всім ресурсам кампанії, які мають email?','Send emails to all campaign resources with an email address?'))).')">'.esc_html(self::t('Запустити / продовжити розсилку','Start / continue mailing')).'</button></form>';
            echo '<form style="display:inline-block;margin:0 8px 10px 0" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_retry_campaign"><input type="hidden" name="campaign_id" value="'.esc_attr($campaign->id).'">';
            wp_nonce_field('uapp');
            echo '<button class="button">'.esc_html(self::t('Повторити невдалі листи','Retry failed emails')).'</button></form>';
            echo '<table class="widefat striped"><thead><tr><th>'.esc_html(self::t('Ресурс','Resource')).'</th><th>Email</th><th>'.esc_html(self::t('Email-статус','Email status')).'</th><th>'.esc_html(self::t('Результат розміщення','Publication result')).'</th><th>'.esc_html(self::t('Посилання / примітка','Link / note')).'</th><th>'.esc_html(self::t('Оновити звіт','Update report')).'</th></tr></thead><tbody>';
            foreach ($rows as $row) {
                $mail_label = array('sent'=>self::t('Надіслано','Sent'),'failed'=>self::t('Помилка відправки','Send failed'),'queued'=>self::t('У черзі','Queued'),'sending'=>self::t('Відправляється','Sending'),'no_email'=>self::t('Немає email','No email'),'not_sent'=>self::t('Не надсилалось','Not sent'));
                $status_labels = array('queued'=>self::t('Очікує дії','Awaiting action'),'needs_action'=>self::t('Потрібна дія','Action required'),'submitted'=>self::t('Надіслано на розгляд','Submitted'),'pending'=>self::t('На модерації','Pending review'),'published'=>self::t('Розміщено','Published'),'rejected'=>self::t('Відхилено','Rejected'),'failed'=>self::t('Не вдалося','Failed'));
                echo '<tr><td><strong>'.esc_html($row->title ?: self::t('Ресурс видалено','Resource deleted')).'</strong>';
                if ($row->submit_url) echo '<br><a href="'.esc_url($row->submit_url).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::t('Відкрити майданчик','Open resource')).'</a>';
                echo '</td><td>'.($row->contact_email ? '<a href="mailto:'.esc_attr($row->contact_email).'">'.esc_html($row->contact_email).'</a>' : '—').'</td>';
                echo '<td>'.esc_html($mail_label[$row->mail_status] ?? $row->mail_status);
                if ($row->mail_error) echo '<br><small style="color:#b32d2e">'.esc_html($row->mail_error).'</small>';
                if ($row->sent_at) echo '<br><small>'.esc_html($row->sent_at).'</small>';
                echo '</td><td><strong>'.esc_html($status_labels[$row->status] ?? $row->status).'</strong></td>';
                echo '<td>'.($row->publication_url ? '<a href="'.esc_url($row->publication_url).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::t('Переглянути публікацію ↗','View publication ↗')).'</a>' : '—');
                if ($row->moderator_reply) echo '<br><small>'.esc_html($row->moderator_reply).'</small>';
                echo '</td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_status"><input type="hidden" name="id" value="'.esc_attr($row->id).'">';
                wp_nonce_field('uapp');
                echo '<select name="status">';
                foreach ($status_labels as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($row->status,$key,false).'>'.esc_html($label).'</option>';
                echo '</select><br><input type="url" name="url" placeholder="https://..." value="'.esc_attr($row->publication_url).'" style="width:100%;margin:4px 0">';
                echo '<input type="text" name="reply" placeholder="'.esc_attr(self::t('Причина / відповідь модератора','Reason / moderator reply')).'" value="'.esc_attr($row->moderator_reply).'" style="width:100%;margin:4px 0">';
                echo '<button class="button button-small">'.esc_html(self::t('Зберегти','Save')).'</button></form></td></tr>';
            }
            if (!$rows) echo '<tr><td colspan="6">'.esc_html(self::t('У кампанії немає ресурсів.','No resources in this campaign.')).'</td></tr>';
            echo '</tbody></table><p class="description">'.esc_html(self::t('Статус email означає лише результат передачі листа WordPress поштовому транспорту, а не доставку у вхідні. Статус публікації оновлюється після відповіді майданчика або ручної перевірки.','Email status records handoff to the WordPress mail transport, not inbox delivery. Publication status is updated after the destination responds or is manually checked.')).'</p></section>';
        }
        self::footer();
    }

    public static function settings_page() {
        self::header(self::t('Налаштування','Settings'));
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_settings">';
        wp_nonce_field('uapp');
        echo '<p>'.esc_html(self::t('Мова інтерфейсу','Interface language')).' <select name="language">';
        foreach (array('auto'=>self::t('Автоматично','Automatic'),'uk'=>'Українська','en'=>'English') as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected(get_option('uapp_language','auto'),$key,false).'>'.esc_html($label).'</option>';
        echo '</select></p><button class="button button-primary">'.esc_html(self::t('Зберегти','Save')).'</button></form>';
        self::payment_panel();
        echo '<h2>Shortcode</h2><p><code>[ua_promo_publisher_payment]</code></p>';
        UA_Promo_Publisher_Updater::render_panel();
        self::footer();
    }

    public static function settings() {
        self::guard();
        $lang = sanitize_key($_POST['language'] ?? 'auto');
        if (!in_array($lang, array('auto','uk','en'), true)) $lang = 'auto';
        update_option('uapp_language', $lang);
        self::redirect('uapp-settings', self::t('Налаштування збережено.','Settings saved.'));
    }

    public static function check_updates() {
        self::guard();
        UA_Promo_Publisher_Updater::refresh();
        if (function_exists('wp_update_plugins')) wp_update_plugins();
        self::redirect('uapp-settings', self::t('Перевірку оновлень виконано.','Update check completed.'));
    }

    private static function redirect($page, $message) {
        wp_safe_redirect(add_query_arg('msg', rawurlencode($message), admin_url('admin.php?page='.$page)));
        exit;
    }

    public static function register_payment_service() {
        if (!current_user_can('manage_options') || !class_exists('\\\\UAPM\\\\PayBox\\\\UPB_Services')) return;
        $class = '\\\\UAPM\\\\PayBox\\\\UPB_Services';
        if (!$class::by_slug('ua-promo-publisher')) {
            $class::register('ua-promo-publisher', 'UA Promo Publisher', array(
                'service_type'=>'license',
                'description'=>'UA Promo Publisher PRO — promotion campaigns and publication tracking.',
                'enabled'=>1
            ));
        }
    }

    private static function payment_service() {
        if (!class_exists('\\UAPM\\PayBox\\UPB_Services')) return null;
        $class = '\\UAPM\\PayBox\\UPB_Services';
        $service = $class::by_slug('ua-promo-publisher');
        return $service ?: null;
    }

    public static function payment_panel() {
        $service = self::payment_service();
        if (!$service) {
            echo '<h2>'.esc_html(self::t('Оплата через UA Project Manager','Payments via UA Project Manager')).'</h2><p>'.esc_html(self::t('Для підключення оплати активуйте UA Project Manager.','Activate UA Project Manager to connect payments.')).'</p>';
            return;
        }
        $id = absint($service['id'] ?? 0);
        $manage = $id ? admin_url('admin.php?page=uapm-paybox-services&action=edit&id='.$id) : admin_url('admin.php?page=uapm-paybox-services');
        echo '<h2>'.esc_html(self::t('Оплата через Freemius / UA Project Manager','Payments via Freemius / UA Project Manager')).'</h2>';
        echo '<p>'.esc_html(self::t('Product ID, Plan ID, Checkout URL та секретний ключ налаштовуються тільки в центральному Pay Box.','Product ID, Plan ID, Checkout URL and secret key are configured only in the central Pay Box.')).'</p>';
        echo '<p><a class="button" href="'.esc_url($manage).'">'.esc_html(self::t('Відкрити налаштування оплати','Open payment settings')).'</a></p>';
    }

    public static function payment_shortcode() {
        $service = self::payment_service();
        if (!$service || empty($service['enabled']) || empty($service['freemius_product_id']) || empty($service['freemius_plan_id']) || empty($service['freemius_secret_key'])) return '';
        if (!class_exists('\\UAPM\\PayBox\\UPB_Freemius')) return '';
        $class = '\\UAPM\\PayBox\\UPB_Freemius';
        $url = $class::checkout_url($service);
        if (!$url) return '';
        return '<a href="'.esc_url($url).'" target="_blank" rel="nofollow sponsored noopener" class="button">'.esc_html(self::t('Придбати Pro','Get Pro')).'</a>';
    }
}

register_activation_hook(__FILE__, array('UA_Promo_Publisher','activate'));
register_deactivation_hook(__FILE__, array('UA_Promo_Publisher','deactivate'));
add_action('plugins_loaded', array('UA_Promo_Publisher','init'));

/** GitHub Releases updater for the WordPress native plugin updater. */
final class UA_Promo_Publisher_Updater {
    const CACHE = 'uapp_release_metadata_v3';
    const SLUG = 'ua-promo-publisher';

    public static function init() {
        add_filter('update_plugins_github.com', array(__CLASS__,'update_uri'), 10, 4);
        add_filter('pre_set_site_transient_update_plugins', array(__CLASS__,'pre_set_transient'));
        add_filter('plugins_api', array(__CLASS__,'plugin_information'), 20, 3);
        add_filter('plugin_action_links_'.plugin_basename(__FILE__), array(__CLASS__,'action_links'));
        add_action('upgrader_process_complete', array(__CLASS__,'after_upgrade'), 10, 2);
    }

    public static function release($force = false) {
        $cached = get_transient(self::CACHE);
        if (!$force && is_array($cached) && !empty($cached['clean_version'])) return $cached;
        $response = wp_remote_get('https://api.github.com/repos/'.UAPP_REPO.'/releases/latest', array(
            'timeout'=>15,'redirection'=>3,
            'headers'=>array('Accept'=>'application/vnd.github+json','User-Agent'=>'UA-Promo-Publisher/'.UAPP_VERSION,'X-GitHub-Api-Version'=>'2022-11-28')
        ));
        if (is_wp_error($response) || (int)wp_remote_retrieve_response_code($response) !== 200) return is_array($cached) ? $cached : null;
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($data) || empty($data['tag_name']) || !empty($data['draft']) || !empty($data['prerelease'])) return is_array($cached) ? $cached : null;
        $version = ltrim(sanitize_text_field($data['tag_name']), 'v');
        if (!preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version)) return is_array($cached) ? $cached : null;
        $data['clean_version'] = $version;
        set_transient(self::CACHE, $data, 6 * HOUR_IN_SECONDS);
        return $data;
    }

    public static function refresh() {
        delete_transient(self::CACHE);
        return self::release(true);
    }

    private static function update_object() {
        $release = self::release();
        if (!$release || empty($release['clean_version']) || !version_compare($release['clean_version'], UAPP_VERSION, '>')) return false;
        return (object)array(
            'id'=>'github-'.self::SLUG,'slug'=>self::SLUG,'plugin'=>plugin_basename(__FILE__),
            'new_version'=>$release['clean_version'],'url'=>'https://github.com/'.UAPP_REPO,
            'package'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip',
            'requires'=>'6.0','requires_php'=>'7.4'
        );
    }

    public static function update_uri($result, $plugin_file, $plugin_data, $translations) {
        if ($plugin_file !== plugin_basename(__FILE__)) return $result;
        return self::update_object();
    }

    public static function pre_set_transient($transient) {
        if (!is_object($transient) || empty($transient->checked)) return $transient;
        $file = plugin_basename(__FILE__);
        $update = self::update_object();
        if ($update) {
            if (!isset($transient->response) || !is_array($transient->response)) $transient->response = array();
            $transient->response[$file] = $update;
        } elseif (isset($transient->response[$file])) {
            unset($transient->response[$file]);
        }
        return $transient;
    }

    public static function plugin_information($result, $action, $args) {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== self::SLUG) return $result;
        $release = self::release();
        return (object)array(
            'name'=>'UA Promo Publisher','slug'=>self::SLUG,'version'=>$release['clean_version'] ?? UAPP_VERSION,
            'author'=>'<a href="https://uaserver.pp.ua">UAServer</a>',
            'homepage'=>'https://uaserver.pp.ua/ua-promo-publisher','requires'=>'6.0','requires_php'=>'7.4',
            'download_link'=>'https://github.com/'.UAPP_REPO.'/releases/latest/download/ua-promo-publisher.zip',
            'sections'=>array(
                'description'=>'Manage promotion resources, link checks, controlled outreach and publication reports.',
                'changelog'=>!empty($release['body']) ? wp_kses_post($release['body']) : 'See GitHub Releases.'
            ),
            'external'=>true
        );
    }

    public static function action_links($links) {
        array_unshift($links, '<a href="'.esc_url(admin_url('admin.php?page=uapp-settings')).'">'.esc_html(UA_Promo_Publisher::t('Налаштування','Settings')).'</a>');
        return $links;
    }

    public static function after_upgrade($upgrader, $options) {
        if (!is_array($options) || ($options['action'] ?? '') !== 'update' || ($options['type'] ?? '') !== 'plugin') return;
        if (in_array(plugin_basename(__FILE__), (array)($options['plugins'] ?? array()), true)) {
            delete_transient(self::CACHE);
            delete_site_transient('update_plugins');
        }
    }

    public static function render_panel() {
        $release = self::release();
        $latest = $release['clean_version'] ?? '—';
        echo '<hr><h2>'.esc_html(UA_Promo_Publisher::t('Оновлення плагіна','Plugin updates')).'</h2>';
        echo '<p>'.esc_html(UA_Promo_Publisher::t('Встановлена версія:','Installed version:')).' <strong>'.esc_html(UAPP_VERSION).'</strong> · ';
        echo esc_html(UA_Promo_Publisher::t('Остання версія GitHub:','Latest GitHub version:')).' <strong>'.esc_html($latest).'</strong></p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="uapp_check_updates">';
        wp_nonce_field('uapp');
        echo '<button class="button button-secondary">'.esc_html(UA_Promo_Publisher::t('Перевірити оновлення зараз','Check for updates now')).'</button> ';
        echo '<a class="button" href="https://github.com/'.esc_attr(UAPP_REPO).'/releases" target="_blank" rel="noopener">'.esc_html(UA_Promo_Publisher::t('Історія версій','Release history')).'</a></form>';
        echo '<p class="description">'.esc_html(UA_Promo_Publisher::t('Оновлення встановлюються через WordPress. Дані кампаній і ресурсів зберігаються.','Updates install through WordPress. Campaign and resource data are preserved.')).'</p>';
    }
}
UA_Promo_Publisher_Updater::init();
