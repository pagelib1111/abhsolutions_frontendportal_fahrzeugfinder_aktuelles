<?php
if (!defined('ABSPATH')) exit;

final class ABHSP_Platform {
    private static $instance = null;
    private static $manufacturer_data = array(
        'Ackermann GmbH' => array(
            'description' => 'Maßgeschneiderte Fahrzeugaufbauten für Abschlepp-, Transport- und Logistiklösungen. Innovative Leichtbaukonzepte und intelligente Nutzlastlösungen stehen für professionellen Fahrzeugeinsatz mit Ackermann.',
            'specialties' => 'Abschleppfahrzeuge • Autotransporter • Kofferaufbauten • Zusatzachsen'
        ),
        'Flexmo (Kögl GmbH)' => array(
            'description' => 'Modulare Fahrzeugeinrichtungen „Made in Germany“ für nahezu jede Branche. Flexible Stauraumlösungen sorgen für Ordnung, Sicherheit und maximale Effizienz im Arbeitsalltag.',
            'specialties' => 'Fahrzeugeinrichtungen • Regalsysteme • Individualausbau'
        ),
        'Hahlbrock Fahrzeugausbau' => array(
            'description' => 'Professionelle Innenausbauten und Kühlfahrzeuge für höchste Hygienestandards. Individuelle Lösungen ermöglichen den sicheren Transport von Lebensmitteln, Pharmazeutika und Tiefkühlware.',
            'specialties' => 'GFK-Ausbau • Kühlfahrzeuge • Pharmalogistik • Mehrkammerlösungen'
        ),
        'Junge Fahrzeugbau' => array(
            'description' => 'Innovative Aufbaulösungen für den modernen Waren- und Stückguttransport. Vom Leichtbaukoffer bis zum Pritschen- oder Planenaufbau bietet Junge für nahezu jede Transportaufgabe die passende Lösung.',
            'specialties' => 'Kofferaufbauten • Pritschen • Planenaufbauten • Leichtbau'
        ),
        'Kress Fahrzeugbau' => array(
            'description' => 'Hochwertige Kühl- und Tiefkühlkoffer für temperaturempfindliche Waren. Innovative Kofferaufbauten mit hervorragender Isolation, geringem Eigengewicht und flexiblen Mehrkammerlösungen für eine effiziente Logistik.',
            'specialties' => 'Kühlkoffer • Tiefkühlkoffer • Pharma-Transporte • Mehrkammerlösungen'
        ),
        'Schoon Fahrzeugsysteme' => array(
            'description' => 'Robuste Fahrzeugaufbauten für Kommunal-, Bau- und Spezialfahrzeuge. Ergänzt wird das Portfolio durch individuelle Mobilitätslösungen für den sicheren Personentransport.',
            'specialties' => 'Kipper • Pritschen • Kommunalfahrzeuge • Behindertentransport'
        ),
    );

    public static function boot() {
        if (null === self::$instance) self::$instance = new self();
    }

    public static function activate() {
        self::register_types();
        self::seed_manufacturers();
        if (!get_role('abh_partner')) {
            add_role('abh_partner', 'ABH Aufbauhersteller', array('read' => true));
        }
        if (!get_role('abh_partner_pending')) {
            add_role('abh_partner_pending', 'ABH Zugang wartet auf Freigabe', array('read' => true));
        }
        self::ensure_reviewer_role();
        self::ensure_portal_page();
        flush_rewrite_rules();
    }

    public static function ensure_portal_page() {
        $saved_id = absint(get_option('abhsp_portal_page_id', 0));
        $saved_page = $saved_id ? get_post($saved_id) : null;
        if ($saved_page && $saved_page->post_type === 'page' && has_shortcode($saved_page->post_content, 'abh_partnerportal')) {
            return $saved_id;
        }

        $existing_pages = get_pages(array('post_status' => array('publish', 'private', 'draft', 'pending')));
        foreach ($existing_pages as $page) {
            if (has_shortcode($page->post_content, 'abh_partnerportal')) {
                update_option('abhsp_portal_page_id', $page->ID);
                return $page->ID;
            }
        }

        $page = get_page_by_path('herstellerportal', OBJECT, 'page');
        if ($page && trim($page->post_content) === '') {
            $page_id = wp_update_post(array('ID' => $page->ID, 'post_content' => '[abh_partnerportal]'), true);
        } elseif (!$page) {
            $page_id = wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => 'Herstellerportal',
                'post_name' => 'herstellerportal',
                'post_content' => '[abh_partnerportal]',
            ), true);
        } else {
            $page_id = wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => 'ABH Herstellerportal',
                'post_name' => 'abh-herstellerportal',
                'post_content' => '[abh_partnerportal]',
            ), true);
        }

        if (!is_wp_error($page_id) && $page_id) {
            update_option('abhsp_portal_page_id', absint($page_id));
            return absint($page_id);
        }
        return 0;
    }

    private function __construct() {
        add_action('admin_init', array(__CLASS__, 'ensure_portal_page'));

        add_action('init', array(__CLASS__, 'register_types'));
        add_action('init', array($this, 'ensure_partner_roles'));
        add_filter('the_content', array($this, 'filter_public_detail'));
        add_action('init', array($this, 'register_assets'));
        add_action('init', array($this, 'handle_frontend_posts'));
        add_action('template_redirect',array($this,'protect_portal_cache'),0);
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_abh_manufacturer', array($this, 'save_manufacturer_meta'));
        add_action('save_post_abh_vehicle', array($this, 'save_vehicle_meta'));
        add_action('show_user_profile', array($this, 'user_manufacturer_field'));
        add_action('edit_user_profile', array($this, 'user_manufacturer_field'));
        add_action('personal_options_update', array($this, 'save_user_manufacturer_field'));
        add_action('edit_user_profile_update', array($this, 'save_user_manufacturer_field'));
        add_action('admin_menu', array($this, 'settings_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_post_abhsp_review_submission', array($this, 'review_submission'));
        add_action('admin_post_abhsp_save_editorial', array($this, 'save_editorial_entry'));
        add_action('admin_post_abhsp_save_manufacturer', array($this, 'save_manufacturer_editorial'));
        add_action('admin_post_nopriv_abhsp_partner_register', array($this, 'handle_partner_registration'));
        add_action('admin_post_abhsp_partner_register', array($this, 'handle_partner_registration'));
        add_action('admin_post_nopriv_abhsp_verify_partner', array($this, 'verify_partner_email'));
        add_action('admin_post_abhsp_verify_partner', array($this, 'verify_partner_email'));
        add_action('admin_post_abhsp_partner_decision', array($this, 'handle_partner_decision'));
        add_shortcode('abh_fahrzeugfinder', array($this, 'shortcode_finder'));
        add_shortcode('abh_fahrzeugkarten', array($this, 'shortcode_featured'));
        add_shortcode('abh_angebot_des_monats', array($this, 'shortcode_monthly_offer'));
        add_shortcode('abh_aktuelles', array($this, 'shortcode_news'));
        add_shortcode('abh_partnerportal', array($this, 'shortcode_portal'));
        add_shortcode('abh_fahrzeuganfrage', array($this, 'shortcode_inquiry'));
    }

    public static function register_types() {
        register_post_type('abh_vehicle', array(
            'labels' => array('name' => 'ABH Fahrzeuge', 'singular_name' => 'Fahrzeug', 'add_new_item' => 'Fahrzeug hinzufügen', 'edit_item' => 'Fahrzeug bearbeiten'),
            'public' => true, 'has_archive' => 'fahrzeugfinder', 'rewrite' => array('slug' => 'fahrzeug', 'with_front' => false),
            'show_in_rest' => true, 'menu_icon' => 'dashicons-car', 'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
        ));
        register_post_type('abh_update', array(
            'labels' => array('name' => 'ABH Aktuelles', 'singular_name' => 'Aktuelles', 'add_new_item' => 'Aktuelles hinzufügen', 'edit_item' => 'Aktuelles bearbeiten'),
            'public' => true, 'has_archive' => 'aktuelles-hersteller', 'rewrite' => array('slug' => 'hersteller-aktuelles', 'with_front' => false),
            'show_in_rest' => true, 'menu_icon' => 'dashicons-megaphone', 'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
        ));
        register_post_type('abh_manufacturer', array(
            'labels' => array('name' => 'Aufbauhersteller', 'singular_name' => 'Aufbauhersteller'),
            'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-building',
            'supports' => array('title', 'editor', 'thumbnail'),
        ));
        register_post_type('abh_submission', array(
            'labels' => array('name' => 'ABH Einreichungen', 'singular_name' => 'Einreichung'),
            'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-clipboard',
            'supports' => array('title', 'editor'),
        ));
    }

    public function ensure_partner_roles() {
        if (!get_role('abh_partner')) add_role('abh_partner', 'ABH Aufbauhersteller', array('read' => true));
        if (!get_role('abh_partner_pending')) add_role('abh_partner_pending', 'ABH Zugang wartet auf Freigabe', array('read' => true));
        self::ensure_reviewer_role();
    }

    private static function ensure_reviewer_role() {
        $caps = array('read' => true, 'abh_review_content' => true);
        $role = get_role('abh_editorial_manager');
        if (!$role) $role = add_role('abh_editorial_manager', 'ABH Redaktion', $caps);
        if ($role) foreach ($caps as $cap => $grant) $role->add_cap($cap, $grant);
    }

    private function can_review() {
        return current_user_can('manage_options') || current_user_can('abh_review_content');
    }

    private static function seed_manufacturers() {
        $items = (new ReflectionClass(__CLASS__))->getProperty('manufacturer_data');
        $items->setAccessible(true);
        $data = $items->getValue(null);
        foreach ($data as $name => $profile) {
            $existing = get_page_by_title($name, OBJECT, 'abh_manufacturer');
            if ($existing) continue;
            $id = wp_insert_post(array('post_type' => 'abh_manufacturer', 'post_status' => 'publish', 'post_title' => $name, 'post_content' => $profile['description']));
            if (!is_wp_error($id) && $id) update_post_meta($id, '_abhsp_specialties', $profile['specialties']);
        }
    }

    public function register_assets() {
        wp_register_style('abhsp-platform', ABHSP_URL . 'assets/abh-platform.css', array(), ABHSP_VERSION);
        wp_register_script('abhsp-platform', ABHSP_URL . 'assets/abh-platform.js', array(), ABHSP_VERSION, true);
    }

    public function admin_assets($hook) {
        if (strpos((string)$hook, 'abhsp-') !== false) wp_enqueue_style('abhsp-platform');
        if($hook==='settings_page_abhsp-settings'&&current_user_can('manage_options')){wp_enqueue_media();wp_enqueue_script('abhsp-detail-admin',ABHSP_URL.'assets/detail-admin.js',array('jquery'),ABHSP_VERSION,true);}
    }

    private function assets() {
        wp_enqueue_style('abhsp-platform');
        wp_enqueue_script('abhsp-platform');
    }

    public function add_meta_boxes() {
        add_meta_box('abhsp_manufacturer', 'Herstellerprofil & Anfragen', array($this, 'manufacturer_metabox'), 'abh_manufacturer', 'normal', 'high');
        add_meta_box('abhsp_vehicle', 'Fahrzeugdaten', array($this, 'vehicle_metabox'), 'abh_vehicle', 'normal', 'high');
        add_meta_box('abhsp_submission_review', 'Einreichung prüfen', array($this, 'submission_metabox'), 'abh_submission', 'side', 'high');
    }

    public function manufacturer_metabox($post) {
        wp_nonce_field('abhsp_save_manufacturer', 'abhsp_manufacturer_nonce');
        $email = get_post_meta($post->ID, '_abhsp_email', true);
        $specialties = get_post_meta($post->ID, '_abhsp_specialties', true);
        echo '<p><label for="abhsp_email"><strong>Anfragen-E-Mail</strong></label><input class="widefat" type="email" id="abhsp_email" name="abhsp_email" value="' . esc_attr($email) . '" placeholder="anfragen@hersteller.de"></p>';
        echo '<p class="description">Preis- und Verfügbarkeitsanfragen zu den Fahrzeugen dieses Herstellers werden an diese Adresse gesendet.</p>';
        echo '<p><label for="abhsp_specialties"><strong>Schwerpunkte</strong></label><textarea class="widefat" rows="3" id="abhsp_specialties" name="abhsp_specialties">' . esc_textarea($specialties) . '</textarea></p>';
    }

    public function save_manufacturer_meta($post_id) {
        if (!isset($_POST['abhsp_manufacturer_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_manufacturer_nonce'])), 'abhsp_save_manufacturer')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        update_post_meta($post_id, '_abhsp_email', sanitize_email(wp_unslash($_POST['abhsp_email'] ?? '')));
        update_post_meta($post_id, '_abhsp_specialties', sanitize_textarea_field(wp_unslash($_POST['abhsp_specialties'] ?? '')));
    }

    public function vehicle_metabox($post) {
        wp_nonce_field('abhsp_save_vehicle', 'abhsp_vehicle_nonce');
        $fields = array(
            'manufacturer_id' => 'Hersteller-ID',
            'vehicle_type' => 'Fahrzeugart',
            'body_type' => 'Aufbauart',
            'application' => 'Einsatzbereich',
            'base_vehicle' => 'Basisfahrzeug',
            'location' => 'Standort',
            'payload' => 'Nutzlast',
            'availability' => 'Verfügbarkeit',
            'featured' => 'Auf Startseite zeigen',
            'monthly_offer' => 'Angebot des Monats',
            'featured_order' => 'Reihenfolge Startseite'
        );
        foreach ($fields as $key => $label) {
            $value = get_post_meta($post->ID, '_abhsp_' . $key, true);
            if ($key === 'manufacturer_id') {
                $manufacturers = get_posts(array('post_type'=>'abh_manufacturer','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
                echo '<p><label><strong>' . esc_html($label) . '</strong><select class="widefat" name="abhsp_manufacturer_id"><option value="">Hersteller auswählen</option>';
                foreach ($manufacturers as $manufacturer) echo '<option value="' . esc_attr($manufacturer->ID) . '" ' . selected((string)$value,(string)$manufacturer->ID,false) . '>' . esc_html($manufacturer->post_title) . '</option>';
                echo '</select></label></p>';
            } elseif ($key === 'availability') {
                echo '<p><label><strong>' . esc_html($label) . '</strong></label><select class="widefat" name="abhsp_' . esc_attr($key) . '">';
                echo '<option value="">Bitte auswählen</option>';
                foreach (abhsp_safety_availability_labels() as $val=>$text) echo '<option value="' . esc_attr($val) . '" ' . selected($value, $val, false) . '>' . esc_html($text) . '</option>';
                echo '</select></p>';
            } elseif ($key === 'featured') {
                echo '<p><label><input type="checkbox" name="abhsp_featured" value="1" ' . checked($value, '1', false) . '> ' . esc_html($label) . '</label></p>';
            } elseif ($key === 'monthly_offer') {
                $active = abhsp_offer_is_active($post->ID);
                echo '<p><label><input type="checkbox" name="abhsp_monthly_offer" value="1" ' . checked($active, true, false) . '> ' . esc_html($label) . '</label></p><p class="description">Bei zentraler Monatsangebotsverwaltung gilt deren Auswahl. Sonst bis Monatsende. Kein öffentlicher Preis.</p>';
            } else {
                echo '<p><label><strong>' . esc_html($label) . '</strong><input class="widefat" type="' . ($key === 'featured_order' ? 'number' : 'text') . '" name="abhsp_' . esc_attr($key) . '" value="' . esc_attr($value) . '"></label></p>';
            }
        }
        echo '<p class="description">Öffentliche Preise werden nicht angezeigt. Anfragen laufen über „Preis und Verfügbarkeit anfragen“.</p>';
    }

    public function save_vehicle_meta($post_id) {
        if (!isset($_POST['abhsp_vehicle_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_vehicle_nonce'])), 'abhsp_save_vehicle')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        if(isset($_POST['abhsp_attr_nonce'])&&wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_attr_nonce'])),'abhsp_attributes_'.$post_id)) abhsp_attr_post_values('admin');
        $keys = array('manufacturer_id','vehicle_type','body_type','application','base_vehicle','location','payload','availability','featured_order');
        foreach ($keys as $key) {
            $raw=wp_unslash($_POST['abhsp_'.$key]??'');
            if ($key==='availability' && !abhsp_safety_availability_valid($raw)) continue;
            if ($key==='manufacturer_id' && !abhsp_safety_manufacturer_valid($raw)) continue;
            update_post_meta($post_id,'_abhsp_'.$key,sanitize_text_field($raw));
        }
        update_post_meta($post_id, '_abhsp_featured', isset($_POST['abhsp_featured']) ? '1' : '0');
        $this->set_monthly_offer($post_id, !empty($_POST['abhsp_monthly_offer']));
    }

    public function user_manufacturer_field($user) {
        if (!current_user_can('manage_options')) return;
        $selected = absint(get_user_meta($user->ID, '_abhsp_manufacturer_id', true));
        $manufacturers = get_posts(array('post_type'=>'abh_manufacturer','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
        echo '<h2>ABH Partnerkonto</h2><table class="form-table"><tr><th><label for="abhsp_manufacturer_id">Zugeordneter Hersteller</label></th><td><select name="abhsp_manufacturer_id" id="abhsp_manufacturer_id"><option value="0">Keiner</option>';
        foreach ($manufacturers as $manufacturer) echo '<option value="' . esc_attr($manufacturer->ID) . '" ' . selected($selected, $manufacturer->ID, false) . '>' . esc_html($manufacturer->post_title) . '</option>';
        echo '</select><p class="description">Partner sehen im Frontend ausschließlich Inhalte des zugeordneten Herstellers.</p></td></tr></table>';
    }

    public function save_user_manufacturer_field($user_id) {
        if (!current_user_can('manage_options') || !isset($_POST['abhsp_manufacturer_id'])) return;
        $manufacturer_id=absint($_POST['abhsp_manufacturer_id']);
        if ($manufacturer_id && !abhsp_safety_manufacturer_valid($manufacturer_id)) abhsp_safety_fail('Bitte einen gültigen Aufbauhersteller auswählen.');
        update_user_meta($user_id, '_abhsp_manufacturer_id', $manufacturer_id);
    }

    public function settings_menu() {
        $review_cap=current_user_can('manage_options')?'manage_options':'abh_review_content';
        add_menu_page('ABH Redaktion', 'ABH Redaktion', $review_cap, 'abhsp-dashboard', array($this, 'dashboard_page'), 'dashicons-clipboard', 28);
        add_submenu_page('abhsp-dashboard', 'Redaktionsübersicht', 'Übersicht', $review_cap, 'abhsp-dashboard', array($this, 'dashboard_page'));
        add_submenu_page('abhsp-dashboard', 'Partnerzugänge', 'Partnerzugänge', $review_cap, 'abhsp-partners', array($this, 'partner_requests_page'));
        add_options_page('ABH Solutions Plattform', 'ABH Solutions', 'manage_options', 'abhsp-settings', array($this, 'settings_page'));
        add_options_page('ABH Partnerzugänge', 'ABH Partnerzugänge', 'manage_options', 'abhsp-partners', array($this, 'partner_requests_page'));
        add_submenu_page(null, 'ABH Einreichung prüfen', 'ABH Einreichung prüfen', $review_cap, 'abhsp-review', array($this, 'review_page'));
        add_submenu_page(null, 'ABH Inhalt bearbeiten', 'ABH Inhalt bearbeiten', $review_cap, 'abhsp-edit-entry', array($this, 'editorial_edit_page'));
        add_submenu_page(null, 'ABH Hersteller bearbeiten', 'ABH Hersteller bearbeiten', $review_cap, 'abhsp-edit-manufacturer', array($this, 'manufacturer_editorial_page'));
    }

    public function dashboard_page() {
        if (!$this->can_review()) wp_die('Keine Berechtigung.');
        $pending = new WP_Query(array('post_type'=>'abh_submission','post_status'=>array('pending','publish'),'posts_per_page'=>1,'fields'=>'ids','meta_query'=>array(array('key'=>'_abhsp_review_state','value'=>'pending'))));
        $vehicles = wp_count_posts('abh_vehicle'); $updates = wp_count_posts('abh_update');
        $partners = count(get_users(array('role'=>'abh_partner','fields'=>'ID')));
        $manufacturers = get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
        $tab = sanitize_key(wp_unslash($_GET['view'] ?? 'pending'));
        if (!in_array($tab, array('pending','vehicles','news','partners'), true)) $tab = 'pending';
        $search = sanitize_text_field(wp_unslash($_GET['s'] ?? ''));
        $manufacturer_filter = absint($_GET['manufacturer'] ?? 0);
        echo '<div class="wrap abhsp-admin"><h1>ABH Redaktion</h1><p>Alle Einreichungen und veröffentlichten Inhalte zentral prüfen, korrigieren und nach Hersteller überblicken.</p>';
        echo '<div class="abhsp-admin-stats">';
        $stats = array(array('Zur Prüfung',$pending->found_posts,'pending'),array('Fahrzeuge',absint($vehicles->publish ?? 0),'vehicles'),array('Aktuelles',absint($updates->publish ?? 0),'news'),array('Partnerzugänge',$partners,'partners'));
        foreach ($stats as $stat) echo '<a class="abhsp-admin-stat" href="' . esc_url(add_query_arg('view',$stat[2],admin_url('admin.php?page=abhsp-dashboard'))) . '"><span>' . esc_html($stat[0]) . '</span><strong>' . esc_html((string)$stat[1]) . '</strong></a>';
        echo '</div><nav class="nav-tab-wrapper">';
        foreach (array('pending'=>'Freigaben','vehicles'=>'Fahrzeuge','news'=>'Aktuelles','partners'=>'Hersteller & Nutzer') as $key=>$label) echo '<a class="nav-tab ' . ($tab===$key?'nav-tab-active':'') . '" href="' . esc_url(add_query_arg('view',$key,admin_url('admin.php?page=abhsp-dashboard'))) . '">' . esc_html($label) . '</a>';
        echo '</nav>';
        if ($tab === 'partners') {
            echo '<table class="widefat striped"><thead><tr><th>Hersteller</th><th>Kontakt-E-Mail für Anfragen</th><th>Partnerkonten</th><th>Fahrzeuge</th><th>Aktuelles</th><th></th></tr></thead><tbody>';
            foreach ($manufacturers as $m) {
                $users = get_users(array('meta_key'=>'_abhsp_manufacturer_id','meta_value'=>$m->ID,'fields'=>array('ID','display_name','user_email')));
                $v = new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_query'=>array(array('key'=>'_abhsp_manufacturer_id','value'=>$m->ID))));
                $n = new WP_Query(array('post_type'=>'abh_update','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_query'=>array(array('key'=>'_abhsp_manufacturer_id','value'=>$m->ID))));
                $email = get_post_meta($m->ID,'_abhsp_email',true);
                $edit_url=add_query_arg(array('page'=>'abhsp-edit-manufacturer','manufacturer'=>$m->ID),admin_url('admin.php'));
                echo '<tr><td><strong>' . esc_html($m->post_title) . '</strong><br><small>ID ' . esc_html((string)$m->ID) . '</small></td><td>' . ($email ? '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>' : '<span style="color:#b32d2e">Noch nicht hinterlegt</span>') . '</td><td>' . esc_html((string)count($users)) . '<br><small>' . esc_html(implode(', ',array_map(function($u){return $u->display_name;},$users))) . '</small></td><td>' . esc_html((string)$v->found_posts) . '</td><td>' . esc_html((string)$n->found_posts) . '</td><td><a class="button" href="' . esc_url($edit_url) . '">Hersteller bearbeiten</a></td></tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<form method="get" class="abhsp-admin-filters"><input type="hidden" name="page" value="abhsp-dashboard"><input type="hidden" name="view" value="' . esc_attr($tab) . '"><input type="search" name="s" value="' . esc_attr($search) . '" placeholder="Titel suchen"><select name="manufacturer"><option value="0">Alle Hersteller</option>';
            foreach ($manufacturers as $m) echo '<option value="' . esc_attr((string)$m->ID) . '" ' . selected($manufacturer_filter,$m->ID,false) . '>' . esc_html($m->post_title) . '</option>';
            echo '</select><button class="button">Filtern</button></form>';
            $post_type = $tab === 'vehicles' ? 'abh_vehicle' : ($tab === 'news' ? 'abh_update' : 'abh_submission');
            $args = array('post_type'=>$post_type,'post_status'=>$tab==='pending'?array('pending','publish'):'publish','posts_per_page'=>50,'orderby'=>'date','order'=>'DESC','s'=>$search);
            if ($tab==='pending') $args['meta_query']=array(array('key'=>'_abhsp_review_state','value'=>'pending'));
            if ($manufacturer_filter) $args['meta_query'][] = array('key'=>'_abhsp_manufacturer_id','value'=>$manufacturer_filter);
            $query = new WP_Query($args);
            echo '<table class="widefat striped"><thead><tr><th>Titel / Typ</th><th>Hersteller</th><th>Eingereicht von</th><th>Status / Datum</th><th>Aktion</th></tr></thead><tbody>';
            if ($query->have_posts()) while ($query->have_posts()) { $query->the_post(); $id=get_the_ID(); $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true)); if ($tab==='pending') $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true)); $author=get_userdata(get_post_field('post_author',$id)); $kind=$post_type==='abh_submission'?(get_post_meta($id,'_abhsp_type',true)==='vehicle'?'Fahrzeug':'Aktuelles'):($post_type==='abh_vehicle'?'Fahrzeug':'Aktuelles');
                $state=$tab==='pending'?'Wartet auf Freigabe':(get_post_meta($id,'_abhsp_availability',true)?:'Veröffentlicht');
                if($tab==='vehicles' && abhsp_offer_is_active($id)) $state.=' · Angebot des Monats';
                $edit=$tab==='pending'?add_query_arg(array('page'=>'abhsp-review','submission'=>$id),admin_url('admin.php')):add_query_arg(array('page'=>'abhsp-edit-entry','entry'=>$id),admin_url('admin.php'));
                echo '<tr><td><strong>' . esc_html(get_the_title()) . '</strong><br><small>' . esc_html($kind) . '</small></td><td>' . esc_html(get_the_title($mid) ?: 'Nicht zugeordnet') . '</td><td>' . esc_html($author?$author->display_name:'Unbekannt') . '<br><small>' . esc_html($author?$author->user_email:'') . '</small></td><td>' . esc_html($state) . '<br><small>' . esc_html(get_the_date('d.m.Y H:i')) . '</small></td><td><a class="button button-primary" href="' . esc_url($edit) . '">' . ($tab==='pending'?'Prüfen':'Bearbeiten') . '</a></td></tr>';
            }
            wp_reset_postdata(); if (!$query->found_posts) echo '<tr><td colspan="5">Keine passenden Einträge gefunden.</td></tr>'; echo '</tbody></table>';
        }
        echo '</div>';
    }

    public function editorial_edit_page() {
        if (!$this->can_review()) wp_die('Keine Berechtigung.');
        $id=absint($_GET['entry']??0); $post=get_post($id);
        if (!$post || !in_array($post->post_type,array('abh_vehicle','abh_update'),true)) wp_die('Eintrag nicht gefunden.');
        $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true)); $is_vehicle=$post->post_type==='abh_vehicle';
        $fields=$is_vehicle?array('vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','application'=>'Einsatzbereich','base_vehicle'=>'Basisfahrzeug','location'=>'Standort','payload'=>'Nutzlast','availability'=>'Verfügbarkeit'):array('news_kind'=>'Themenart','event_date'=>'Termin (YYYY-MM-DD)','event_location'=>'Veranstaltungsort');
        $audit=get_post_meta($id,'_abhsp_editorial_log',true); $audit=is_array($audit)?array_reverse($audit):array();
        echo '<div class="wrap"><h1>ABH-Inhalt bearbeiten</h1>' . (isset($_GET['saved'])?'<div class="notice notice-success is-dismissible"><p>Änderungen gespeichert.</p></div>':'') . '<p><strong>Hersteller:</strong> ' . esc_html(get_the_title($mid)) . ' · <a href="' . esc_url(get_permalink($id)) . '" target="_blank" rel="noopener">Öffentliche Ansicht</a></p>';
        if($audit){echo '<div class="abhsp-editor-history"><strong>Letzte zentrale Änderungen</strong>'; foreach(array_slice($audit,0,8) as $log){$editor=get_userdata(absint($log['user_id']??0));echo '<p>'.esc_html(mysql2date('d.m.Y H:i',$log['date']??'')).' · '.esc_html($editor?$editor->display_name:'Redaktion').'</p>';} echo '</div>';}
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="abhsp-editor-form">';
        wp_nonce_field('abhsp_editorial_'.$id); echo '<input type="hidden" name="action" value="abhsp_save_editorial"><input type="hidden" name="entry" value="' . esc_attr((string)$id) . '"><table class="form-table"><tr><th><label for="title">Titel</label></th><td><input id="title" class="large-text" name="title" value="' . esc_attr($post->post_title) . '" required></td></tr><tr><th><label for="summary">Kurzbeschreibung</label></th><td><textarea id="summary" class="large-text" rows="3" name="summary">' . esc_textarea(get_post_meta($id,'_abhsp_summary',true)?:$post->post_excerpt) . '</textarea></td></tr>';
        foreach($fields as $key=>$label) {
            $value=get_post_meta($id,'_abhsp_'.$key,true);
            echo '<tr><th><label for="'.esc_attr($key).'">'.esc_html($label).'</label></th><td>';
            if ($key==='availability') echo abhsp_safety_status_select('meta[availability]',$value);
            else echo '<input class="regular-text" id="'.esc_attr($key).'" name="meta['.esc_attr($key).']" value="'.esc_attr($value).'">';
            echo '</td></tr>';
        }
        echo '<tr><th><label for="details">Beschreibung</label></th><td><textarea class="large-text" rows="9" id="details" name="details">' . esc_textarea($post->post_content) . '</textarea></td></tr><tr><th>Startseite</th><td><label><input type="checkbox" name="featured" value="1" ' . checked(get_post_meta($id,'_abhsp_featured',true)==='1',true,false) . '> Als Fahrzeug auf der Startseite zeigen (max. 6)</label><br><label><input type="checkbox" name="monthly_offer" value="1" ' . checked(abhsp_offer_is_active($id),true,false) . '> Als Angebot des Monats kennzeichnen (zentrale Verwaltung hat Vorrang)</label></td></tr></table>';
        if ($is_vehicle) {echo '<h2>Erweiterte Fahrzeugattribute</h2>'.abhsp_attr_fields('admin',abhsp_attr_prefill($id));if(current_user_can('edit_post',$id)&&current_user_can('upload_files')){echo '<h2>Fahrzeug-Bildergalerie</h2>';abhsp_detail_gallery_admin($post);}}
        if (!$is_vehicle) abhsp_news_fields($id,true);
        submit_button('Änderungen speichern'); echo '</form><p><a href="' . esc_url(admin_url('admin.php?page=abhsp-dashboard&view=' . ($is_vehicle?'vehicles':'news'))) . '">← Zurück zur Redaktion</a></p></div>';
    }

    public function save_editorial_entry() {
        $id=absint($_POST['entry']??0); $post=get_post($id);
        if (!$this->can_review() || !$post || !in_array($post->post_type,array('abh_vehicle','abh_update'),true) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce']??'')),'abhsp_editorial_'.$id)) wp_die('Speichern nicht zulässig.');
        if ($post->post_type==='abh_vehicle' && !abhsp_safety_availability_valid(wp_unslash($_POST['meta']['availability']??''))) abhsp_safety_fail('Bitte wählen Sie eine gültige Fahrzeugverfügbarkeit.');
        $extra=$post->post_type==='abh_vehicle'?abhsp_attr_post_values('admin'):array();
        wp_update_post(array('ID'=>$id,'post_title'=>sanitize_text_field(wp_unslash($_POST['title']??'')),'post_content'=>wp_kses_post(wp_unslash($_POST['details']??'')),'post_excerpt'=>sanitize_textarea_field(wp_unslash($_POST['summary']??''))));
        update_post_meta($id,'_abhsp_summary',sanitize_textarea_field(wp_unslash($_POST['summary']??'')));
        foreach((array)wp_unslash($_POST['meta']??array()) as $key=>$value) if (in_array($key,array('vehicle_type','body_type','application','base_vehicle','location','payload','availability','news_kind','event_date','event_location'),true)) update_post_meta($id,'_abhsp_'.$key,sanitize_text_field($value));
        if ($post->post_type==='abh_vehicle') { $was_featured=get_post_meta($id,'_abhsp_featured',true)==='1'; update_post_meta($id,'_abhsp_featured',!empty($_POST['featured']) && ($was_featured || $this->featured_count()<6)?'1':'0'); $this->set_monthly_offer($id,!empty($_POST['monthly_offer'])); }
        if ($post->post_type==='abh_vehicle') abhsp_attr_save($id,$extra);
        if ($post->post_type==='abh_update') abhsp_news_save($id);
        $log=get_post_meta($id,'_abhsp_editorial_log',true); $log=is_array($log)?$log:array(); $log[]=array('user_id'=>get_current_user_id(),'date'=>current_time('mysql')); update_post_meta($id,'_abhsp_editorial_log',array_slice($log,-30));
        wp_safe_redirect(add_query_arg(array('page'=>'abhsp-edit-entry','entry'=>$id,'saved'=>'1'),admin_url('admin.php'))); exit;
    }

    public function manufacturer_editorial_page() {
        if (!$this->can_review()) wp_die('Keine Berechtigung.');
        $id=absint($_GET['manufacturer']??0); $post=get_post($id);
        if (!$post || $post->post_type!=='abh_manufacturer') wp_die('Hersteller nicht gefunden.');
        echo '<div class="wrap"><h1>Herstellerprofil bearbeiten</h1>' . (isset($_GET['saved'])?'<div class="notice notice-success is-dismissible"><p>Herstellerprofil gespeichert.</p></div>':'') . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="abhsp-editor-form">';
        wp_nonce_field('abhsp_manufacturer_editorial_'.$id);
        echo '<input type="hidden" name="action" value="abhsp_save_manufacturer"><input type="hidden" name="manufacturer" value="' . esc_attr((string)$id) . '"><table class="form-table"><tr><th><label for="name">Herstellername</label></th><td><input class="regular-text" id="name" name="name" value="' . esc_attr($post->post_title) . '" required></td></tr><tr><th><label for="email">Anfragen-E-Mail</label></th><td><input class="regular-text" type="email" id="email" name="email" value="' . esc_attr(get_post_meta($id,'_abhsp_email',true)) . '"><p class="description">Fahrzeuganfragen werden an diese Adresse zugestellt.</p></td></tr><tr><th><label for="description">Beschreibung</label></th><td><textarea class="large-text" rows="5" id="description" name="description">' . esc_textarea($post->post_content) . '</textarea></td></tr><tr><th><label for="specialties">Schwerpunkte</label></th><td><textarea class="large-text" rows="3" id="specialties" name="specialties">' . esc_textarea(get_post_meta($id,'_abhsp_specialties',true)) . '</textarea></td></tr></table>';
        abhsp_maker_fields($id); submit_button('Herstellerprofil speichern'); echo '</form><p><a href="' . esc_url(admin_url('admin.php?page=abhsp-dashboard&view=partners')) . '">← Zurück zu Hersteller & Nutzer</a></p></div>';
    }

    public function save_manufacturer_editorial() {
        $id=absint($_POST['manufacturer']??0); $post=get_post($id);
        if (!$this->can_review() || !$post || $post->post_type!=='abh_manufacturer' || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce']??'')),'abhsp_manufacturer_editorial_'.$id)) wp_die('Speichern nicht zulässig.');
        wp_update_post(array('ID'=>$id,'post_title'=>sanitize_text_field(wp_unslash($_POST['name']??'')),'post_content'=>wp_kses_post(wp_unslash($_POST['description']??''))));
        update_post_meta($id,'_abhsp_email',sanitize_email(wp_unslash($_POST['email']??'')));
        update_post_meta($id,'_abhsp_specialties',sanitize_textarea_field(wp_unslash($_POST['specialties']??'')));
        abhsp_maker_save($id);
        $log=get_post_meta($id,'_abhsp_editorial_log',true); $log=is_array($log)?$log:array(); $log[]=array('user_id'=>get_current_user_id(),'date'=>current_time('mysql')); update_post_meta($id,'_abhsp_editorial_log',array_slice($log,-30));
        wp_safe_redirect(add_query_arg(array('page'=>'abhsp-edit-manufacturer','manufacturer'=>$id,'saved'=>'1'),admin_url('admin.php'))); exit;
    }

    public function register_settings() {
        register_setting('abhsp_settings', 'abhsp_moderation_email', array('sanitize_callback'=>'sanitize_email'));
        register_setting('abhsp_settings', 'abhsp_inquiry_cc', array('sanitize_callback'=>'sanitize_email'));
        register_setting('abhsp_settings','abhsp_pdf_logo_id',array('sanitize_callback'=>function($value){$id=absint($value);return $id&&wp_attachment_is_image($id)?$id:0;}));
    }

    public function settings_page() {
        $portal_page_id = absint(get_option('abhsp_portal_page_id', 0));
        $portal_url = $portal_page_id ? get_permalink($portal_page_id) : '';
        echo '<div class="wrap"><h1>ABH Solutions Plattform</h1>';
        if ($portal_url) echo '<p><strong>Herstellerportal:</strong> <a href="' . esc_url($portal_url) . '" target="_blank" rel="noopener">Portal-Seite öffnen</a> · Shortcode: <code>[abh_partnerportal]</code></p>';
        echo '<form method="post" action="options.php">';
        settings_fields('abhsp_settings');
        echo '<table class="form-table"><tr><th><label for="abhsp_moderation_email">Zentrale Freigabe-E-Mail</label></th><td><input class="regular-text" type="email" id="abhsp_moderation_email" name="abhsp_moderation_email" value="' . esc_attr(get_option('abhsp_moderation_email', get_option('admin_email'))) . '"><p class="description">Neue Fahrzeuge und Aktuelles warten immer auf die zentrale Freigabe.</p></td></tr>';
        echo '<tr><th><label for="abhsp_inquiry_cc">Kopie an ABH bei Fahrzeuganfragen (optional)</label></th><td><input class="regular-text" type="email" id="abhsp_inquiry_cc" name="abhsp_inquiry_cc" value="' . esc_attr(get_option('abhsp_inquiry_cc', '')) . '"></td></tr>';
        $logo_id=absint(get_option('abhsp_pdf_logo_id',0));echo '<tr><th>ABH-Logo für PDF-Datenblätter</th><td><div data-abh-pdf-logo><input type="hidden" name="abhsp_pdf_logo_id" value="'.esc_attr($logo_id).'"><div data-abh-pdf-logo-preview>'.($logo_id?wp_get_attachment_image($logo_id,'medium',false,array('style'=>'max-width:180px;height:auto')):'').'</div><button type="button" class="button" data-abh-pdf-logo-pick>Logo auswählen</button> <button type="button" class="button" data-abh-pdf-logo-clear>Standard verwenden</button><p class="description">Optional: Ohne Auswahl wird das WordPress-/Flatsome-Logo verwendet, soweit es lokal verfügbar ist.</p></div></td></tr></table>';
        submit_button('Einstellungen speichern'); echo '</form></div>';
    }

    public function handle_frontend_posts() {
        if (isset($_POST['abhsp_quick_status_submit'])) $this->handle_quick_status_submit();
        if (isset($_POST['abhsp_portal_submit'])) $this->handle_portal_submit();
        if (isset($_POST['abhsp_inquiry_submit'])) $this->handle_inquiry_submit();
    }

    public function protect_portal_cache() {
        if (!is_singular('page')) return;
        $page=get_queried_object();
        if (!$page || !isset($page->post_content) || !has_shortcode($page->post_content,'abh_partnerportal')) return;
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
        nocache_headers();
        do_action('litespeed_control_set_nocache','ABH Partnerportal');
    }

    public function shortcode_portal() {
        $this->assets();
        if (!is_user_logged_in()) {
            $portal_url = get_permalink();
            $dealer = is_page('haendlerportal');
            $portal_title = $dealer ? 'Willkommen im Händlerportal' : 'Willkommen im Herstellerportal';
            $portal_intro = $dealer ? 'Melden Sie sich mit Ihrem freigegebenen ABH-Partnerzugang an. Bei Fragen zu Ihrem Zugang hilft Ihnen ABH Solutions.' : 'Melden Sie sich an, um Fahrzeuge oder Aktuelles einzureichen und Ihre Inhalte zu verwalten.';
            $notice = '';
            if (isset($_GET['abhsp_registration']) && $_GET['abhsp_registration'] === 'sent') $notice = '<div class="abhsp-notice">Bitte bestätigen Sie Ihre E-Mail-Adresse über den Link, den wir Ihnen gerade geschickt haben. Danach prüft ABH Ihre Zugangs-Anfrage.</div>';
            if (isset($_GET['abhsp_verified'])) $notice = '<div class="abhsp-notice">Ihre E-Mail-Adresse ist bestätigt. ABH prüft jetzt Ihre Zugangs-Anfrage.</div>';
            $manufacturers = get_posts(array('post_type'=>'abh_manufacturer','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
            $register = '<div class="abhsp-register"><h3>Partnerzugang beantragen</h3><p>Wählen Sie Ihr Unternehmen aus. Nach E-Mail-Bestätigung schaltet ABH den Zugang persönlich frei.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="abhsp_partner_register">' . wp_nonce_field('abhsp_partner_register', '_abhsp_register_nonce', true, false) . '<label class="abhsp-field">Unternehmen<select name="manufacturer_id" required><option value="">Bitte auswählen</option>';
            foreach ($manufacturers as $manufacturer) $register .= '<option value="' . esc_attr($manufacturer->ID) . '">' . esc_html($manufacturer->post_title) . '</option>';
            $register .= '</select></label><label class="abhsp-field">Ansprechpartner<input name="contact_name" required maxlength="100" autocomplete="name"></label><label class="abhsp-field">Geschäftliche E-Mail-Adresse<input name="email" type="email" required maxlength="190" autocomplete="email"></label><label class="abhsp-field abhsp-honeypot" aria-hidden="true">Website<input name="company_website" tabindex="-1" autocomplete="off"></label><label class="abhsp-check"><input type="checkbox" name="privacy" value="1" required> Ich habe die <a href="' . esc_url(get_privacy_policy_url()) . '" target="_blank" rel="noopener">Datenschutzhinweise</a> zur Bearbeitung meiner Zugangsanfrage gelesen.</label><button class="abhsp-button" type="submit">Zugang anfragen →</button></form></div>';
            if ($dealer) $register = str_replace('<h3>Partnerzugang beantragen</h3>', '<h3>Partnerzugang beantragen</h3><p class="abhsp-notice">Für einen unternehmensbezogenen Partnerzugang wählen Sie Ihr zugeordnetes Unternehmen. Bei Fragen zu Händlerberechtigungen hilft Ihnen ABH Solutions.</p>', $register);
            return '<section class="abhsp-shell abhsp-login"><div class="abhsp-login-grid"><div class="abhsp-panel"><p class="abhsp-eyebrow">ABH PARTNERBEREICH</p><h2>' . esc_html($portal_title) . '</h2><p>' . esc_html($portal_intro) . '</p>' . $notice . wp_login_form(array('echo'=>false,'remember'=>true,'redirect'=>$portal_url)) . '<p class="abhsp-lost-password"><a href="' . esc_url(wp_lostpassword_url($portal_url)) . '">Passwort vergessen?</a></p></div>' . $register . '</div></section>';
        }
        $user = wp_get_current_user();
        $manufacturer_id = absint(get_user_meta($user->ID, '_abhsp_manufacturer_id', true));
        if (in_array('abh_partner_pending', (array)$user->roles, true)) {
            $verified = get_user_meta($user->ID, '_abhsp_email_verified', true) === '1';
            return '<section class="abhsp-shell"><div class="abhsp-notice"><strong>Ihr Partnerzugang ist noch nicht freigeschaltet.</strong><br>' . ($verified ? 'Ihre E-Mail-Adresse ist bestätigt. ABH prüft Ihre Anfrage.' : 'Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse über den Link in Ihrem Postfach.') . '</div></section>';
        }
        if (!current_user_can('manage_options') && abhsp_pm_suspended($user->ID)) {
            return '<section class="abhsp-shell"><div class="abhsp-notice abhsp-notice-error" role="alert"><strong>Ihr Partnerzugang ist derzeit gesperrt.</strong><p>Bitte wenden Sie sich an ABH Solutions, wenn Sie Fragen zu Ihrem Zugang haben.</p><a href="'.esc_url(wp_logout_url($portal_url)).'">Abmelden</a></div></section>';
        }
        if (!current_user_can('manage_options') && !abhsp_safety_partner_allowed($user,$manufacturer_id)) {
            return '<div class="abhsp-notice abhsp-notice-error">Für dieses Konto ist noch kein Herstellerprofil hinterlegt. Bitte wenden Sie sich an ABH Solutions.</div>';
        }
        $admin = current_user_can('manage_options');
        $scope = abhsp_pc_scope($user, $admin, abhsp_pc_param('abpc_scope'));
        if ($scope === null) return '<div class="abhsp-notice abhsp-notice-error">Ungültige Herstelleransicht. <a href="'.esc_url(get_permalink()).'">Zur Übersicht</a></div>';
        $manufacturer_id = $scope;
        $edit_id = absint(abhsp_pc_param('abhsp_edit'));
        $correction_id = absint(abhsp_pc_param('abhsp_correct'));
        $edit_post = $edit_id ? get_post($edit_id) : null;
        $correction_post = $correction_id ? get_post($correction_id) : null;
        if ($edit_post && (!in_array($edit_post->post_type, array('abh_vehicle','abh_update'), true) || $edit_post->post_status !== 'publish')) $edit_post = null;
        if ($edit_post && !current_user_can('manage_options') && absint(get_post_meta($edit_id, '_abhsp_manufacturer_id', true)) !== $manufacturer_id) $edit_post = null;
        if ($edit_id && !$edit_post) return '<div class="abhsp-notice abhsp-notice-error">Dieser Eintrag ist nicht verfügbar oder gehört nicht zu Ihrem Herstellerkonto.</div>';
        if ($correction_post && ($correction_post->post_type !== 'abh_submission' || !in_array($correction_post->post_status,array('pending','publish'),true) || get_post_meta($correction_id, '_abhsp_review_state', true) !== 'changes' || absint(get_post_meta($correction_id,'_abhsp_published_id',true)))) $correction_post = null;
        if ($correction_post && !current_user_can('manage_options') && absint(get_post_meta($correction_id, '_abhsp_manufacturer_id', true)) !== $manufacturer_id) $correction_post = null;
        if ($correction_id && !$correction_post) return '<div class="abhsp-notice abhsp-notice-error">Diese Rückmeldung ist nicht verfügbar oder gehört nicht zu Ihrem Herstellerkonto.</div>';
        if ($edit_post && $correction_post) return '<div class="abhsp-notice abhsp-notice-error">Bitte öffnen Sie jeweils nur einen Eintrag zur Bearbeitung.</div>';
        if ($admin && ($edit_post || $correction_post)) {
            $manufacturer_id=absint(get_post_meta($edit_post?$edit_id:$correction_id,'_abhsp_manufacturer_id',true));
            if (!abhsp_safety_manufacturer_valid($manufacturer_id)) return '<div class="abhsp-notice abhsp-notice-error">Dieser Alt-Eintrag hat keine gültige Herstellerzuordnung. Bitte in der Redaktion klären.</div>';
            $scope=$manufacturer_id;
        }
        $new_type=abhsp_pc_param('abpc_new');
        if (!in_array($new_type,array('vehicle','news'),true) || isset($_GET['abhsp_sent'])) $new_type='';
        $wizard_open=(bool)($edit_post || $correction_post || $new_type);
        $type = $correction_post ? get_post_meta($correction_id, '_abhsp_type', true) : ($edit_post ? ($edit_post->post_type === 'abh_vehicle' ? 'vehicle' : 'news') : $new_type);
        $prefill = array();
        if ($correction_post) {
            $data = get_post_meta($correction_id, '_abhsp_payload', true);
            $data = is_array($data) ? $data : array();
            $prefill = array_merge($data, array(
                'content_type'=>$type,
                'title'=>$correction_post->post_title,
                'summary'=>get_post_meta($correction_id, '_abhsp_summary', true),
                'details'=>$data['details'] ?? '',
                'feature_home'=>!empty($data['feature_home']),
                'offer_month'=>!empty($data['offer_month']),
            ));
        } elseif ($edit_post) {
            $prefill = array(
                'content_type'=>$type,
                'title'=>$edit_post->post_title,
                'summary'=>get_post_meta($edit_id, '_abhsp_summary', true) ?: $edit_post->post_excerpt,
                'details'=>$edit_post->post_content,
                'vehicle_type'=>get_post_meta($edit_id, '_abhsp_vehicle_type', true),
                'body_type'=>get_post_meta($edit_id, '_abhsp_body_type', true),
                'application'=>get_post_meta($edit_id, '_abhsp_application', true),
                'base_vehicle'=>get_post_meta($edit_id, '_abhsp_base_vehicle', true),
                'location'=>get_post_meta($edit_id, '_abhsp_location', true),
                'payload'=>get_post_meta($edit_id, '_abhsp_payload', true),
                'availability'=>get_post_meta($edit_id, '_abhsp_availability', true),
                'news_kind'=>get_post_meta($edit_id, '_abhsp_news_kind', true) ?: 'other',
                'event_date'=>get_post_meta($edit_id, '_abhsp_event_date', true),
                'event_location'=>get_post_meta($edit_id, '_abhsp_event_location', true),
                'feature_home'=>get_post_meta($edit_id, '_abhsp_featured', true) === '1',
                'offer_month'=>abhsp_offer_is_active($edit_id),
            );
        }
        if ($type==='vehicle') $prefill=array_merge(abhsp_attr_prefill($edit_post?$edit_post->ID:($correction_post?absint(get_post_meta($correction_id,'_abhsp_target_id',true)):0)),$prefill);
        $notice = isset($_GET['abhsp_sent']) ? '<div class="abhsp-notice">Ihre Einreichung wurde an die zentrale Redaktion übermittelt. Die bestehende Veröffentlichung bleibt bis zur Freigabe unverändert.</div>' : '';
        if (isset($_GET['abhsp_status_same'])) $notice = '<div class="abhsp-notice">Dieser Status ist bereits hinterlegt. Es wurde keine neue Einreichung erstellt.</div>';
        wp_enqueue_style('abhsp-partner-center', ABHSP_URL.'assets/partner-center.css', array('abhsp-platform'), ABHSP_VERSION);
        wp_enqueue_script('abhsp-offer-quality', ABHSP_URL.'assets/offer-quality.js', array('abhsp-platform'), ABHSP_VERSION, true);
        ob_start();
        echo '<section class="abhsp-shell abhsp-portal abpc" data-abpc-user="'.esc_attr($user->ID).'">';
        abhsp_pc_render($scope,$admin,$notice,$wizard_open);
        if (!$wizard_open) { echo '</section>'; return ob_get_clean(); }
        echo '<div class="abpc-wizard-top"><a class="abpc-link" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>'overview'))).'">← Zurück zur Übersicht</a></div>';
        if ($correction_post && get_post_meta($correction_id,'_abhsp_status_only',true)==='1') {
            $correction_mid=absint(get_post_meta($correction_id,'_abhsp_manufacturer_id',true));
            $correction_target=absint(get_post_meta($correction_id,'_abhsp_target_id',true));
            $vehicle=abhsp_safety_target($correction_target,'vehicle',$correction_mid);
            if (!$vehicle) { echo '<p class="abhsp-notice abhsp-notice-error">Das ursprüngliche Fahrzeug ist nicht mehr verfügbar. Bitte kontaktieren Sie ABH.</p></section>'; return ob_get_clean(); }
            echo '<form id="abhsp-neueinreichung" class="abhsp-panel" method="post"><h3>Statuskorrektur einreichen</h3><p>'.esc_html($vehicle->post_title).' – nur die Verfügbarkeit wird geändert.</p>';
            wp_nonce_field('abhsp_portal_submit','abhsp_portal_nonce');
            echo '<input type="hidden" name="abhsp_portal_submit" value="1"><input type="hidden" name="content_type" value="vehicle"><input type="hidden" name="target_id" value="'.esc_attr($correction_target).'"><input type="hidden" name="resubmission_id" value="'.esc_attr($correction_id).'"><input type="hidden" name="abhsp_correction_revision" value="'.esc_attr(abhsp_safety_revision($correction_id)).'"><label class="abhsp-field">Verfügbarkeit '.abhsp_safety_status_select('availability',$prefill['availability']??'').'</label><label class="abhsp-check"><input type="checkbox" name="privacy" value="1" required> Ich bestätige die Änderung.</label><button class="abhsp-button" type="submit">Korrektur erneut einreichen →</button></form></section>';
            return ob_get_clean();
        }
        $form_title = $correction_post ? 'Korrektur einreichen' : ($edit_post ? 'Änderung einreichen' : 'Neuen Eintrag erstellen');
        $form_intro = $correction_post ? 'Überarbeiten Sie die angefragten Punkte. Ihre Ergänzung wird erneut zentral geprüft.' : ($edit_post ? 'Ihre Änderung wird zentral geprüft. Die aktuelle Veröffentlichung bleibt bis zur Freigabe bestehen.' : 'Der Wizard führt Sie durch die Eingabe. Vor der Veröffentlichung prüft die zentrale Redaktion Ihre Angaben.');
        $prefill_json = esc_attr(wp_json_encode($prefill));
        $draft_key = 'abhsp-draft-' . absint($user->ID) . '-' . absint($edit_post ? $edit_post->ID : 0) . '-' . absint($correction_post ? $correction_post->ID : 0);
        if (!$edit_post && !$correction_post) $draft_key .= '-'.absint($scope).'-'.$type;
        echo '<form id="abhsp-neueinreichung" class="abhsp-panel abhsp-wizard" method="post" enctype="multipart/form-data" data-step="1" data-prefill="' . $prefill_json . '" data-draft-key="' . esc_attr($draft_key) . '">';
        wp_nonce_field('abhsp_portal_submit', 'abhsp_portal_nonce');
        echo '<input type="hidden" name="abhsp_portal_submit" value="1"><input type="hidden" name="target_id" value="' . esc_attr($correction_post ? absint(get_post_meta($correction_id, '_abhsp_target_id', true)) : ($edit_post ? $edit_post->ID : 0)) . '"><input type="hidden" name="resubmission_id" value="' . esc_attr($correction_post ? $correction_id : 0) . '"><div class="abhsp-wizard-title"><div><p class="abhsp-eyebrow">INHALTSPFLEGE</p><h3>' . esc_html($form_title) . '</h3><p>' . esc_html($form_intro) . '</p></div>';
        echo '<a class="abhsp-text-link" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>'overview'))).'">Abbrechen</a>';
        echo '</div><div class="abhsp-progress" aria-live="polite"><div class="abhsp-progress-track"><span class="abhsp-progress-fill"></span></div><p class="abhsp-progress-label">Schritt 1 von 4 · Grunddaten</p></div>';
        echo abhsp_wizard_steps($type);
        echo '<div class="abhsp-wizard-step" data-step-panel="1"><h3>Grunddaten und Kurzbeschreibung</h3><p class="abhsp-step-help">Ein guter Titel und eine klare Kurzbeschreibung sind die Grundlage Ihres Eintrags.</p>';
        if ($correction_post) echo '<input type="hidden" name="abhsp_correction_revision" value="'.esc_attr(abhsp_safety_revision($correction_id)).'">';
        if ($edit_post) echo '<input type="hidden" name="abhsp_target_revision" value="'.esc_attr(abhsp_safety_target_revision($edit_post->ID)).'">';
        if (current_user_can('manage_options') && !$edit_post && !$correction_post) {
            echo '<label class="abhsp-field">Aufbauhersteller (Pflichtfeld)<select name="abhsp_entry_manufacturer" required><option value="">Bitte auswählen</option>';
            foreach(get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC')) as $m) echo '<option value="'.esc_attr($m->ID).'"'.selected($manufacturer_id,$m->ID,false).'>'.esc_html($m->post_title).'</option>';
            echo '</select></label>';
        }
        echo '<label class="abhsp-field" for="abhsp_content_type">Inhaltstyp<select id="abhsp_content_type" name="content_type_select" required ' . ($edit_post || $correction_post || $new_type ? 'disabled' : '') . '><option value="">Bitte auswählen</option><option value="vehicle" ' . selected($type,'vehicle',false) . '>Fahrzeug für den ABH-Fahrzeugfinder</option><option value="news" ' . selected($type,'news',false) . '>Aktuelles für die Hersteller-Sektion</option></select></label><input type="hidden" name="content_type" value="' . esc_attr($type) . '">';
        echo '<div class="abhsp-form-grid"><div><label class="abhsp-field">Titel<input id="abhsp_title" name="title" required maxlength="120" value="' . esc_attr($prefill['title'] ?? '') . '" placeholder="Zum Beispiel: Kühlfahrzeug auf Basis MAN TGE"><small>Ein klarer Titel hilft Interessenten, Ihr Angebot sofort einzuordnen.</small></label></div><div><label class="abhsp-field">Kurzbeschreibung<textarea id="abhsp_summary" name="summary" rows="3" maxlength="500" required placeholder="Was zeichnet Ihr Angebot oder Ihre Neuigkeit aus?">' . esc_textarea($prefill['summary'] ?? '') . '</textarea><button type="button" class="abhsp-text-button" data-abh-suggest-copy>Textvorschlag erstellen</button><small>Der Vorschlag lässt sich frei bearbeiten und wird nicht automatisch veröffentlicht.</small></div></div></div>';
        echo '<div class="abhsp-wizard-step" data-step-panel="2" hidden><h3>Daten und Beschreibung</h3><p class="abhsp-step-help">Ergänzen Sie die passenden Daten. Pflichtangaben sind gekennzeichnet.</p>';
        echo '<fieldset class="abhsp-fieldset abhsp-vehicle-fields" disabled><legend>Fahrzeugprofil</legend><div class="abhsp-form-grid"><label class="abhsp-field">Fahrzeugart<input name="vehicle_type" list="abhw-options-vehicle_type" autocomplete="off" required placeholder="z. B. Kastenwagen, Pritsche"><datalist id="abhw-options-vehicle_type"><option value="Kastenwagen"></option><option value="Transporter"></option><option value="Pritsche"></option><option value="Lkw"></option><option value="Anhänger"></option><option value="Sattelauflieger"></option><option value="Fahrgestell"></option></datalist><small>Aus Vorschlägen wählen oder eigenen Wert eingeben.</small></label><label class="abhsp-field">Aufbauart<input name="body_type" list="abhw-options-body_type" autocomplete="off" required placeholder="z. B. Kühlkoffer, Regalsystem"><datalist id="abhw-options-body_type"><option value="Kühlkoffer"></option><option value="Trockenfrachtkoffer"></option><option value="Regalsystem"></option><option value="Pritschenaufbau"></option><option value="Kipper"></option><option value="Werkstattausbau"></option><option value="Kofferaufbau"></option><option value="Sonderaufbau"></option></datalist><small>Aus Vorschlägen wählen oder eigenen Wert eingeben.</small></label><label class="abhsp-field">Einsatzbereich<input name="application" list="abhw-options-application" autocomplete="off" required placeholder="z. B. Lebensmittel- oder Pharmalogistik"><datalist id="abhw-options-application"><option value="Lebensmittellogistik"></option><option value="Pharmalogistik"></option><option value="Handwerk"></option><option value="Service und Montage"></option><option value="Bau und Gewerbe"></option><option value="Stückguttransport"></option><option value="Kommunalbetrieb"></option><option value="Kurier- und Paketdienst"></option></datalist><small>Aus Vorschlägen wählen oder eigenen Wert eingeben.</small></label><label class="abhsp-field">Basisfahrzeug<input name="base_vehicle" list="abhw-options-base_vehicle" autocomplete="off" placeholder="z. B. MAN TGE"><datalist id="abhw-options-base_vehicle"><option value="MAN TGE"></option><option value="Mercedes-Benz Sprinter"></option><option value="Mercedes-Benz Vito"></option><option value="VW Crafter"></option><option value="VW Transporter"></option><option value="Ford Transit"></option><option value="Iveco Daily"></option><option value="Renault Master"></option><option value="Fiat Ducato"></option><option value="Opel Movano"></option><option value="Peugeot Boxer"></option><option value="Citroën Jumper"></option></datalist><small>Aus Vorschlägen wählen oder eigenen Wert eingeben.</small></label><label class="abhsp-field">Standort<input name="location" placeholder="Ort oder PLZ"></label><label class="abhsp-field">Nutzlast<input name="payload" placeholder="z. B. 820 kg"></label><label class="abhsp-field">Verfügbarkeit<select name="availability" required><option value="">Bitte auswählen</option><option value="available">Sofort verfügbar</option><option value="on_request">Auf Anfrage</option><option value="preparing">In Vorbereitung</option><option value="reserved">Reserviert</option><option value="sold">Verkauft</option></select></label></div>' . abhsp_wizard_attribute_groups($prefill) . '</fieldset>';
        echo '<fieldset class="abhsp-fieldset abhsp-news-fields" disabled><legend>Details zu Aktuelles</legend><div class="abhsp-form-grid"><label class="abhsp-field">Thema<select name="news_kind"><option value="novelty">Neuheit</option><option value="trade_fair">Messe / Hausmesse</option><option value="event">Veranstaltung</option><option value="sale_of_month">Verkauf des Monats</option><option value="other">Sonstige Nachricht</option></select></label><label class="abhsp-field">Termin (falls zutreffend)<input type="date" name="event_date"></label><label class="abhsp-field">Ort (falls zutreffend)<input name="event_location" placeholder="Ort oder Messegelände"></label></div></fieldset>';
        echo '<label class="abhsp-field abhsp-details-field">Weitere Informationen<textarea name="details" rows="5" placeholder="Technische Besonderheiten, Zusatzinformationen oder Hinweise. Bitte keine Preise eintragen.">' . esc_textarea($prefill['details'] ?? '') . '</textarea><small>Preise werden nicht veröffentlicht. Interessenten fragen direkt beim Hersteller an.</small></label>';
        echo '</div><div class="abhsp-wizard-step" data-step-panel="3" hidden><h3>Bilder und Medien</h3><p class="abhsp-step-help">Ein aussagekräftiges Hauptbild und passende Fotos machen Ihren Eintrag verständlicher. Bilder sind optional.</p>';
        echo '<fieldset class="abhsp-fieldset abhsp-vehicle-fields" disabled><legend>Fahrzeugbilder</legend><div class="abhw-media">'.abhsp_wizard_main_image($edit_post?$edit_post->ID:0,$correction_post?$correction_post->ID:0,'vehicle').abhsp_wizard_media_fields($edit_post?$edit_post->ID:0,$correction_post?$correction_post->ID:0).'</div></fieldset>';
        echo '<fieldset class="abhsp-fieldset abhsp-news-fields" disabled><legend>Beitragsbild</legend><div class="abhw-media">'.abhsp_wizard_main_image($edit_post?$edit_post->ID:0,$correction_post?$correction_post->ID:0,'news').'</div></fieldset></div>';
        echo '<div class="abhsp-wizard-step" data-step-panel="4" hidden><h3>Vorschau und Freigabe</h3><p class="abhsp-step-help">Prüfen Sie Ihre Angaben. Die Vorschau zeigt den Inhalt, nicht das endgültige Layout der öffentlichen Detailseite.</p><div class="abhsp-preview"><p class="abhsp-eyebrow" data-preview-type>VORSCHAU</p><h4 data-preview-title>Ihr Titel erscheint hier</h4><p data-preview-summary>Ihre Kurzbeschreibung erscheint hier.</p><div data-preview-facts></div><div class="abhw-review-media" data-abhw-review-media></div><div class="abhw-review-details" data-abhw-review-details></div></div>';
        echo '<section class="abhq-panel" data-abh-quality hidden><h4>Qualität Ihres Fahrzeugangebots</h4><p>Diese Empfehlungen helfen bei der vollständigen Darstellung. Sie ändern weder Pflichtfelder noch die Freigabe.</p><strong data-abh-quality-score>0 / 100</strong><progress max="100" value="0" aria-label="Angebotsvollständigkeit"></progress><ul data-abh-quality-list></ul><small>Die Bewertung prüft die Vollständigkeit, nicht die fachliche Richtigkeit oder Bildqualität.</small></section>';
        echo '<div class="abhw-confirm"><h4>Veröffentlichung vorschlagen</h4><p>ABH prüft die Angaben und Bilder. Bestehende Einträge bleiben bis zur Freigabe unverändert.</p>';
        echo '<label class="abhsp-check abhsp-feature-home"><input type="checkbox" name="feature_home" value="1" ' . checked(!empty($prefill['feature_home']), true, false) . '> <span class="abhw-choice-copy"><strong>Für die Startseite vormerken</strong><small>Maximal sechs Fahrzeuge; Auswahl durch ABH.</small></span></label>';
        echo '<label class="abhsp-check abhsp-monthly-offer"><input type="checkbox" name="offer_month" value="1" ' . checked(!empty($prefill['offer_month']), true, false) . '> <span class="abhw-choice-copy"><strong>Als Angebot des Monats vorschlagen</strong><small>Die Redaktion entscheidet. Das Angebot endet automatisch zum Monatsende.</small></span></label>';
        echo '<label class="abhsp-check"><input type="checkbox" name="privacy" value="1" required> <span class="abhw-choice-copy"><strong>Ich bestätige die Veröffentlichung.</strong><small>Die Angaben sind korrekt und die erforderlichen Bildrechte liegen vor.</small></span></label></div></div>';
        echo '<div class="abhsp-wizard-actions"><button class="abhsp-button abhsp-step-back" type="button" data-abh-back hidden>← Zurück</button><button class="abhsp-button abhsp-step-next" type="button" data-abh-next>Weiter →</button><button class="abhsp-button abhsp-step-submit" type="submit" hidden>' . esc_html($correction_post ? 'Korrektur erneut einreichen →' : ($edit_post ? 'Änderung zur Freigabe senden →' : 'Zur zentralen Freigabe senden →')) . '</button></div><div class="abhsp-autosave" aria-live="polite"><span data-abh-autosave-status>Textentwurf wird lokal gespeichert. Neue Bilddateien müssen nach dem Neuladen erneut ausgewählt werden.</span><button type="button" class="abhsp-text-button" data-abh-restore-draft hidden>Gespeicherten Entwurf laden</button><button type="button" class="abhsp-text-button" data-abh-clear-draft>Entwurf verwerfen</button></div><p class="abhsp-wizard-footnote">Sie erhalten eine E-Mail, sobald Ihre Einreichung geprüft wurde.</p></form></section>';
        return ob_get_clean();
    }

    public function handle_partner_registration() {
        if (!isset($_POST['_abhsp_register_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_abhsp_register_nonce'])), 'abhsp_partner_register')) wp_die('Sicherheitsprüfung fehlgeschlagen. Bitte laden Sie die Seite neu.');
        if (!empty($_POST['company_website'])) wp_die('Die Anfrage konnte nicht verarbeitet werden.');
        if (empty($_POST['privacy'])) wp_die('Bitte bestätigen Sie die Datenschutzhinweise.');
        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $rate_key = 'abhsp_partner_reg_' . md5($ip);
        $rate = (int)get_transient($rate_key);
        if ($rate >= 5) wp_die('Zu viele Anfragen. Bitte versuchen Sie es später erneut.');
        set_transient($rate_key, $rate + 1, HOUR_IN_SECONDS);

        $manufacturer_id = absint($_POST['manufacturer_id'] ?? 0);
        $manufacturer = get_post($manufacturer_id);
        $name = sanitize_text_field(wp_unslash($_POST['contact_name'] ?? ''));
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        if (!abhsp_safety_manufacturer_valid($manufacturer_id) || !$name || !is_email($email)) wp_die('Bitte prüfen Sie Unternehmen, Ansprechpartner und E-Mail-Adresse.');
        if (email_exists($email)) wp_die('Für diese E-Mail-Adresse besteht bereits ein Konto. Nutzen Sie bitte den Login oder die Passwort-zurücksetzen-Funktion.');

        $login = sanitize_user('abhp_' . strtolower(str_replace(array('@','.','+'), '_', $email)), true);
        $login = substr($login, 0, 45) . '_' . strtolower(wp_generate_password(6, false, false));
        $user_id = wp_create_user($login, wp_generate_password(40, true, true), $email);
        if (is_wp_error($user_id)) wp_die('Das Konto konnte nicht angelegt werden. Bitte prüfen Sie die Angaben oder wenden Sie sich an ABH.');
        $user = new WP_User($user_id);
        $user->set_role('abh_partner_pending');
        wp_update_user(array('ID'=>$user_id,'display_name'=>$name,'first_name'=>$name));
        update_user_meta($user_id, '_abhsp_manufacturer_id', $manufacturer_id);
        update_user_meta($user_id, '_abhsp_contact_name', $name);
        update_user_meta($user_id, '_abhsp_privacy_accepted_at', current_time('mysql'));
        update_user_meta($user_id, '_abhsp_email_verified', '0');
        update_user_meta($user_id, '_abhsp_access_state', 'email_pending');
        $token = wp_generate_password(40, false, false);
        update_user_meta($user_id, '_abhsp_email_token_hash', wp_hash($token, 'abhsp_partner_email'));
        update_user_meta($user_id, '_abhsp_email_token_expires', time() + DAY_IN_SECONDS);
        $verify_url = add_query_arg(array('action'=>'abhsp_verify_partner','uid'=>$user_id,'token'=>$token), admin_url('admin-post.php'));
        $subject = 'Bitte bestätigen Sie Ihre E-Mail-Adresse für das ABH Partnerportal';
        $body = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · PARTNERPORTAL</div><div style="padding:24px;border:1px solid #e3e9f0"><h2>Bitte E-Mail-Adresse bestätigen</h2><p>Guten Tag ' . esc_html($name) . ',</p><p>Sie haben einen Partnerzugang für <strong>' . esc_html($manufacturer->post_title) . '</strong> angefragt. Bitte bestätigen Sie Ihre E-Mail-Adresse innerhalb von 24 Stunden.</p><p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($verify_url) . '">E-Mail-Adresse bestätigen</a></p><p>ABH prüft anschließend Ihre Anfrage und informiert Sie über die Freischaltung.</p></div></div>';
        $this->send_html_mail($email, $subject, $body);
        $portal_url = get_permalink(absint(get_option('abhsp_portal_page_id', 0))) ?: home_url('/');
        wp_safe_redirect(add_query_arg('abhsp_registration', 'sent', $portal_url));
        exit;
    }

    public function verify_partner_email() {
        $user_id = absint($_GET['uid'] ?? 0);
        $token = sanitize_text_field(wp_unslash($_GET['token'] ?? ''));
        $lock=abhsp_safety_lock('partner',$user_id);
        clean_user_cache($user_id);
        $user = $user_id ? get_user_by('id', $user_id) : false;
        $stored = $user ? (string)get_user_meta($user_id, '_abhsp_email_token_hash', true) : '';
        $expires = $user ? absint(get_user_meta($user_id, '_abhsp_email_token_expires', true)) : 0;
        if (!$user || !in_array('abh_partner_pending',(array)$user->roles,true) || get_user_meta($user_id,'_abhsp_access_state',true)!=='email_pending' || !abhsp_safety_manufacturer_valid(get_user_meta($user_id,'_abhsp_manufacturer_id',true)) || !$stored || !$token || $expires < time() || !hash_equals($stored, wp_hash($token, 'abhsp_partner_email'))) wp_die('Der Bestätigungslink ist ungültig oder abgelaufen. Bitte fordern Sie einen neuen Partnerzugang an.');
        update_user_meta($user_id, '_abhsp_email_verified', '1');
        update_user_meta($user_id, '_abhsp_access_state', 'approval_pending');
        delete_user_meta($user_id, '_abhsp_email_token_hash');
        delete_user_meta($user_id, '_abhsp_email_token_expires');
        $manufacturer_id = absint(get_user_meta($user_id, '_abhsp_manufacturer_id', true));
        $moderation = sanitize_email(get_option('abhsp_moderation_email', get_option('admin_email')));
        $review_url = admin_url('admin.php?page=abhsp-partners');
        $this->send_html_mail($moderation, 'E-Mail bestätigt: ABH Partnerzugang prüfen', '<p>Der Ansprechpartner <strong>' . esc_html($user->display_name) . '</strong> für <strong>' . esc_html(get_the_title($manufacturer_id)) . '</strong> hat seine E-Mail-Adresse bestätigt.</p><p><a href="' . esc_url($review_url) . '">Partnerzugang prüfen</a></p>');
        $portal_url = get_permalink(absint(get_option('abhsp_portal_page_id', 0))) ?: home_url('/');
        $lock->release();
        wp_safe_redirect(add_query_arg('abhsp_verified', '1', $portal_url));
        exit;
    }

    public function partner_requests_page() {
        if (!$this->can_review()) wp_die('Keine Berechtigung.');
        $users = get_users(array('role'=>'abh_partner_pending','number'=>200,'orderby'=>'registered','order'=>'ASC'));
        echo '<div class="wrap"><h1>ABH Partnerzugänge</h1><p>Geprüfte E-Mail-Adressen können hier für das jeweilige Herstellerprofil freigeschaltet werden.</p><table class="widefat striped"><thead><tr><th>Kontakt</th><th>Unternehmen</th><th>E-Mail</th><th>E-Mail-Status</th><th>Anfrage</th><th>Aktion</th></tr></thead><tbody>';
        if (!$users) echo '<tr><td colspan="6">Keine offenen Zugangs-Anfragen.</td></tr>';
        foreach ($users as $user) {
            $manufacturer_id = absint(get_user_meta($user->ID, '_abhsp_manufacturer_id', true));
            $verified = get_user_meta($user->ID, '_abhsp_email_verified', true) === '1';
            echo '<tr><td>' . esc_html(get_user_meta($user->ID, '_abhsp_contact_name', true) ?: $user->display_name) . '</td><td>' . esc_html(get_the_title($manufacturer_id)) . '</td><td><a href="mailto:' . esc_attr($user->user_email) . '">' . esc_html($user->user_email) . '</a></td><td>' . esc_html($verified ? 'Bestätigt' : 'Ausstehend') . '</td><td>' . esc_html(mysql2date('d.m.Y H:i', $user->user_registered)) . '</td><td>';
            if ($verified) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin-right:6px">';
                wp_nonce_field('abhsp_partner_decision_' . $user->ID);
                echo '<input type="hidden" name="action" value="abhsp_partner_decision"><input type="hidden" name="user_id" value="' . esc_attr($user->ID) . '"><input type="hidden" name="decision" value="approve"><button class="button button-primary">Freischalten</button></form>';
            } else {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin-right:6px">';
                wp_nonce_field('abhsp_partner_decision_' . $user->ID);
                echo '<input type="hidden" name="action" value="abhsp_partner_decision"><input type="hidden" name="user_id" value="' . esc_attr($user->ID) . '"><input type="hidden" name="decision" value="resend"><button class="button">Bestätigungslink erneut senden</button></form>';
            }
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block">';
            wp_nonce_field('abhsp_partner_decision_' . $user->ID);
            echo '<input type="hidden" name="action" value="abhsp_partner_decision"><input type="hidden" name="user_id" value="' . esc_attr($user->ID) . '"><input type="hidden" name="decision" value="reject"><button class="button">Ablehnen</button></form></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    public function handle_partner_decision() {
        if (!$this->can_review()) wp_die('Keine Berechtigung.');
        $user_id = absint($_POST['user_id'] ?? 0);
        $decision = sanitize_key(wp_unslash($_POST['decision'] ?? ''));
        if (!$user_id || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'abhsp_partner_decision_' . $user_id)) wp_die('Sicherheitsprüfung fehlgeschlagen.');
        $lock=abhsp_safety_lock('partner',$user_id);
        clean_user_cache($user_id);
        $user = get_user_by('id', $user_id);
        if (!$user || !in_array('abh_partner_pending', (array)$user->roles, true)) wp_die('Diese Anfrage ist nicht mehr offen.');
        $manufacturer_id = absint(get_user_meta($user_id, '_abhsp_manufacturer_id', true));
        if ($decision === 'approve') {
            if (!abhsp_safety_manufacturer_valid($manufacturer_id)) abhsp_safety_fail('Kein gültiger Aufbauhersteller zugeordnet.');
            if (get_user_meta($user_id, '_abhsp_email_verified', true) !== '1' || get_user_meta($user_id,'_abhsp_access_state',true)!=='approval_pending') wp_die('Die E-Mail-Adresse wurde noch nicht bestätigt.');
            $user->set_role('abh_partner');
            update_user_meta($user_id, '_abhsp_access_state', 'approved');
            $key = get_password_reset_key($user);
            if (!is_wp_error($key)) {
                $reset_url = network_site_url('wp-login.php?action=rp&key=' . rawurlencode($key) . '&login=' . rawurlencode($user->user_login), 'login');
                $portal_url = get_permalink(absint(get_option('abhsp_portal_page_id', 0))) ?: home_url('/');
                $body = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · PARTNERPORTAL</div><div style="padding:24px;border:1px solid #e3e9f0"><h2>Ihr Partnerzugang ist freigeschaltet</h2><p>Guten Tag ' . esc_html(get_user_meta($user_id, '_abhsp_contact_name', true) ?: $user->display_name) . ',</p><p>Ihr Zugang für <strong>' . esc_html(get_the_title($manufacturer_id)) . '</strong> wurde freigeschaltet. Legen Sie jetzt Ihr persönliches Passwort fest und melden Sie sich anschließend im Herstellerportal an.</p><p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($reset_url) . '">Passwort festlegen</a></p><p>Zum Portal: <a href="' . esc_url($portal_url) . '">' . esc_html($portal_url) . '</a></p></div></div>';
                $this->send_html_mail($user->user_email, 'Ihr ABH Partnerzugang ist freigeschaltet', $body);
            }
        } elseif ($decision === 'reject') {
            $user->set_role('subscriber');
            update_user_meta($user_id, '_abhsp_access_state', 'rejected');
            delete_user_meta($user_id,'_abhsp_email_token_hash');
            delete_user_meta($user_id,'_abhsp_email_token_expires');
            $this->send_html_mail($user->user_email, 'Rückmeldung zu Ihrer ABH Partnerzugangs-Anfrage', '<p>Vielen Dank für Ihre Anfrage für das ABH Partnerportal. Der Zugang für <strong>' . esc_html(get_the_title($manufacturer_id)) . '</strong> wurde derzeit nicht freigeschaltet. Bei Rückfragen wenden Sie sich bitte an ABH Solutions.</p>');
        } elseif ($decision === 'resend' && get_user_meta($user_id, '_abhsp_email_verified', true) !== '1') {
            if (!abhsp_safety_manufacturer_valid($manufacturer_id)) abhsp_safety_fail('Kein gültiger Aufbauhersteller zugeordnet.');
            update_user_meta($user_id,'_abhsp_access_state','email_pending');
            $token = wp_generate_password(40, false, false);
            update_user_meta($user_id, '_abhsp_email_token_hash', wp_hash($token, 'abhsp_partner_email'));
            update_user_meta($user_id, '_abhsp_email_token_expires', time() + DAY_IN_SECONDS);
            $verify_url = add_query_arg(array('action'=>'abhsp_verify_partner','uid'=>$user_id,'token'=>$token), admin_url('admin-post.php'));
            $body = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · PARTNERPORTAL</div><div style="padding:24px;border:1px solid #e3e9f0"><h2>Bestätigen Sie Ihre E-Mail-Adresse</h2><p>Bitte bestätigen Sie Ihre E-Mail-Adresse für den angefragten Partnerzugang zu <strong>' . esc_html(get_the_title($manufacturer_id)) . '</strong>.</p><p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($verify_url) . '">E-Mail-Adresse bestätigen</a></p><p>Der Link ist 24 Stunden gültig.</p></div></div>';
            $this->send_html_mail($user->user_email, 'Neuer Bestätigungslink für das ABH Partnerportal', $body);
        }
        $lock->release();
        wp_safe_redirect(admin_url('admin.php?page=abhsp-partners'));
        exit;
    }

    private function handle_quick_status_submit() {
        if (!is_user_logged_in()) wp_die('Bitte melden Sie sich an.');
        $vehicle_id = absint($_POST['vehicle_id'] ?? 0);
        if (!$vehicle_id || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_quick_status_nonce'] ?? '')), 'abhsp_quick_status_' . $vehicle_id)) wp_die('Sicherheitsprüfung fehlgeschlagen.');
        $user = wp_get_current_user();
        $manufacturer_id = absint(get_user_meta($user->ID, '_abhsp_manufacturer_id', true));
        $vehicle = get_post($vehicle_id);
        if (current_user_can('manage_options')) $manufacturer_id=absint(get_post_meta($vehicle_id,'_abhsp_manufacturer_id',true));
        if (!abhsp_safety_target($vehicle_id,'vehicle',$manufacturer_id) || (!current_user_can('manage_options') && !abhsp_safety_partner_allowed($user,$manufacturer_id))) abhsp_safety_fail('Dieses Fahrzeug ist nicht verfügbar oder gehört nicht zu Ihrem Partnerkonto.');
        $availability = wp_unslash($_POST['availability'] ?? '');
        if (!abhsp_safety_availability_valid($availability)) abhsp_safety_fail('Bitte wählen Sie einen gültigen Fahrzeugstatus.');
        if ($availability === get_post_meta($vehicle_id, '_abhsp_availability', true)) {
            $referer = wp_get_referer() ?: get_permalink(absint(get_option('abhsp_portal_page_id', 0)));
            wp_safe_redirect(add_query_arg('abhsp_status_same', '1', $referer));
            exit;
        }
        $summary = get_post_meta($vehicle_id, '_abhsp_summary', true) ?: $vehicle->post_excerpt;
        $payload = array();
        foreach (array('vehicle_type','body_type','application','base_vehicle','location','payload') as $key) $payload[$key] = get_post_meta($vehicle_id, '_abhsp_' . $key, true);
        $payload['availability'] = $availability;
        $payload['previous_availability']=get_post_meta($vehicle_id,'_abhsp_availability',true);
        $payload['summary'] = $summary;
        $payload['details'] = $vehicle->post_content;
        $payload['feature_home'] = $availability === 'sold' ? 0 : (get_post_meta($vehicle_id, '_abhsp_featured', true) === '1' ? 1 : 0);
        $payload['offer_month'] = $availability !== 'sold' && abhsp_offer_is_active($vehicle_id) ? 1 : 0;
        $submission_id = wp_insert_post(array('post_type'=>'abh_submission','post_status'=>'pending','post_title'=>$vehicle->post_title,'post_content'=>$vehicle->post_content,'post_author'=>$user->ID), true);
        if (is_wp_error($submission_id)||!$submission_id) wp_die('Die Statusänderung konnte nicht gespeichert werden.');
        update_post_meta($submission_id, '_abhsp_type', 'vehicle');
        update_post_meta($submission_id, '_abhsp_manufacturer_id', $manufacturer_id);
        update_post_meta($submission_id, '_abhsp_target_id', $vehicle_id);
        update_post_meta($submission_id, '_abhsp_action', 'update');
        update_post_meta($submission_id, '_abhsp_payload', $payload);
        update_post_meta($submission_id, '_abhsp_summary', $summary);
        update_post_meta($submission_id, '_abhsp_image_id', get_post_thumbnail_id($vehicle_id));
        update_post_meta($submission_id, '_abhsp_review_state', 'pending');
        update_post_meta($submission_id,'_abhsp_status_only','1');
        abhsp_safety_touch_revision($submission_id);
        $this->append_review_log($submission_id, 'submitted', 'Statusänderung eingereicht.');
        $portal_url = get_permalink(absint(get_option('abhsp_portal_page_id', 0))) ?: home_url('/');
        update_post_meta($submission_id, '_abhsp_portal_url', $portal_url);
        $moderation = sanitize_email(get_option('abhsp_moderation_email', get_option('admin_email')));
        $review_url = admin_url('admin.php?page=abhsp-review&submission=' . absint($submission_id));
        $subject = 'Fahrzeugstatus zur ABH-Freigabe: ' . $vehicle->post_title;
        $status_labels = array('available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert','sold'=>'Verkauft');
        $body = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · STATUSÄNDERUNG</div><div style="padding:24px;border:1px solid #e3e9f0"><p>Ein Hersteller möchte den Fahrzeugstatus ändern.</p><p><strong>Fahrzeug:</strong> ' . esc_html($vehicle->post_title) . '<br><strong>Hersteller:</strong> ' . esc_html(get_the_title($manufacturer_id)) . '<br><strong>Neuer Status:</strong> ' . esc_html($status_labels[$availability] ?? $availability) . '</p><p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($review_url) . '">Status prüfen</a></p></div></div>';
        $this->send_html_mail($moderation, $subject, $body);
        $this->send_html_mail($user->user_email, 'Statusänderung wurde zur Prüfung eingereicht', '<p>Ihre Statusänderung für <strong>' . esc_html($vehicle->post_title) . '</strong> wurde an ABH übermittelt. Der öffentliche Status bleibt bis zur Freigabe unverändert.</p>');
        $referer = wp_get_referer() ?: $portal_url;
        wp_safe_redirect(add_query_arg('abhsp_sent', '1', remove_query_arg(array('abhsp_edit','abhsp_correct'), $referer)));
        exit;
    }

    private function handle_portal_submit() {
        if (!isset($_POST['abhsp_portal_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_portal_nonce'])), 'abhsp_portal_submit')) wp_die('Sicherheitsprüfung fehlgeschlagen.');
        if (!is_user_logged_in()) wp_die('Bitte melden Sie sich an.');
        $user = wp_get_current_user();
        $manufacturer_id = absint(get_user_meta($user->ID, '_abhsp_manufacturer_id', true));
        if (!current_user_can('manage_options') && !abhsp_safety_partner_allowed($user,$manufacturer_id)) abhsp_safety_fail('Kein gültiger Herstellerzugriff hinterlegt.');
        $type = sanitize_key(wp_unslash($_POST['content_type'] ?? ''));
        if (!in_array($type, array('vehicle','news'), true)) wp_die('Bitte wählen Sie einen Inhaltstyp.');
        $target_id = absint($_POST['target_id'] ?? 0);
        $resubmission_id = absint($_POST['resubmission_id'] ?? 0);
        $correction_lock=null;
        if ($resubmission_id) { $correction_lock=abhsp_safety_lock('submission',$resubmission_id); abhsp_safety_refresh($resubmission_id); }
        $resubmission = $resubmission_id ? get_post($resubmission_id) : null;
        if ($resubmission_id) {
            if (!$resubmission || $resubmission->post_type !== 'abh_submission' || !in_array($resubmission->post_status,array('pending','publish'),true) || get_post_meta($resubmission_id, '_abhsp_review_state', true) !== 'changes' || absint(get_post_meta($resubmission_id,'_abhsp_published_id',true)) || !abhsp_safety_revision_matches($resubmission_id,wp_unslash($_POST['abhsp_correction_revision']??''))) wp_die('Diese Korrektur kann nicht mehr bearbeitet werden.');
            if (!current_user_can('manage_options') && absint(get_post_meta($resubmission_id, '_abhsp_manufacturer_id', true)) !== $manufacturer_id) wp_die('Sie dürfen diese Korrektur nicht bearbeiten.');
            if (get_post_meta($resubmission_id, '_abhsp_type', true) !== $type) wp_die('Der Inhaltstyp dieser Korrektur darf nicht geändert werden.');
            $stored_target_id = absint(get_post_meta($resubmission_id, '_abhsp_target_id', true));
            if ($target_id !== $stored_target_id) wp_die('Die Zuordnung dieser Korrektur ist ungültig.');
        }
        if (current_user_can('manage_options')) {
            if ($resubmission_id) $manufacturer_id=absint(get_post_meta($resubmission_id,'_abhsp_manufacturer_id',true));
            elseif ($target_id) $manufacturer_id=absint(get_post_meta($target_id,'_abhsp_manufacturer_id',true));
            else $manufacturer_id=absint($_POST['abhsp_entry_manufacturer']??0);
        }
        if (!abhsp_safety_manufacturer_valid($manufacturer_id)) abhsp_safety_fail('Bitte ordnen Sie die Einreichung einem gültigen Aufbauhersteller zu.');
        if ($target_id && !abhsp_safety_target($target_id,$type,$manufacturer_id)) abhsp_safety_fail('Der ursprüngliche Eintrag ist nicht mehr verfügbar oder gehört einem anderen Hersteller.');
        $target_revision=$target_id?abhsp_safety_target_revision($target_id):'';
        if ($target_id && !$resubmission && (!is_string($_POST['abhsp_target_revision']??null) || !hash_equals($target_revision,wp_unslash($_POST['abhsp_target_revision'])))) abhsp_safety_fail('Das Fahrzeug oder die Neuigkeit wurde seit dem Öffnen des Formulars geändert. Bitte laden Sie die Bearbeitungsseite neu.');
        if ($resubmission && $target_id && get_post_meta($resubmission_id,'_abhsp_status_only',true)!=='1') {
            $base_revision=get_post_meta($resubmission_id,'_abhsp_target_revision',true);
            if ($base_revision && !hash_equals((string)$base_revision,$target_revision)) abhsp_safety_fail('Der veröffentlichte Eintrag wurde inzwischen geändert. Bitte mit der Redaktion abstimmen und eine neue Änderung auf Basis der aktuellen Daten einreichen.');
        }
        $status_correction=$resubmission && get_post_meta($resubmission_id,'_abhsp_status_only',true)==='1';
        if ($status_correction) {
            $vehicle=abhsp_safety_target($target_id,'vehicle',$manufacturer_id);
            $availability=wp_unslash($_POST['availability']??'');
            if ($type!=='vehicle'||!$vehicle||!abhsp_safety_availability_valid($availability)||empty($_POST['privacy'])) abhsp_safety_fail('Bitte bestätigen Sie eine gültige Statuskorrektur.');
            $title=$vehicle->post_title;
            $summary=get_post_meta($target_id,'_abhsp_summary',true)?:$vehicle->post_excerpt;
            $payload=get_post_meta($resubmission_id,'_abhsp_payload',true);
            $payload=is_array($payload)?$payload:array();
            $payload['availability']=$availability;
            $payload['previous_availability']=get_post_meta($target_id,'_abhsp_availability',true);
            $payload['summary']=$summary;
            $payload['details']=$vehicle->post_content;
        } else {
            $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
            $summary = sanitize_textarea_field(wp_unslash($_POST['summary'] ?? ''));
            if ($title==='' || $summary==='' || empty($_POST['privacy'])) wp_die('Bitte füllen Sie die Pflichtfelder aus und bestätigen Sie die Veröffentlichung.');
            $payload = array(
                'summary' => $summary,
                'details' => sanitize_textarea_field(wp_unslash($_POST['details'] ?? '')),
                'feature_home' => !empty($_POST['feature_home']) ? 1 : 0,
                'offer_month' => !empty($_POST['offer_month']) ? 1 : 0,
            );
            if ($type === 'vehicle') {
                foreach (array('vehicle_type','body_type','application','base_vehicle','location','payload') as $key) $payload[$key] = sanitize_text_field(wp_unslash($_POST[$key] ?? ''));
                foreach (array('vehicle_type','body_type','application') as $required) if (!$payload[$required]) wp_die('Bitte ergänzen Sie Fahrzeugart, Aufbauart und Einsatzbereich.');
                $payload['availability'] = wp_unslash($_POST['availability'] ?? '');
                if (!abhsp_safety_vehicle_valid($payload)) abhsp_safety_fail('Bitte prüfen Sie die Fahrzeugpflichtfelder und wählen Sie eine gültige Verfügbarkeit.');
                if ($payload['availability'] === 'sold') $payload['offer_month'] = 0;
                $prior=$resubmission?get_post_meta($resubmission_id,'_abhsp_payload',true):array();
                $prior=is_array($prior)?array_filter($prior,function($k){return strpos($k,'abhx_')===0;},ARRAY_FILTER_USE_KEY):array();
                $payload=array_merge($prior,$payload,abhsp_attr_post_values('portal'));
                // Validate every active required portal attribute even when the browser form marker is missing.
                $checked_attrs=abhsp_attr_collect('portal',array_merge($payload,array('abhsp_attr_form'=>1)),array(),true);
                if (is_wp_error($checked_attrs)) abhsp_safety_fail($checked_attrs->get_error_message());
            } else {
                $payload['news_kind'] = sanitize_key(wp_unslash($_POST['news_kind'] ?? 'other'));
                $payload['event_date'] = sanitize_text_field(wp_unslash($_POST['event_date'] ?? ''));
                if (!abhsp_safety_news_valid($payload)) abhsp_safety_fail('Bitte wählen Sie ein gültiges Nachrichtenthema und gegebenenfalls ein gültiges Datum.');
                $payload['event_location'] = sanitize_text_field(wp_unslash($_POST['event_location'] ?? ''));
                $payload['feature_home'] = 0;
                $payload['offer_month'] = 0;
            }
        }
        $image_id = $resubmission_id ? absint(get_post_meta($resubmission_id, '_abhsp_image_id', true)) : ($target_id?absint(get_post_thumbnail_id($target_id)):0);
        if (!$image_id && $target_id) $image_id=absint(get_post_thumbnail_id($target_id));
        $new_main=0;
        $gallery_plan=null;
        if (!$status_correction && $type==='vehicle') {
            $gallery_plan=abhsp_wizard_gallery_plan($target_id,$resubmission_id,wp_unslash($_POST),$_FILES);
            if(is_wp_error($gallery_plan)) abhsp_safety_fail($gallery_plan->get_error_message());
        }
        $upload_key = $type === 'vehicle' ? 'vehicle_image' : 'news_image';
        $main_upload=$status_correction?null:abhsp_wizard_validate_upload($_FILES[$upload_key]??null);
        if(is_wp_error($main_upload)) abhsp_safety_fail($main_upload->get_error_message());
        if ($main_upload!==null) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $image_id = media_handle_upload($upload_key, 0);
            if (is_wp_error($image_id)||!$image_id) wp_die('Das Bild konnte nicht hochgeladen werden. Bitte versuchen Sie es erneut.');
            $new_main=absint($image_id);
        }
        if (!$status_correction && $type==='vehicle' && $resubmission_id && $gallery_plan===null) {
            $old_payload=get_post_meta($resubmission_id,'_abhsp_payload',true);
            if(is_array($old_payload)&&array_key_exists('_gallery_ids',$old_payload)) $payload['_gallery_ids']=$old_payload['_gallery_ids'];
        }
        if ($gallery_plan!==null) {
            $gallery_result=abhsp_wizard_gallery_upload($gallery_plan);
            if(is_wp_error($gallery_result)) { if($new_main) wp_delete_attachment($new_main,true); abhsp_safety_fail($gallery_result->get_error_message()); }
            $payload['_gallery_ids']=$gallery_result;
        }
        if ($resubmission) {
            $submission_id = wp_update_post(array('ID'=>$resubmission_id,'post_status'=>'pending','post_title'=>$title,'post_content'=>$payload['details']), true);
        } else {
            $submission_id = wp_insert_post(array('post_type'=>'abh_submission','post_status'=>'pending','post_title'=>$title,'post_content'=>$payload['details'],'post_author'=>$user->ID), true);
        }
        if (is_wp_error($submission_id) || !$submission_id) {
            if($new_main) wp_delete_attachment($new_main,true);
            if($gallery_plan!==null && isset($gallery_result) && is_array($gallery_result)) foreach(array_diff($gallery_result,$gallery_plan['keep']) as $new_image) wp_delete_attachment($new_image,true);
            wp_die('Die Einreichung konnte nicht gespeichert werden.');
        }
        update_post_meta($submission_id, '_abhsp_type', $type);
        update_post_meta($submission_id, '_abhsp_manufacturer_id', $manufacturer_id);
        update_post_meta($submission_id, '_abhsp_target_id', $target_id);
        update_post_meta($submission_id, '_abhsp_action', $target_id ? 'update' : 'create');
        update_post_meta($submission_id, '_abhsp_payload', $payload);
        update_post_meta($submission_id, '_abhsp_summary', $summary);
        update_post_meta($submission_id, '_abhsp_image_id', absint($image_id));
        update_post_meta($submission_id, '_abhsp_review_state', 'pending');
        if (!$status_correction) {
            delete_post_meta($submission_id,'_abhsp_status_only');
            if ($target_id) update_post_meta($submission_id,'_abhsp_target_revision',$target_revision);
        }
        abhsp_safety_touch_revision($submission_id);
        $this->append_review_log($submission_id, 'submitted', 'Einreichung zur Prüfung übermittelt.');
        delete_post_meta($submission_id, '_abhsp_review_note');
        $referer = wp_get_referer() ?: home_url('/');
        update_post_meta($submission_id, '_abhsp_portal_url', remove_query_arg(array('abhsp_edit','abhsp_correct','abhsp_sent'), $referer));
        $moderation = sanitize_email(get_option('abhsp_moderation_email', get_option('admin_email')));
        $review_url = admin_url('admin.php?page=abhsp-review&submission=' . absint($submission_id));
        $action_label = $resubmission ? 'Korrigierte Einreichung' : ($target_id ? 'Änderung' : 'Neue Einreichung');
        $subject = $action_label . ' zur ABH-Freigabe: ' . $title;
        $message = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · FREIGABE</div><div style="padding:24px;border:1px solid #e3e9f0"><p>' . esc_html($action_label) . ' wartet auf Prüfung.</p><p><strong>Typ:</strong> ' . esc_html($type === 'vehicle' ? 'Fahrzeug' : 'Aktuelles') . '<br><strong>Hersteller:</strong> ' . esc_html(get_the_title($manufacturer_id)) . '<br><strong>Titel:</strong> ' . esc_html($title) . '</p><p>' . nl2br(esc_html($summary)) . '</p><p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($review_url) . '">Einreichung prüfen</a></p></div></div>';
        $this->send_html_mail($moderation, $subject, $message);
        $this->send_html_mail($user->user_email, 'Ihre ABH-Einreichung ist eingegangen', '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS · PARTNERPORTAL</div><div style="padding:24px;border:1px solid #e3e9f0"><h2>Einreichung erfolgreich übermittelt</h2><p>Guten Tag ' . esc_html($user->display_name) . ',</p><p>Ihre ' . esc_html($type === 'vehicle' ? 'Fahrzeugeinreichung' : 'Meldung für Aktuelles') . ' <strong>' . esc_html($title) . '</strong> ist bei ABH eingegangen und wird geprüft. Ihre bestehende Veröffentlichung bleibt bis zur Freigabe unverändert.</p><p>Wir informieren Sie per E-Mail über das Prüfergebnis.</p></div></div>');
        $referer = remove_query_arg(array('abhsp_edit','abhsp_correct'), $referer);
        if ($correction_lock) $correction_lock->release();
        wp_safe_redirect(add_query_arg('abhsp_sent', '1', $referer));
        exit;
    }

    public function submission_metabox($post) {
        if (!current_user_can('edit_post', $post->ID)) { echo '<p>Keine Berechtigung.</p>'; return; }
        $type = get_post_meta($post->ID, '_abhsp_type', true);
        $manufacturer_id = absint(get_post_meta($post->ID, '_abhsp_manufacturer_id', true));
        $target_id = absint(get_post_meta($post->ID, '_abhsp_target_id', true));
        $action_label = $target_id ? 'Änderung eines bestehenden Eintrags' : 'Neue Einreichung';
        echo '<p><strong>Aktion:</strong> ' . esc_html($action_label) . '<br><strong>Typ:</strong> ' . esc_html($type === 'vehicle' ? 'Fahrzeug' : 'Aktuelles') . '<br><strong>Hersteller:</strong> ' . esc_html(get_the_title($manufacturer_id)) . '</p>';
        if ($target_id) echo '<p><strong>Bestehender Eintrag:</strong> <a href="' . esc_url(get_edit_post_link($target_id)) . '">' . esc_html(get_the_title($target_id)) . '</a></p>';
        echo '<p><strong>Freigabestatus:</strong> ' . esc_html(get_post_meta($post->ID, '_abhsp_review_state', true) ?: 'pending') . '</p>';
        $url = add_query_arg(array('page'=>'abhsp-review','submission'=>$post->ID), admin_url('admin.php'));
        echo '<p><a class="button button-primary" href="' . esc_url($url) . '">Einreichung prüfen</a></p>';
        echo '<p class="description">Öffnen Sie die Prüfseite, um die vollständige Vorschau anzusehen, freizugeben oder Änderungen anzufordern.</p>';
    }

    public function review_page() {
        $id = absint($_GET['submission'] ?? 0);
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'abh_submission' || !$this->can_review()) wp_die('Sie dürfen diese Einreichung nicht prüfen.');
        $type = get_post_meta($id, '_abhsp_type', true);
        $manufacturer_id = absint(get_post_meta($id, '_abhsp_manufacturer_id', true));
        $target_id = absint(get_post_meta($id, '_abhsp_target_id', true));
        $payload = get_post_meta($id, '_abhsp_payload', true);
        $payload = is_array($payload) ? $payload : array();
        if($type==='vehicle' && !array_key_exists('offer_month',$payload) && $target_id) $payload['offer_month']=abhsp_offer_is_active($target_id);
        echo '<div class="wrap"><h1>ABH-Einreichung prüfen</h1><p><strong>Aktion:</strong> ' . esc_html($target_id ? 'Änderung eines bestehenden Eintrags' : 'Neue Einreichung') . ' · <strong>Typ:</strong> ' . esc_html($type === 'vehicle' ? 'Fahrzeug' : 'Aktuelles') . '</p>';
        echo '<div style="max-width:900px;background:#fff;border:1px solid #dcdcde;padding:24px;margin:20px 0"><p><strong>Hersteller:</strong> ' . esc_html(get_the_title($manufacturer_id)) . '</p>';
        if ($target_id) echo '<p><strong>Bestehender Eintrag:</strong> <a href="' . esc_url(get_permalink($target_id)) . '" target="_blank" rel="noopener">' . esc_html(get_the_title($target_id)) . '</a></p>';
        echo '<h2>' . esc_html($post->post_title) . '</h2><p>' . nl2br(esc_html(get_post_meta($id, '_abhsp_summary', true))) . '</p>';
        if ($type === 'vehicle') {
            echo '<p><strong>Fahrzeugart:</strong> ' . esc_html($payload['vehicle_type'] ?? '') . ' · <strong>Aufbauart:</strong> ' . esc_html($payload['body_type'] ?? '') . '</p>';
            echo '<p><strong>Einsatzbereich:</strong> ' . esc_html($payload['application'] ?? '') . ' · <strong>Basisfahrzeug:</strong> ' . esc_html($payload['base_vehicle'] ?? '') . '</p>';
            echo '<p><strong>Standort:</strong> ' . esc_html($payload['location'] ?? '') . ' · <strong>Nutzlast:</strong> ' . esc_html($payload['payload'] ?? '') . '</p>';
            echo '<p><strong>Status:</strong> ' . esc_html($payload['availability'] ?? '') . ' · <strong>Startseite:</strong> ' . (!empty($payload['feature_home']) ? 'vorgemerkt' : 'nein') . '</p>';
            if(!empty($payload['offer_month'])) echo '<p><strong>Monatsangebot:</strong> wird zur Freigabe vorgeschlagen</p>';
            $image_id = absint(get_post_meta($id, '_abhsp_image_id', true));
            if ($image_id) echo '<div style="max-width:420px">' . wp_get_attachment_image($image_id, 'large', false, array('style'=>'width:100%;height:auto')) . '</div>';
            if (array_key_exists('_gallery_ids',$payload)) echo abhsp_wizard_review_gallery($payload['_gallery_ids']);
        } else {
            echo '<p><strong>Thema:</strong> ' . esc_html($payload['news_kind'] ?? '') . ' · <strong>Termin:</strong> ' . esc_html($payload['event_date'] ?? '') . ' · <strong>Ort:</strong> ' . esc_html($payload['event_location'] ?? '') . '</p>';
            $image_id = absint(get_post_meta($id, '_abhsp_image_id', true));
            if ($image_id) echo '<div style="max-width:420px">' . wp_get_attachment_image($image_id, 'large', false, array('style'=>'width:100%;height:auto')) . '</div>';
        }
        if (!empty($payload['details'])) echo '<h3>Weitere Informationen</h3><p>' . nl2br(esc_html($payload['details'])) . '</p>';
        echo '</div>';
        if (abhsp_safety_review_open($post)) {
            $status_only=$type==='vehicle' && get_post_meta($id,'_abhsp_status_only',true)==='1';
            $valid_manufacturer=abhsp_safety_manufacturer_valid($manufacturer_id);
            if (!$valid_manufacturer) echo '<div class="notice notice-warning"><p>Diese Alt-Einreichung hat keinen gültigen Hersteller. Sie kann abgelehnt, aber nicht freigegeben oder zur Korrektur zurückgegeben werden. Bitte bei Bedarf neu mit korrekter Zuordnung einreichen.</p></div>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="max-width:900px;background:#fff;border:1px solid #dcdcde;padding:24px">';
            wp_nonce_field('abhsp_review_' . $id);
            echo '<input type="hidden" name="action" value="abhsp_review_submission"><input type="hidden" name="submission" value="'.esc_attr($id).'"><input type="hidden" name="abhsp_review_revision" value="'.esc_attr(abhsp_safety_revision($id)).'">';
            if ($status_only) {
                echo '<h2>Nur Verfügbarkeit ändern</h2><p>Alle anderen Fahrzeugdaten bleiben unverändert.</p><label>Verfügbarkeit '.abhsp_safety_status_select('edited_payload[availability]',$payload['availability']??'',false).'</label>';
            } else {
            echo '<h2>Inhalt vor Freigabe korrigieren</h2><p><label><strong>Titel</strong><input class="large-text" name="edited_title" value="' . esc_attr($post->post_title) . '"></label></p><p><label><strong>Kurzbeschreibung</strong><textarea class="large-text" name="edited_summary" rows="3">' . esc_textarea($payload['summary'] ?? '') . '</textarea></label></p><p><label><strong>Beschreibung</strong><textarea class="large-text" name="edited_details" rows="6">' . esc_textarea($payload['details'] ?? '') . '</textarea></label></p>';
            $editable_fields=$type==='vehicle'?array('vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','application'=>'Einsatzbereich','base_vehicle'=>'Basisfahrzeug','location'=>'Standort','payload'=>'Nutzlast','availability'=>'Verfügbarkeit'):array('news_kind'=>'Themenart','event_date'=>'Termin','event_location'=>'Veranstaltungsort');
            foreach($editable_fields as $key=>$label) {
                echo '<p><label><strong>'.esc_html($label).'</strong> ';
                if ($key==='availability') echo abhsp_safety_status_select('edited_payload[availability]',$payload[$key]??'',false);
                else echo '<input class="regular-text" name="edited_payload['.esc_attr($key).']" value="'.esc_attr($payload[$key]??'').'">';
                echo '</label></p>';
            }
            if($type==='vehicle' && get_post_meta($id,'_abhsp_status_only',true)!=='1') echo '<h3>Erweiterte Fahrzeugattribute</h3>'.abhsp_attr_fields('review',array_merge(abhsp_attr_prefill($target_id),$payload),false);
            if($type==='vehicle') echo '<p><label><input type="checkbox" name="edited_feature_home" value="1" ' . checked(!empty($payload['feature_home']),true,false) . '> Für die Startseite vormerken (max. 6 aktive Fahrzeuge)</label><br><label><input type="checkbox" name="edited_offer_month" value="1" ' . checked(!empty($payload['offer_month']),true,false) . '> Als Angebot des Monats freigeben (läuft zum Monatsende aus)</label></p>';
            }
            echo '<p><label for="abhsp_review_note"><strong>Hinweis bei Änderungsbedarf oder Ablehnung</strong></label><textarea id="abhsp_review_note" class="large-text" name="note" rows="4" placeholder="Optionaler Hinweis bei Freigabe; bei Rückfrage oder Ablehnung bitte kurz begründen."></textarea></p><p class="submit"><button class="button button-primary" type="submit" name="decision" value="approve"' . ($valid_manufacturer?'':' disabled') . '>Korrigieren & freigeben</button> <button class="button" type="submit" name="decision" value="changes"' . ($valid_manufacturer?'':' disabled') . '>Änderungen anfordern</button> <button class="button" type="submit" name="decision" value="reject">Ablehnen</button></p></form>';
        } else {
            echo '<p>Diese Einreichung wurde bereits bearbeitet.</p>';
        }
        echo '<p><a href="' . esc_url(admin_url('edit.php?post_type=abh_submission')) . '">← Zurück zur Einreichungsliste</a></p></div>';
    }

    public function review_submission() {
        $id = absint($_POST['submission'] ?? 0);
        if (!$id || !$this->can_review() || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'abhsp_review_' . $id)) abhsp_safety_fail('Freigabe nicht zulässig.');
        $decision = sanitize_key(wp_unslash($_POST['decision'] ?? ''));
        if (!in_array($decision,array('approve','changes','reject'),true)) abhsp_safety_fail('Ungültige Prüfentscheidung.');
        $lock=abhsp_safety_lock('submission',$id);
        $target_lock=null;
        try {
            abhsp_safety_refresh($id);
            $submission=get_post($id);
            if (!abhsp_safety_review_open($submission)) abhsp_safety_fail('Diese Einreichung ist nicht mehr offen oder wurde bereits veröffentlicht.');
            if (!abhsp_safety_revision_matches($id,wp_unslash($_POST['abhsp_review_revision']??''))) abhsp_safety_fail('Die Einreichung wurde inzwischen geändert. Bitte laden Sie die Prüfseite neu.');
            $type=get_post_meta($id,'_abhsp_type',true);
            $manufacturer_id=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
            $target_id=absint(get_post_meta($id,'_abhsp_target_id',true));
            $action=get_post_meta($id,'_abhsp_action',true);
            $payload=get_post_meta($id,'_abhsp_payload',true);
            $payload=is_array($payload)?$payload:array();
            $note=sanitize_textarea_field(wp_unslash($_POST['note']??''));
            if ($decision!=='reject' && !abhsp_safety_manufacturer_valid($manufacturer_id)) abhsp_safety_fail('Kein gültiger Aufbauhersteller zugeordnet. Bitte die alte Einreichung ablehnen und bei Bedarf neu erfassen.');
            if ($decision==='approve') {
                if (!in_array($type,array('vehicle','news'),true) || !in_array($action,array('create','update'),true) || ($action==='update' && !$target_id) || ($action==='create' && $target_id)) abhsp_safety_fail('Inhaltstyp oder Zuordnung der Einreichung ist ungültig.');
                $target_type=$type==='vehicle'?'abh_vehicle':'abh_update';
                $status_only=get_post_meta($id,'_abhsp_status_only',true)==='1';
                if ($status_only && ($type!=='vehicle'||!$target_id)) abhsp_safety_fail('Eine Statusänderung benötigt ein vorhandenes Fahrzeug.');
                $existing=null;
                if ($target_id) {
                    $target_lock=abhsp_safety_lock('target',$target_id);
                    abhsp_safety_refresh($target_id);
                    $existing=abhsp_safety_target($target_id,$type,$manufacturer_id);
                    if (!$existing) abhsp_safety_fail('Der ursprüngliche Eintrag wurde gelöscht, ist nicht veröffentlicht oder gehört einem anderen Hersteller. Es wird kein Ersatzdatensatz angelegt.');
                    $base_revision=get_post_meta($id,'_abhsp_target_revision',true);
                    if (!$status_only && $base_revision && !hash_equals((string)$base_revision,abhsp_safety_target_revision($target_id))) abhsp_safety_fail('Der veröffentlichte Eintrag wurde seit der Einreichung verändert. Bitte ablehnen und auf Basis der aktuellen Daten neu einreichen.');
                } elseif (abhsp_safety_origin_exists($id,$target_type)) abhsp_safety_fail('Es existiert bereits ein Datensatz aus einem früheren Freigabeversuch. Bitte vor einer erneuten Freigabe redaktionell prüfen.');
                $edited=wp_unslash($_POST['edited_payload']??array());
                if (!is_array($edited)) abhsp_safety_fail('Ungültige redaktionelle Eingaben.');
                if ($status_only) {
                    $availability=$edited['availability']??$payload['availability']??'';
                    if (!abhsp_safety_availability_valid($availability)) abhsp_safety_fail('Bitte wählen Sie eine gültige Verfügbarkeit.');
                    $current=get_post_meta($target_id,'_abhsp_availability',true);
                    if (array_key_exists('previous_availability',$payload) && $current!==$payload['previous_availability'] && $current!==$availability) abhsp_safety_fail('Der Fahrzeugstatus wurde inzwischen geändert. Bitte diese Einreichung ablehnen und eine neue Statusänderung anfordern.');
                    // Status-only submissions may never overwrite current descriptions, images, attributes or offers.
                    update_post_meta($target_id,'_abhsp_availability',$availability);
                    if (get_post_meta($target_id,'_abhsp_availability',true)!==$availability) abhsp_safety_fail('Der Fahrzeugstatus konnte nicht gespeichert werden.');
                    if ($availability==='sold') {
                        update_post_meta($target_id,'_abhsp_featured','0');
                        $this->set_monthly_offer($target_id,false);
                    }
                } else {
                    $allowed=$type==='vehicle'?array('vehicle_type','body_type','application','base_vehicle','location','payload','availability'):array('news_kind','event_date','event_location');
                    foreach($allowed as $key) if(array_key_exists($key,$edited)) {
                        if (!is_string($edited[$key])) abhsp_safety_fail('Ungültiger Feldwert.');
                        $payload[$key]=$key==='availability'?$edited[$key]:sanitize_text_field($edited[$key]);
                    }
                    $title=sanitize_text_field(wp_unslash($_POST['edited_title']??$submission->post_title));
                    $payload['summary']=sanitize_textarea_field(wp_unslash($_POST['edited_summary']??$payload['summary']??''));
                    $payload['details']=wp_kses_post(wp_unslash($_POST['edited_details']??$payload['details']??''));
                    if (trim($title)==='' || trim($payload['summary'])==='') abhsp_safety_fail('Titel und Kurzbeschreibung sind Pflichtfelder.');
                    if ($type==='vehicle') {
                        if (!abhsp_safety_vehicle_valid($payload)) abhsp_safety_fail('Bitte prüfen Sie Fahrzeugart, Aufbauart, Einsatzbereich und Verfügbarkeit.');
                        $payload['feature_home']=!empty($_POST['edited_feature_home']);
                        $payload['offer_month']=!empty($_POST['edited_offer_month']);
                        $attrs=abhsp_attr_collect('review',array_merge($payload,wp_unslash($_POST),array('abhsp_attr_form'=>1)),array(),true);
                        if (is_wp_error($attrs)) abhsp_safety_fail($attrs->get_error_message());
                        $payload=array_merge($payload,$attrs);
                    } elseif (!abhsp_safety_news_valid($payload)) abhsp_safety_fail('Bitte prüfen Sie Nachrichtenthema und Datum.');
                    if ($type==='vehicle' && array_key_exists('_gallery_ids',$payload) && !abhsp_wizard_gallery_valid($payload['_gallery_ids'])) abhsp_safety_fail('Die Bildergalerie enthält ungültige oder nicht mehr vorhandene Bilder. Bitte Korrektur anfordern.');
                    // Validate all fields before mutating content. New items stay drafts until their metadata is set.
                    $post_data=array('post_type'=>$target_type,'post_status'=>$existing?'publish':'draft','post_title'=>$title,'post_content'=>$payload['details'],'post_excerpt'=>$payload['summary'],'post_author'=>$existing?$existing->post_author:$submission->post_author);
                    if ($existing) {
                        $post_data['ID']=$target_id;
                        $saved_id=wp_update_post(wp_slash($post_data),true);
                    } else {
                        $post_data['meta_input']=array('_abhsp_origin_submission_id'=>$id,'_abhsp_manufacturer_id'=>$manufacturer_id);
                        $saved_id=wp_insert_post(wp_slash($post_data),true);
                    }
                    if (is_wp_error($saved_id)||!$saved_id) abhsp_safety_fail('Der Inhalt konnte nicht gespeichert werden.');
                    $target_id=absint($saved_id);
                    update_post_meta($target_id,'_abhsp_manufacturer_id',$manufacturer_id);
                    if (absint(get_post_meta($target_id,'_abhsp_manufacturer_id',true))!==$manufacturer_id) abhsp_safety_fail('Die Herstellerzuordnung konnte nicht gespeichert werden.');
                    update_post_meta($target_id,'_abhsp_summary',$payload['summary']);
                    if ($type==='vehicle') {
                        foreach(array('vehicle_type','body_type','application','base_vehicle','location','payload','availability') as $key) update_post_meta($target_id,'_abhsp_'.$key,sanitize_text_field($payload[$key]??''));
                        if (get_post_meta($target_id,'_abhsp_availability',true)!==$payload['availability']) abhsp_safety_fail('Die Fahrzeugverfügbarkeit konnte nicht gespeichert werden.');
                        abhsp_attr_save($target_id,$payload);
                        if (array_key_exists('_gallery_ids',$payload)) update_post_meta($target_id,'_abhsp_detail_gallery',array_values($payload['_gallery_ids']));
                        $was_featured=$existing&&get_post_meta($target_id,'_abhsp_featured',true)==='1';
                        $featured=$payload['availability']!=='sold'&&!empty($payload['feature_home'])&&($was_featured||$this->featured_count()<6);
                        update_post_meta($target_id,'_abhsp_featured',$featured?'1':'0');
                        if (!get_post_meta($target_id,'_abhsp_featured_order',true)) update_post_meta($target_id,'_abhsp_featured_order',9999);
                    } else {
                        foreach(array('news_kind','event_date','event_location') as $key) update_post_meta($target_id,'_abhsp_'.$key,sanitize_text_field($payload[$key]??''));
                    }
                    $image_id=absint(get_post_meta($id,'_abhsp_image_id',true));
                    if ($image_id && wp_attachment_is_image($image_id)) set_post_thumbnail($target_id,$image_id);
                    if (!$existing) {
                        if (absint(get_post_meta($target_id,'_abhsp_origin_submission_id',true))!==$id) abhsp_safety_fail('Der Freigabeverweis fehlt. Der neue Eintrag bleibt ein Entwurf.');
                        $published=wp_update_post(array('ID'=>$target_id,'post_status'=>'publish'),true);
                        if (is_wp_error($published)||!$published) abhsp_safety_fail('Der Entwurf konnte nicht veröffentlicht werden. Bitte redaktionell prüfen.');
                    }
                    if ($type==='vehicle') $this->set_monthly_offer($target_id,!empty($payload['offer_month'])&&$payload['availability']!=='sold');
                }
                update_post_meta($id,'_abhsp_published_id',$target_id);
                if (absint(get_post_meta($id,'_abhsp_published_id',true))!==$target_id) abhsp_safety_fail('Der Veröffentlichungsverweis konnte nicht gespeichert werden. Bitte den Vorgang manuell prüfen.');
                update_post_meta($id,'_abhsp_review_state','approved');
                abhsp_safety_touch_revision($id);
                $this->append_review_log($id,'approved',$note);
                $closed=wp_update_post(array('ID'=>$id,'post_status'=>'publish'),true);
                if (is_wp_error($closed)||!$closed) abhsp_safety_fail('Der Inhalt ist veröffentlicht, der Vorgang muss redaktionell abgeglichen werden.');
                $this->notify_submitter($id,'approved','');
            } else {
                if ($note==='') abhsp_safety_fail($decision==='changes'?'Bitte geben Sie einen Hinweis für den Hersteller ein.':'Bitte geben Sie einen Grund für die Ablehnung ein.');
                $state=$decision==='changes'?'changes':'rejected';
                update_post_meta($id,'_abhsp_review_state',$state);
                update_post_meta($id,'_abhsp_review_note',$note);
                abhsp_safety_touch_revision($id);
                $this->append_review_log($id,$state,$note);
                $closed=wp_update_post(array('ID'=>$id,'post_status'=>$state==='changes'?'pending':'publish'),true);
                if (is_wp_error($closed)||!$closed) abhsp_safety_fail('Der Prüfvorgang konnte nicht vollständig gespeichert werden. Bitte redaktionell prüfen.');
                $this->notify_submitter($id,$state,$note);
            }
        } finally {
            if ($target_lock) $target_lock->release();
            $lock->release();
        }
        wp_safe_redirect(admin_url('admin.php?page=abhsp-dashboard&view=pending'));
        exit;
    }

    private function featured_count() {
        $query = new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','posts_per_page'=>7,'fields'=>'ids','meta_query'=>array(array('key'=>'_abhsp_featured','value'=>'1'),array('key'=>'_abhsp_availability','value'=>'sold','compare'=>'!='))));
        return (int)$query->found_posts;
    }

    private function set_monthly_offer($vehicle_id, $enabled) {
        $vehicle_id=absint($vehicle_id);
        if (abhsp_offer_config() !== false) return;
        if (!$vehicle_id || get_post_type($vehicle_id)!=='abh_vehicle') return;
        if (!$enabled || get_post_meta($vehicle_id,'_abhsp_availability',true)==='sold') {
            delete_post_meta($vehicle_id,'_abhsp_monthly_offer_until');
            return;
        }
        $active=get_posts(array('post_type'=>'abh_vehicle','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_abhsp_monthly_offer_until','value'=>current_time('Y-m-d'),'compare'=>'>=','type'=>'DATE'))));
        foreach($active as $other_id) if(absint($other_id)!==$vehicle_id) delete_post_meta($other_id,'_abhsp_monthly_offer_until');
        update_post_meta($vehicle_id,'_abhsp_monthly_offer_until',wp_date('Y-m-t',current_time('timestamp')));
    }

    private function append_review_log($id, $state, $note = '') {
        $log = get_post_meta($id, '_abhsp_review_log', true);
        $log = is_array($log) ? $log : array();
        $log[] = array('state'=>sanitize_key($state),'note'=>sanitize_textarea_field($note),'date'=>current_time('mysql'),'user_id'=>get_current_user_id());
        update_post_meta($id, '_abhsp_review_log', array_slice($log, -20));
    }

    private function notify_submitter($id, $state, $note) {
        $submission = get_post($id);
        if (!$submission) return;
        $user = get_userdata($submission->post_author);
        if (!$user || !is_email($user->user_email)) return;
        $approved = $state === 'approved';
        $rejected = $state === 'rejected';
        $subject = $approved ? 'Ihre ABH-Einreichung wurde freigegeben' : ($rejected ? 'Rückmeldung zu Ihrer ABH-Einreichung' : 'Bitte überarbeiten Sie Ihre ABH-Einreichung');
        $portal_url = get_post_meta($id, '_abhsp_portal_url', true);
        $correction_url = $portal_url ? add_query_arg('abhsp_correct', $id, $portal_url) . '#abhsp-neueinreichung' : '';
        $published_id = absint(get_post_meta($id, '_abhsp_published_id', true));
        $action = $state === 'changes' && $correction_url ? '<p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url($correction_url) . '">Einreichung im Partnerportal überarbeiten</a></p>' : ($approved && $published_id ? '<p><a style="display:inline-block;background:#005eab;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold" href="' . esc_url(get_permalink($published_id)) . '">Veröffentlichten Eintrag ansehen</a></p>' : '');
        $result = $approved ? 'freigegeben und veröffentlicht.' : ($rejected ? 'geprüft. Die Einreichung wurde nicht veröffentlicht.' : 'geprüft. Bitte berücksichtigen Sie den folgenden Hinweis:');
        $body = '<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">ABH SOLUTIONS</div><div style="padding:24px;border:1px solid #e3e9f0"><h2 style="color:#005eab">' . esc_html($subject) . '</h2><p>Guten Tag ' . esc_html($user->display_name) . ',</p><p>Ihre Einreichung <strong>' . esc_html($submission->post_title) . '</strong> wurde ' . esc_html($result) . '</p>' . ($note ? '<blockquote style="border-left:3px solid #005eab;padding:8px 14px;margin:16px 0;background:#f4f7fb">' . nl2br(esc_html($note)) . '</blockquote>' : '') . $action . '<p>Viele Grüße<br>Ihr ABH Solutions Team</p></div></div>';
        $this->send_html_mail($user->user_email, $subject, $body);
    }

    private function finder_param($key, $default = '') {
        return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
    }

    public function shortcode_finder($atts) {
        $this->assets();
        abhsp_cx_assets();
        $atts = shortcode_atts(array('mode'=>'full','limit'=>'','link'=>'','heading'=>'','intro'=>''), $atts, 'abh_fahrzeugfinder');
        $home = $atts['mode'] === 'home' && $this->finder_param('abh_view') !== 'full';
        $limit = $home ? min(6, max(1, absint($atts['limit'] ?: 3))) : min(48, max(1, absint($atts['limit'] ?: 12)));
        $page = $home ? 1 : max(1, absint($this->finder_param('abh_page','1')));
        $archive=abhsp_finder_archive_mode();
        $layout=$archive?abhsp_finder_layout($this->finder_param('abh_layout')):'grid';
        $labels=abhsp_attr_legacy_labels($home);
        // Explicit manufacturer links remain functional even when the editor hides the filter.
        if($archive && $this->finder_param('abh_manufacturer_id')!=='' && !isset($labels['manufacturer_id'])) $labels['manufacturer_id']='Aufbauhersteller';
        $extra_filters=abhsp_attr_finder_filters($home,wp_unslash($_GET));
        $status_labels = array('available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert');
        $filters = array();
        foreach ($labels as $key=>$label) $filters[$key] = $this->finder_param('abh_'.$key);
        $keyword = $home ? '' : wp_html_excerpt($this->finder_param('abh_q'),160,'');
        $sort = $home ? 'featured' : $this->finder_param('abh_sort','newest');
        if (!in_array($sort,array('newest','title','featured','available'),true)) $sort='newest';
        $query = new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'posts_per_page'=>-1,'no_found_rows'=>true,'ignore_sticky_posts'=>true,'orderby'=>'date','order'=>'DESC'));
        $options = array_fill_keys(array_keys($labels),array());
        $matches = array();
        foreach ($query->posts as $post) {
            $id=$post->ID;
            $status=get_post_meta($id,'_abhsp_availability',true) ?: 'available';
            if ($status==='sold' || !abhsp_cx_search_matches($post,$keyword)) continue;
            $values=array(); $misses=array();
            foreach ($labels as $key=>$label) {
                $value=$key==='availability' ? $status : (string)get_post_meta($id,'_abhsp_'.$key,true);
                $values[$key]=$value;
                if ($filters[$key]!=='' && $filters[$key]!==$value) $misses[]=$key;
            }
            foreach ($values as $key=>$value) {
                if ($value==='' || (count($misses)>0 && $misses!==array($key))) continue;
                $option_label=$key==='availability' ? ($status_labels[$value] ?? $value) : $value;
                if ($key==='manufacturer_id') {
                    $manufacturer=get_post(absint($value));
                    if (!$manufacturer || $manufacturer->post_type!=='abh_manufacturer' || $manufacturer->post_status!=='publish' || $manufacturer->post_password) continue;
                    $option_label=$manufacturer->post_title;
                }
                $options[$key][$value]=$option_label;
            }
            if (!$misses && abhsp_attr_finder_matches($id,$extra_filters)) $matches[]=$post;
        }
        if ($sort==='available') usort($matches,function($a,$b){return (abhsp_cx_availability_rank($a->ID)<=>abhsp_cx_availability_rank($b->ID)) ?: strcmp($b->post_date,$a->post_date) ?: ($b->ID<=>$a->ID);});
        if ($sort==='title') usort($matches,function($a,$b){return strnatcasecmp($a->post_title,$b->post_title) ?: ($a->ID <=> $b->ID);});
        if ($sort==='featured') usort($matches,function($a,$b){
            $featured=function($p){return get_post_meta($p->ID,'_abhsp_featured',true)==='1' ? 0 : 1;};
            $order=function($p){$v=get_post_meta($p->ID,'_abhsp_featured_order',true);return $v==='' ? 9999 : (int)$v;};
            return ($featured($a)<=>$featured($b)) ?: ($order($a)<=>$order($b)) ?: strcmp($b->post_date,$a->post_date) ?: ($b->ID<=>$a->ID);
        });
        $total=count($matches); $pages=max(1,(int)ceil($total/$limit)); $page=min($page,$pages);
        $shown=array_slice($matches,($page-1)*$limit,$limit);
        $base=$archive?abhsp_finder_archive_url():(get_permalink(get_queried_object_id()) ?: home_url('/'));
        if (is_front_page()) $base=home_url('/');
        $view=(!$home && $atts['mode']==='home') ? array('abh_view'=>'full') : array();
        $params=array_merge($view,abhsp_attr_finder_params($extra_filters));
        foreach ($filters as $key=>$value) if ($value!=='') $params['abh_'.$key]=$value;
        if (!$home && $keyword!=='') $params['abh_q']=$keyword;
        if (!$home && $sort!=='newest') $params['abh_sort']=$sort;
        if ($archive && $layout==='list') $params['abh_layout']='list';
        $full_url=$atts['link'] ? esc_url_raw($atts['link'],array('http','https')) : '';
        if (!$full_url) $full_url=abhsp_finder_archive_url();
        $full_url=add_query_arg($params,$full_url);
        $heading=$atts['heading'] ?: ($home ? 'Finden Sie Ihre passende Fahrzeuglösung.' : 'Fahrzeugfinder');
        $intro=$atts['intro'] ?: 'Für jede Anforderung die passende Lösung. Entdecken Sie die Vielfalt unserer Aufbauhersteller.';
        $reset=add_query_arg(array_merge($view,$archive&&$layout==='list'?array('abh_layout'=>'list'):array()),$base);
        $base_parts=wp_parse_url($base); $base_args=array();
        if (!empty($base_parts['query'])) parse_str($base_parts['query'],$base_args);
        ob_start();
        echo '<section class="abhsp-shell abhsp-finder abhsp-finder-v6'.($home?' abhsp-finder-home':'').($archive?' abhsp-finder-archive':'').'" data-abh-finder>';
        if($archive) echo abhsp_finder_archive_header($filters['manufacturer_id']??'');
        else echo '<div class="abhsp-finder-heading"><div><span class="abhsp-finder-line" aria-hidden="true"></span><h2>'.esc_html($heading).'</h2><p>'.esc_html($intro).'</p></div></div>';
        if(!$home)echo abhsp_cx_shared_selection();
        if(!$home && $this->finder_param('abh_advisor')==='1')echo abhsp_advisor_shortcode();
        if(!$home && $this->finder_param('abh_my_selection')==='1')echo abhsp_cx_workspace();
        elseif(!$home)echo '<p class="abhcx-workspace-entry"><a class="abhcx-toggle" href="'.esc_url(add_query_arg('abh_my_selection','1',abhsp_finder_archive_url())).'">Mein Fahrzeug-Cockpit →</a></p>';
        echo '<form class="abhsp-filter" method="get" action="'.esc_url($base).'" data-abh-filter>';
        foreach (array_merge($base_args,$view) as $key=>$value) if (is_scalar($value)) echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
        if($archive && $layout==='list') echo '<input type="hidden" name="abh_layout" value="list">';
        if (!$home) {
            echo '<div class="abhsp-filter-search"><label><span>Stichwort</span><input type="search" name="abh_q" value="'.esc_attr($keyword).'" maxlength="160" placeholder="z. B. MAN TGE, Kühlfahrzeug, Handwerk"></label><label><span>Sortierung</span><select name="abh_sort"><option value="newest" '.selected($sort,'newest',false).'>Neueste zuerst</option><option value="title" '.selected($sort,'title',false).'>Alphabetisch</option><option value="featured" '.selected($sort,'featured',false).'>Empfohlene zuerst</option><option value="available" '.selected($sort,'available',false).'>Sofort verfügbare zuerst</option></select></label></div>';
        }
        $legacy_config=abhsp_attr_legacy_config();$main_labels=$more_labels=array();
        foreach($labels as $key=>$label){if(!empty($legacy_config[$key]['home']))$main_labels[$key]=$label;else $more_labels[$key]=$label;}
        list($main_extra,$more_extra)=abhsp_advanced_split($extra_filters,$query->posts);
        $advanced_count=0;foreach($more_labels as $key=>$label)if($filters[$key]!=='')$advanced_count++;
        foreach($more_extra as $key=>$f)if(abhsp_attr_finder_params(array($key=>$f)))$advanced_count++;
        $render_legacy=function($visible_labels)use($filters,$options,$status_labels){
        foreach ($visible_labels as $key=>$label) {
            $current=$filters[$key]; $choices=$options[$key];
            if ($current!=='' && !isset($choices[$current])) {
                $fallback=$key==='availability' ? ($status_labels[$current] ?? $current) : ($key==='manufacturer_id' ? ('Ausgewählter Hersteller') : $current);
                if($key==='manufacturer_id' && abhsp_maker_public($maker=get_post(absint($current))))$fallback=$maker->post_title;
                $choices[$current]=$fallback;
            }
            asort($choices,SORT_NATURAL|SORT_FLAG_CASE);
            echo '<label><span>'.esc_html($label).'</span><select name="abh_'.esc_attr($key).'"><option value="">Alle</option>';
            foreach ($choices as $value=>$name) echo '<option value="'.esc_attr($value).'" '.selected($current,(string)$value,false).'>'.esc_html($name).'</option>';
            echo '</select></label>';
        }
        };
        echo '<div class="abhsp-filter-grid abhsp-main-filters">';$render_legacy($main_labels);echo abhsp_attr_finder_html($main_extra,$query->posts);echo '</div>';
        if($more_labels||$more_extra){echo '<details class="abhsp-advanced-filters"'.(abhsp_advanced_should_open($filters,$more_labels,$more_extra)?' open':'').'><summary>Weitere Filter <span data-abh-advanced-count>'.($advanced_count?'('.esc_html($advanced_count).' aktiv)':'').'</span></summary><div class="abhsp-filter-grid">';$render_legacy($more_labels);echo abhsp_attr_finder_html($more_extra,$query->posts,true);echo '</div></details>';}
        if(!empty($filters['manufacturer_id']) && !isset($options['manufacturer_id'][$filters['manufacturer_id']])){ $maker=get_post(absint($filters['manufacturer_id'])); if(abhsp_maker_public($maker))$options['manufacturer_id'][$filters['manufacturer_id']]=$maker->post_title; }
        echo abhsp_advanced_chips($params,$labels,$options,$extra_filters,$base);
        echo '<div class="abhsp-filter-actions"><button class="abhsp-button" type="submit">Passende Fahrzeuge finden <span aria-hidden="true">→</span></button><a data-abh-reset href="'.esc_url($reset).'">Filter zurücksetzen</a></div></form>';
        echo '<div class="abhsp-finder-resultbar"><span class="abhsp-result-count" role="status" aria-live="polite">'.esc_html($total===1?'1 Fahrzeuglösung':$total.' Fahrzeuglösungen').($total>count($shown)?' · '.esc_html((string)count($shown)).' angezeigt':'').'</span><span class="abhsp-finder-loading" hidden role="status">Fahrzeuge werden geladen …</span></div>';
        echo '<div data-abh-results>';
        if(!$home && isset($labels['availability']))echo abhsp_cx_quick_links($base,$params,$filters['availability']);
        if($archive)echo abhsp_finder_archive_layout_links($layout,array_merge($params,$page>1?array('abh_page'=>$page):array()),$base);
        echo '<div class="abhsp-card-grid'.($archive&&$layout==='list'?' abhsp-archive-list':'').'">';
        foreach ($shown as $post) echo $this->vehicle_card($post->ID,$archive&&$layout==='list');
        if (!$shown) echo '<div class="abhsp-empty"><h3>Keine passenden Fahrzeuge gefunden</h3><p>Versuchen Sie einen allgemeineren Suchbegriff, wählen Sie eine andere Aufbauart oder setzen Sie die Filter zurück. Unser Team unterstützt Sie gerne bei der Suche nach einer individuellen Fahrzeuglösung.</p><a data-abh-reset href="'.esc_url($reset).'">Filter zurücksetzen</a></div>';
        echo '</div>';
        if ($home) echo '<div class="abhsp-finder-more"><a class="abhsp-button abhsp-finder-outline" href="'.esc_url($full_url).'">Alle Fahrzeuglösungen entdecken <span aria-hidden="true">→</span></a></div>';
        elseif ($pages>1) {
            echo '<nav class="abhsp-finder-pages" aria-label="Fahrzeugseiten">';
            if ($page>1) echo '<a data-abh-page href="'.esc_url(add_query_arg(array_merge($params,array('abh_page'=>$page-1)),$base)).'">← Zurück</a>';
            echo '<span>Seite '.esc_html($page.' von '.$pages).'</span>';
            if ($page<$pages) echo '<a data-abh-page href="'.esc_url(add_query_arg(array_merge($params,array('abh_page'=>$page+1)),$base)).'">Weiter →</a>';
            echo '</nav>';
        }
        echo '</div></section>';
        return ob_get_clean();
    }

    private function distinct_values($meta_key) {
        global $wpdb;
        $values = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE pm.meta_key=%s AND p.post_type='abh_vehicle' AND p.post_status='publish' AND pm.meta_value<>'' ORDER BY pm.meta_value ASC", $meta_key));
        return array_map('strval', (array)$values);
    }

    public function shortcode_featured($atts) {
        $this->assets();
        $atts = shortcode_atts(array('limit'=>6,'featured'=>'1'), $atts, 'abh_fahrzeugkarten');
        $limit = max(1, min(6, absint($atts['limit'])));
        $meta = array(array('key'=>'_abhsp_availability','value'=>'sold','compare'=>'!='));
        if ($atts['featured'] === '1') $meta[] = array('key'=>'_abhsp_featured','value'=>'1');
        $query = new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','posts_per_page'=>$limit,'meta_query'=>$meta,'meta_key'=>'_abhsp_featured_order','orderby'=>array('meta_value_num'=>'ASC','date'=>'DESC')));
        ob_start(); echo '<section class="abhsp-shell"><div class="abhsp-card-grid">';
        if ($query->have_posts()) { while ($query->have_posts()) { $query->the_post(); echo $this->vehicle_card(get_the_ID()); } wp_reset_postdata(); }
        echo '</div></section>'; return ob_get_clean();
    }

    public function shortcode_monthly_offer($atts) {
        $this->assets();
        $offer=abhsp_offer_data(); if(!$offer) return '';
        $id=absint($offer['vehicle_id']);
        $html='<section class="abhsp-shell abhsp-month-offer"><div class="abhsp-month-offer-heading"><p class="abhsp-eyebrow">ABH ANGEBOT DES MONATS</p><h2>'.esc_html($offer['heading']).'</h2><p>'.esc_html($offer['description']).'</p></div><div class="abhsp-card-grid">'.$this->vehicle_card($id).'</div></section>';
        return $html;
    }

    public static function public_manufacturer_vehicles($id) {
        if (!self::$instance || !abhsp_maker_public(get_post($id))) return '';
        $posts=get_posts(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'numberposts'=>3,'meta_query'=>array('relation'=>'AND',array('key'=>'_abhsp_manufacturer_id','value'=>absint($id)),array('relation'=>'OR',array('key'=>'_abhsp_availability','compare'=>'NOT EXISTS'),array('key'=>'_abhsp_availability','value'=>'sold','compare'=>'!=')))));
        if (!$posts) return '';
        $h='<h3>Fahrzeuglösungen des Herstellers</h3><div class="abhsp-card-grid">';foreach($posts as $p)$h.=self::$instance->vehicle_card($p->ID);return $h.'</div>';
    }
    private function vehicle_card($id,$list=false) {
        $manufacturer_id = absint(get_post_meta($id, '_abhsp_manufacturer_id', true));
        $status = get_post_meta($id, '_abhsp_availability', true) ?: 'available';
        $status_labels = array('available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert','sold'=>'Verkauft');
        $image = get_the_post_thumbnail($id, 'large', array('class'=>'abhsp-card-image'));
        if (!$image) $image = '<div class="abhsp-card-placeholder"><span>ABH</span></div>';
        $data = array(
            'vehicle_type'=>get_post_meta($id,'_abhsp_vehicle_type',true),
            'body_type'=>get_post_meta($id,'_abhsp_body_type',true),
            'base_vehicle'=>get_post_meta($id,'_abhsp_base_vehicle',true),
            'payload'=>get_post_meta($id,'_abhsp_payload',true),
            'location'=>get_post_meta($id,'_abhsp_location',true),
        );
        $facts = array_filter(array($data['base_vehicle'],$data['payload'],$data['location']));
        $monthly=abhsp_offer_is_active($id);
        $html = '<article class="abhsp-card' . ($monthly?' abhsp-card-month-offer':'') . '"><a class="abhsp-card-media" href="' . esc_url(get_permalink($id)) . '" aria-label="Fahrzeugdetails: ' . esc_attr(get_the_title($id)) . '">' . $image . ($monthly?'<span class="abhsp-offer-badge">Angebot des Monats</span>':'') . '<span class="abhsp-status abhsp-status-' . esc_attr($status) . '">' . esc_html($status_labels[$status] ?? 'Auf Anfrage') . '</span></a><div class="abhsp-card-body"><p class="abhsp-card-brand">' . esc_html(abhsp_vehicle_maker_label($id)?:'ABH Fahrzeuglösungen') . '</p><h3><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(get_the_title($id)) . '</a></h3><p class="abhsp-card-type">' . esc_html(implode(' · ', array_filter(array($data['vehicle_type'],$data['body_type'])))) . '</p>';
        if ($facts) $html .= '<ul class="abhsp-facts">' . implode('', array_map(function($fact){return '<li>' . esc_html($fact) . '</li>';}, $facts)) . '</ul>';
        if($list){$highlights=array_diff_key(abhsp_sales_highlight_values($id),array_flip(array('legacy:base_vehicle','legacy:body_type','legacy:vehicle_type','legacy:location','legacy:payload')));if($highlights){$html.='<ul class="abhsp-list-highlights">';foreach($highlights as $key=>$v){$html.='<li>'.abhsp_sales_icon($key).'<span>'.esc_html($v['label']).': <strong>'.esc_html($v['value']).'</strong></span></li>';}$html.='</ul>';}}
        $html .= '<div class="abhsp-card-footer"><span class="abhsp-price-note">Preis auf Anfrage</span><a class="abhsp-button abhsp-button-card" href="' . esc_url(get_permalink($id)) . '">Fahrzeug ansehen <span aria-hidden="true">→</span></a></div>'.abhsp_cx_actions($id).'</div></article>';
        return $html;
    }

    public function shortcode_news($atts) {
        $this->assets();
        $atts = shortcode_atts(array('limit'=>6,'manufacturer'=>''), $atts, 'abh_aktuelles');
        $manufacturer = absint($_GET['abh_news_manufacturer'] ?? $atts['manufacturer']);
        $kind = sanitize_key(wp_unslash($_GET['abh_news_kind'] ?? ''));
        $period = sanitize_key(wp_unslash($_GET['abh_news_period'] ?? ''));
        $meta=array(); if($manufacturer) $meta[]=array('key'=>'_abhsp_manufacturer_id','value'=>$manufacturer);
        if($kind) $meta[]=array('key'=>'_abhsp_news_kind','value'=>$kind);
        if($period==='upcoming') $meta[]=array('relation'=>'OR',array('key'=>'_abhsp_event_date','value'=>current_time('Y-m-d'),'compare'=>'>=','type'=>'DATE'),array('key'=>'_abhsp_event_date','value'=>'','compare'=>'='));
        elseif($period==='past') $meta[]=array('key'=>'_abhsp_event_date','value'=>current_time('Y-m-d'),'compare'=>'<','type'=>'DATE');
        $args = array('post_type'=>'abh_update','post_status'=>'publish','posts_per_page'=>max(1,min(12,absint($atts['limit']))),'orderby'=>'date','order'=>'DESC');
        if($meta) $args['meta_query']=array_merge(array('relation'=>'AND'),$meta);
        $query = new WP_Query($args);
        $makers=get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
        ob_start(); echo '<section class="abhsp-shell"><form class="abhsp-filter abhsp-news-filter" method="get"><div class="abhsp-filter-grid"><label><span>Aufbauhersteller</span><select name="abh_news_manufacturer"><option value="0">Alle Hersteller</option>'; foreach($makers as $maker) echo '<option value="' . esc_attr((string)$maker->ID) . '" ' . selected($manufacturer,$maker->ID,false) . '>' . esc_html($maker->post_title) . '</option>'; echo '</select></label><label><span>Thema</span><select name="abh_news_kind"><option value="">Alle Themen</option><option value="event" ' . selected($kind,'event',false) . '>Hausmesse / Event</option><option value="trade_fair" ' . selected($kind,'trade_fair',false) . '>Messe</option><option value="novelty" ' . selected($kind,'novelty',false) . '>Neuheit</option><option value="sale_of_month" ' . selected($kind,'sale_of_month',false) . '>Verkauf des Monats</option><option value="other" ' . selected($kind,'other',false) . '>Meldung</option></select></label><label><span>Termin</span><select name="abh_news_period"><option value="">Alle Meldungen</option><option value="upcoming" ' . selected($period,'upcoming',false) . '>Kommende Termine</option><option value="past" ' . selected($period,'past',false) . '>Vergangene Termine</option></select></label></div><div class="abhsp-filter-actions"><button class="abhsp-button" type="submit">Aktuelles filtern</button><a href="' . esc_url(remove_query_arg(array('abh_news_manufacturer','abh_news_kind','abh_news_period'))) . '">Filter zurücksetzen</a></div></form><div class="abhsp-news-grid">';
        if ($query->have_posts()) { while ($query->have_posts()) { $query->the_post(); $id=get_the_ID(); $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true)); $kind=get_post_meta($id,'_abhsp_news_kind',true); $event_date=get_post_meta($id,'_abhsp_event_date',true); $event_location=get_post_meta($id,'_abhsp_event_location',true); $is_event=in_array($kind,array('event','trade_fair'),true); $is_past=$is_event && $event_date && $event_date < current_time('Y-m-d'); echo '<article class="abhsp-news-card"><a class="abhsp-news-image" href="' . esc_url(get_permalink($id)) . '">' . (get_the_post_thumbnail($id,'large') ?: '<span>ABH SOLUTIONS</span>') . '</a><div class="abhsp-news-content"><p class="abhsp-card-brand">' . esc_html(get_the_title($mid)) . ' · ' . esc_html(get_the_date('', $id)) . '</p><h3><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(get_the_title($id)) . '</a></h3>';
            if ($is_event && ($event_date || $event_location)) echo '<p class="abhsp-event-meta">' . ($event_date ? '<strong>' . esc_html(wp_date('d.m.Y', strtotime($event_date))) . '</strong>' : '') . ($event_location ? ' · ' . esc_html($event_location) : '') . ($is_past ? ' <span class="abhsp-event-past">Termin vorbei</span>' : '') . '</p>';
            echo '<p>' . esc_html(get_the_excerpt($id)) . '</p><a class="abhsp-text-link" href="' . esc_url(get_permalink($id)) . '">Weiterlesen →</a></div></article>'; } wp_reset_postdata(); }
        else echo '<p class="abhsp-empty">Aktuell gibt es keine Beiträge.</p>';
        echo '</div></section>'; return ob_get_clean();
    }

    public function filter_public_detail($content) {
        if (is_admin() || !is_singular('abh_update') || !in_the_loop() || !is_main_query()) return $content;
        $this->assets();
        $id=get_the_ID(); if(post_password_required($id))return $content; $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
        $html='<div class="abhsp-detail">';
        if(has_post_thumbnail($id)) $html.='<div class="abhsp-detail-image">'.get_the_post_thumbnail($id,'large').'</div>';
        $html.='<p class="abhsp-card-brand">'.esc_html(get_the_title($mid)).'</p><p class="abhsp-detail-updated">Aktualisiert am '.esc_html(get_the_modified_date('d.m.Y',$id)).'</p>';
        $kind=get_post_meta($id,'_abhsp_news_kind',true); $date=get_post_meta($id,'_abhsp_event_date',true); $location=get_post_meta($id,'_abhsp_event_location',true);
        if($kind||$date||$location)$html.='<div class="abhsp-detail-news">'.($kind?'<span>'.esc_html(abhsp_news_kinds()[$kind]??'Meldung').'</span>':'').($date?'<strong>'.esc_html(wp_date('d.m.Y',strtotime($date))).'</strong>':'').($location?'<span>'.esc_html($location).'</span>':'').'</div>';
        return $html.'</div>'.$content;
    }

    public static function related_vehicle_cards($id) {
        if(!self::$instance || !abhsp_detail_public_vehicle(get_post($id)))return '';
        $matches=abhsp_cx_alternatives($id);
        if(!$matches)return '';
        $h='<section class="abhsp-d-section abhcx-alternatives"><span class="abhsp-d-kicker">Weitere Optionen</span><h2>Diese Fahrzeuge könnten ebenfalls passen</h2><p>Empfehlungen anhand der veröffentlichten Fahrzeugdaten. Bitte lassen Sie die technische Eignung individuell bestätigen.</p><div class="abhsp-card-grid">';
        foreach($matches as $match){
            $card=self::$instance->vehicle_card($match['id']);
            $reasons='<div class="abhcx-alternative-reasons"><strong>Warum dieses Fahrzeug?</strong><ul>';
            foreach($match['reasons'] as $reason)$reasons.='<li>'.esc_html($reason).'</li>';
            $reasons.='</ul></div>';
            $pos=strrpos($card,'</article>');
            if($pos!==false)$card=substr_replace($card,$reasons,$pos,0);
            $h.=$card;
        }
        return $h.'</div></section>';
    }

    private $inquiry_error = "";
    private $inquiry_values = array();
    private $inquiry_id = 0;
    private function inquiry_fail($message){$this->inquiry_error=$message;return false;}
    public function shortcode_inquiry($atts) {
        $this->assets();
        $atts = shortcode_atts(array('vehicle_id'=>0), $atts, 'abh_fahrzeuganfrage');
        $id = absint($atts['vehicle_id']) ?: get_the_ID();
        if (!abhsp_detail_public_vehicle(get_post($id)) || get_post_meta($id,'_abhsp_availability',true)==='sold') return '';
        $privacy_url=get_privacy_policy_url();
        $result=isset($_GET['abhsp_inquiry'])&&is_string($_GET['abhsp_inquiry'])?sanitize_key(wp_unslash($_GET['abhsp_inquiry'])):'';
        $receipt=isset($_GET['abhsp_receipt'])&&is_string($_GET['abhsp_receipt'])?wp_unslash($_GET['abhsp_receipt']):'';
        $notice=$result==='sent'&&abhsp_inquiry_receipt_valid($id,$receipt)?'<div class="abhsp-notice abhsp-inquiry-success" role="status"><strong>Vielen Dank für Ihre Fahrzeuganfrage!</strong><p>Ihre Anfrage wurde zum Versand angenommen. Der zuständige Ansprechpartner kann sich über Ihre angegebenen Kontaktdaten bei Ihnen melden.</p><a href="'.esc_url(abhsp_finder_archive_url()).'">Weitere Fahrzeugangebote entdecken →</a></div>':($result==='failed'?'<div class="abhsp-notice abhsp-notice-error" role="alert">Die Anfrage konnte nicht versendet werden. Bitte versuchen Sie es erneut oder kontaktieren Sie ABH Solutions.</div>':'');
        if($this->inquiry_id===$id && $this->inquiry_error) $notice='<div class="abhsp-notice abhsp-notice-error" role="alert" tabindex="-1">'.esc_html($this->inquiry_error).'</div>';
        $form = $notice . '<form class="abhsp-inquiry abhsp-panel" method="post"><h2>Preis und Verfügbarkeit anfragen</h2><p>Ihre Anfrage geht direkt an den zuständigen Aufbauhersteller. Preise werden individuell auf Anfrage mitgeteilt.</p>' .
            wp_nonce_field('abhsp_inquiry_' . $id, 'abhsp_inquiry_nonce', true, false) .
            '<input type="hidden" name="vehicle_id" value="' . esc_attr($id) . '"><div hidden aria-hidden="true"><label>Dieses Feld leer lassen<input type="text" name="abhsp_check_96" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore="true"></label></div>' .
            '<div class="abhsp-form-grid"><label class="abhsp-field">Ihr Name<input name="name" required maxlength="120" autocomplete="name"></label><label class="abhsp-field">E-Mail-Adresse<input name="email" type="email" required maxlength="254" autocomplete="email"></label><label class="abhsp-field">Unternehmen / Autohaus (optional)<input name="company" maxlength="160" autocomplete="organization"></label><label class="abhsp-field">Telefon (optional)<input name="phone" type="tel" maxlength="60" autocomplete="tel"></label>' . abhsp_sales_inquiry_fields() . '<label class="abhsp-field abhsp-wide">Ihre Anforderungen / Nachricht<textarea name="message" rows="4" maxlength="3000" required placeholder="Welchen Einsatz plant Ihr Kunde? Welche Ausstattung oder Verfügbarkeit benötigen Sie?">'.esc_textarea(abhsp_advisor_inquiry_profile()).'</textarea></label></div><label class="abhsp-check"><input type="checkbox" name="privacy" required> Ich bin mit der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage einverstanden. ' . ($privacy_url?'<a href="'.esc_url($privacy_url).'" target="_blank" rel="noopener">Datenschutzhinweise</a>':'') . '</label><button class="abhsp-button" type="submit" name="abhsp_inquiry_submit" value="1">Anfrage an Hersteller senden →</button><p class="abhsp-privacy-note">Fahrzeug: ' . esc_html(get_the_title($id)) . ' · Preis auf Anfrage</p></form>';
        if($this->inquiry_id===$id && $this->inquiry_error) $form=abhsp_inquiry_restore($form,$this->inquiry_values);
        return $form;
    }

    private function handle_inquiry_submit() {
        $id = is_scalar($_POST['vehicle_id']??null)?absint($_POST['vehicle_id']):0;
        $this->inquiry_id=$id; nocache_headers();
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
        foreach(array('name'=>120,'email'=>254,'phone'=>60,'company'=>160,'message'=>3000,'quantity'=>6,'delivery_date'=>10,'contact_preference'=>10,'privacy'=>8) as $k=>$max){$v=$_POST[$k]??'';if(is_string($v))$this->inquiry_values[$k]=substr(wp_unslash($v),0,$max*4);}
        if (!$id || !abhsp_detail_public_vehicle(get_post($id)) || get_post_meta($id,'_abhsp_availability',true)==='sold' || !isset($_POST['abhsp_inquiry_nonce']) || !is_string($_POST['abhsp_inquiry_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_inquiry_nonce'])), 'abhsp_inquiry_' . $id)) return $this->inquiry_fail('Die Anfrage konnte nicht geprüft werden. Bitte versuchen Sie es erneut.');
        if (!empty($_POST['abhsp_check_96'])) return $this->inquiry_fail('Die Anfrage konnte nicht verarbeitet werden. Bitte versuchen Sie es erneut.');
        if (!in_array($_POST['privacy']??'',array('on','1'),true)) return $this->inquiry_fail('Bitte bestätigen Sie den Datenschutzhinweis.');
        foreach(array('name'=>120,'email'=>254,'phone'=>60,'company'=>160,'message'=>3000) as $key=>$max){$raw=$_POST[$key]??'';if(!is_string($raw)||strlen(wp_unslash($raw))>$max*4||abhsp_inquiry_strlen(wp_unslash($raw))>$max)return $this->inquiry_fail('Bitte prüfen Sie Ihre Eingaben.');}
        $extra = abhsp_sales_inquiry_values(wp_unslash($_POST));
        if (is_wp_error($extra)) return $this->inquiry_fail($extra->get_error_message());
        $company = sanitize_text_field(wp_unslash($_POST['company'] ?? ''));
        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $phone = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
        $message_text = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if (!$name || !is_email($email) || !$message_text) return $this->inquiry_fail('Bitte prüfen Sie Ihre Eingaben.');
        $manufacturer_id = absint(get_post_meta($id, '_abhsp_manufacturer_id', true));
        $to = sanitize_email(get_post_meta($manufacturer_id, '_abhsp_email', true));
        if (!$to) $to = sanitize_email(get_option('abhsp_moderation_email', get_option('admin_email')));
        $subject = 'Fahrzeuganfrage: ' . get_the_title($id);
        $mail_data=array('id'=>$id,'vehicle'=>get_the_title($id),'manufacturer'=>get_the_title($manufacturer_id),'name'=>$name,'email'=>$email,'company'=>$company,'phone'=>$phone,'message'=>$message_text,'extra'=>$extra,'url'=>get_permalink($id));
        $body=abhsp_inquiry_mail_body($mail_data);
        $headers = array('Reply-To: ' . $name . ' <' . $email . '>');
        $cc = sanitize_email(get_option('abhsp_inquiry_cc', ''));
        if ($cc) $headers[] = 'Cc: ' . $cc;
        $rate='abhsp_inq_'.substr(hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'),wp_salt('nonce')),0,32);
        if((int)get_transient($rate)>=8)return $this->inquiry_fail('Zu viele Anfragen. Bitte versuchen Sie es später erneut.');
        set_transient($rate,(int)get_transient($rate)+1,10*MINUTE_IN_SECONDS);
        $sent=abhsp_inquiry_send_branded($to,$subject,$body,$headers);
        if(!$sent)return $this->inquiry_fail('Die Anfrage konnte nicht versendet werden. Bitte versuchen Sie es erneut.');
        // A failed courtesy receipt must never cause the manufacturer inquiry to be resent.
        abhsp_inquiry_send_branded($email,'Ihre Fahrzeuganfrage bei ABH Solutions – '.get_the_title($id),abhsp_inquiry_mail_body($mail_data,true));
        wp_safe_redirect(add_query_arg(array('abhsp_inquiry'=>'sent','abhsp_receipt'=>abhsp_inquiry_receipt($id)),get_permalink($id)) . '#fahrzeuganfrage',303);
        exit;
    }

    private function send_html_mail($to, $subject, $body, $headers = array()) {
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        return wp_mail($to, $subject, $body, $headers);
    }
}
