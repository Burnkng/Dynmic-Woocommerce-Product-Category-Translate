<?php
/**
 * Plugin Name: Dynamic Translate with ChatGPT
 * Plugin URI: https://example.com/dynamic-translate
 * Description: ChatGPT kullanarak dinamik çeviri yapan WordPress eklentisi. WooCommerce ürün kategorilerini otomatik olarak Türkçe'ye çevirir.
 * Version: 1.0.0
 * Author: Burak Binmar
 * Author URI: https://example.com
 * License: GPL v2 or later
 * Text Domain: dynamic-translate
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Direkt erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Plugin sabitlerini tanımla
define('DYNAMIC_TRANSLATE_VERSION', '1.0.0');
define('DYNAMIC_TRANSLATE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DYNAMIC_TRANSLATE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DYNAMIC_TRANSLATE_PLUGIN_FILE', __FILE__);

// Gerekli dosyaları yükle
require_once DYNAMIC_TRANSLATE_PLUGIN_DIR . 'includes/class-chatgpt-translator.php';
require_once DYNAMIC_TRANSLATE_PLUGIN_DIR . 'includes/class-category-translator.php';
require_once DYNAMIC_TRANSLATE_PLUGIN_DIR . 'admin/class-admin-settings.php';

/**
 * Eklenti aktivasyonu
 */
function dynamic_translate_activate() {
    // Varsayılan ayarları oluştur
    $default_options = array(
        'api_key' => '',
        'model' => 'gpt-3.5-turbo',
        'target_language' => 'tr',
        'auto_translate' => true,
        'translate_categories' => true,
    );
    
    add_option('dynamic_translate_settings', $default_options);
    
    // Log tablosu oluştur
    global $wpdb;
    $table_name = $wpdb->prefix . 'dynamic_translate_log';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        original_text text NOT NULL,
        translated_text text NOT NULL,
        source_lang varchar(10) NOT NULL,
        target_lang varchar(10) NOT NULL,
        item_type varchar(50) NOT NULL,
        item_id bigint(20) NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY item_type_id (item_type, item_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'dynamic_translate_activate');

/**
 * Eklenti deaktivasyonu
 */
function dynamic_translate_deactivate() {
    // Geçici cache'leri temizle
    delete_transient('dynamic_translate_test_connection');
}
register_deactivation_hook(__FILE__, 'dynamic_translate_deactivate');

/**
 * Admin sayfalarını başlat
 */
if (is_admin()) {
    $admin_settings = new Dynamic_Translate_Admin_Settings();
}

/**
 * Plugin yüklendikten sonra
 */
add_action('plugins_loaded', 'dynamic_translate_init');
function dynamic_translate_init() {
    // Dil dosyalarını yükle
    load_plugin_textdomain('dynamic-translate', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // WooCommerce aktif mi kontrol et
    if (class_exists('WooCommerce')) {
        $category_translator = new Dynamic_Translate_Category_Translator();
    }
}

/**
 * Admin bildirimler - WooCommerce kontrolü
 */
add_action('admin_notices', 'dynamic_translate_woocommerce_notice');
function dynamic_translate_woocommerce_notice() {
    if (!class_exists('WooCommerce')) {
        echo '<div class="notice notice-warning is-dismissible">
            <p><strong>Dynamic Translate:</strong> Bu eklenti tam olarak çalışabilmesi için WooCommerce eklentisinin kurulu ve aktif olması gerekmektedir.</p>
        </div>';
    }
    
    $settings = get_option('dynamic_translate_settings');
    if (empty($settings['api_key'])) {
        echo '<div class="notice notice-error is-dismissible">
            <p><strong>Dynamic Translate:</strong> Lütfen <a href="' . admin_url('admin.php?page=dynamic-translate') . '">ayarlar sayfasından</a> OpenAI API anahtarınızı girin.</p>
        </div>';
    }
}

