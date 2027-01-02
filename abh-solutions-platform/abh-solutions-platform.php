<?php
/**
 * Plugin Name: ABH Solutions Core
 * Description: Fahrzeugfinder, Hersteller-Aktuelles und geschütztes Partnerportal für ABH Solutions.
 * Version: 0.9.18.5
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: MastMedia
 * Text Domain: abh-solutions-platform
 */
if (!defined('ABSPATH')) exit;

define('ABHSP_VERSION', '0.9.18.5');
define('ABHSP_FILE', __FILE__);
define('ABHSP_DIR', plugin_dir_path(__FILE__));
define('ABHSP_URL', plugin_dir_url(__FILE__));

require_once ABHSP_DIR . 'includes/approval-safety.php';
require_once ABHSP_DIR . 'includes/partner-management.php';
require_once ABHSP_DIR . 'includes/wizard-media.php';
require_once ABHSP_DIR . 'includes/partner-center.php';
require_once ABHSP_DIR . 'includes/class-abhsp-platform.php';
require_once ABHSP_DIR . 'includes/monthly-offer.php';
require_once ABHSP_DIR . 'includes/news.php';
require_once ABHSP_DIR . 'includes/intelligent-news.php';
require_once ABHSP_DIR . 'includes/manufacturers.php';
require_once ABHSP_DIR . 'includes/attributes.php';
require_once ABHSP_DIR . 'includes/advanced-search.php';
require_once ABHSP_DIR . 'includes/customer-experience.php';
require_once ABHSP_DIR . 'includes/vehicle-advisor.php';
require_once ABHSP_DIR . 'includes/vehicle-sales.php';
require_once ABHSP_DIR . 'includes/inquiry-mail.php';
require_once ABHSP_DIR . 'includes/detail-pages.php';
require_once ABHSP_DIR . 'includes/qr-local.php';
require_once ABHSP_DIR . 'includes/vehicle-pdf.php';
require_once ABHSP_DIR . 'includes/finder-archive.php';
require_once ABHSP_DIR . 'includes/offer-monitor.php';
require_once ABHSP_DIR . 'includes/guided-sales.php';
require_once ABHSP_DIR . 'includes/systempartner-center.php';
require_once ABHSP_DIR . 'includes/systempartner-portal.php';
require_once ABHSP_DIR . 'includes/systempartner-integration.php';
require_once ABHSP_DIR . 'includes/profitraining.php';
require_once ABHSP_DIR . 'includes/profitraining-registration.php';
require_once ABHSP_DIR . 'includes/profitraining-academy.php';
require_once ABHSP_DIR . 'includes/profitraining-coach.php';
require_once ABHSP_DIR . 'includes/sales-cockpit.php';
require_once ABHSP_DIR . 'includes/connected-ecosystem.php';
require_once ABHSP_DIR . 'includes/intelligent-insights.php';
require_once ABHSP_DIR . 'includes/intelligent-knowledge.php';
require_once ABHSP_DIR . 'includes/knowledge-enrichment.php';
require_once ABHSP_DIR . 'includes/knowledge-validation.php';
require_once ABHSP_DIR . 'includes/platform-readiness.php';
require_once ABHSP_DIR . 'includes/content-readiness.php';
require_once ABHSP_DIR . 'includes/ux-acceptance.php';
require_once ABHSP_DIR . 'includes/go-live-readiness.php';
require_once ABHSP_DIR . 'includes/unified-platform.php';
require_once ABHSP_DIR . 'includes/final-website.php';
require_once ABHSP_DIR . 'includes/visual-polish.php';
add_action('init', function(){ add_shortcode('abh_monatsangebot', function(){ return abhsp_offer_banner(); }); });
register_activation_hook(__FILE__, array('ABHSP_Platform', 'activate'));
add_action('plugins_loaded', array('ABHSP_Platform', 'boot'));
