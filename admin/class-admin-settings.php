<?php
/**
 * Admin Settings Class
 * Eklenti ayarlar sayfasını yönetir
 */

if (!defined('ABSPATH')) {
    exit;
}

class Dynamic_Translate_Admin_Settings {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_menu_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_test_api_connection', array($this, 'ajax_test_connection'));
    }
    
    /**
     * Admin menü ekle
     */
    public function add_menu_page() {
        add_menu_page(
            'Dynamic Translate',
            'Dynamic Translate',
            'manage_options',
            'dynamic-translate',
            array($this, 'render_settings_page'),
            'dashicons-translation',
            30
        );
    }
    
    /**
     * Ayarları kaydet
     */
    public function register_settings() {
        register_setting('dynamic_translate_settings_group', 'dynamic_translate_settings', array(
            'sanitize_callback' => array($this, 'sanitize_settings')
        ));
    }
    
    /**
     * Ayarları temizle/doğrula
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        $sanitized['api_key'] = isset($input['api_key']) ? sanitize_text_field($input['api_key']) : '';
        $sanitized['model'] = isset($input['model']) ? sanitize_text_field($input['model']) : 'gpt-3.5-turbo';
        $sanitized['target_language'] = isset($input['target_language']) ? sanitize_text_field($input['target_language']) : 'tr';
        $sanitized['auto_translate'] = isset($input['auto_translate']) ? (bool) $input['auto_translate'] : false;
        $sanitized['translate_categories'] = isset($input['translate_categories']) ? (bool) $input['translate_categories'] : false;
        
        return $sanitized;
    }
    
    /**
     * Script ve style'ları yükle
     */
    public function enqueue_scripts($hook) {
        if ($hook !== 'toplevel_page_dynamic-translate') {
            return;
        }
        
        wp_enqueue_style(
            'dynamic-translate-admin',
            DYNAMIC_TRANSLATE_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DYNAMIC_TRANSLATE_VERSION
        );
        
        wp_enqueue_script(
            'dynamic-translate-admin',
            DYNAMIC_TRANSLATE_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            DYNAMIC_TRANSLATE_VERSION,
            true
        );
        
        wp_localize_script('dynamic-translate-admin', 'dynamicTranslate', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dynamic_translate_nonce')
        ));
    }
    
    /**
     * Ayarlar sayfasını render et
     */
    public function render_settings_page() {
        $settings = get_option('dynamic_translate_settings');
        ?>
        <div class="wrap">
            <h1>
                <span class="dashicons dashicons-translation"></span>
                Dynamic Translate Ayarları
            </h1>
            
            <div class="dt-settings-container">
                <div class="dt-settings-main">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields('dynamic_translate_settings_group');
                        ?>
                        
                        <div class="dt-card">
                            <h2>OpenAI API Ayarları</h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="api_key">API Anahtarı</label>
                                    </th>
                                    <td>
                                        <input type="password" 
                                               id="api_key" 
                                               name="dynamic_translate_settings[api_key]" 
                                               value="<?php echo esc_attr($settings['api_key']); ?>" 
                                               class="regular-text"
                                               placeholder="sk-...">
                                        <p class="description">
                                            OpenAI API anahtarınızı buraya girin. 
                                            <a href="https://platform.openai.com/api-keys" target="_blank">API anahtarı oluştur</a>
                                        </p>
                                        <button type="button" id="test-api-connection" class="button">
                                            API Bağlantısını Test Et
                                        </button>
                                        <span id="api-test-result"></span>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="model">Model</label>
                                    </th>
                                    <td>
                                        <select id="model" name="dynamic_translate_settings[model]">
                                            <option value="gpt-3.5-turbo" <?php selected($settings['model'], 'gpt-3.5-turbo'); ?>>
                                                GPT-3.5 Turbo (Hızlı ve Ekonomik)
                                            </option>
                                            <option value="gpt-4-turbo-preview" <?php selected($settings['model'], 'gpt-4-turbo-preview'); ?>>
                                                GPT-4 Turbo (Daha Kaliteli)
                                            </option>
                                            <option value="gpt-4" <?php selected($settings['model'], 'gpt-4'); ?>>
                                                GPT-4 (En Kaliteli)
                                            </option>
                                        </select>
                                        <p class="description">
                                            Çeviri için kullanılacak ChatGPT modeli. GPT-3.5 Turbo çoğu durumda yeterlidir.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="dt-card">
                            <h2>Çeviri Ayarları</h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="target_language">Hedef Dil</label>
                                    </th>
                                    <td>
                                        <select id="target_language" name="dynamic_translate_settings[target_language]">
                                            <option value="tr" <?php selected($settings['target_language'], 'tr'); ?>>Türkçe</option>
                                            <option value="en" <?php selected($settings['target_language'], 'en'); ?>>İngilizce</option>
                                            <option value="de" <?php selected($settings['target_language'], 'de'); ?>>Almanca</option>
                                            <option value="fr" <?php selected($settings['target_language'], 'fr'); ?>>Fransızca</option>
                                            <option value="es" <?php selected($settings['target_language'], 'es'); ?>>İspanyolca</option>
                                            <option value="ar" <?php selected($settings['target_language'], 'ar'); ?>>Arapça</option>
                                        </select>
                                        <p class="description">
                                            Çevirilerin yapılacağı ana dil.
                                        </p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="translate_categories">Kategori Çevirisi</label>
                                    </th>
                                    <td>
                                        <label>
                                            <input type="checkbox" 
                                                   id="translate_categories" 
                                                   name="dynamic_translate_settings[translate_categories]" 
                                                   value="1" 
                                                   <?php checked($settings['translate_categories'], true); ?>>
                                            Kategori çevirilerini etkinleştir
                                        </label>
                                        <p class="description">
                                            WooCommerce ürün kategorilerinin otomatik çevirisini etkinleştirir.
                                        </p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="auto_translate">Otomatik Çeviri</label>
                                    </th>
                                    <td>
                                        <label>
                                            <input type="checkbox" 
                                                   id="auto_translate" 
                                                   name="dynamic_translate_settings[auto_translate]" 
                                                   value="1" 
                                                   <?php checked($settings['auto_translate'], true); ?>>
                                            Yeni eklenen içerikleri otomatik çevir
                                        </label>
                                        <p class="description">
                                            Yeni kategori veya içerik eklendiğinde otomatik olarak çevrilsin mi?
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <?php submit_button('Ayarları Kaydet'); ?>
                    </form>
                </div>
                
                <div class="dt-settings-sidebar">
                    <div class="dt-card">
                        <h3>📊 İstatistikler</h3>
                        <?php
                        global $wpdb;
                        $table_name = $wpdb->prefix . 'dynamic_translate_log';
                        $total_translations = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
                        
                        $categories = get_terms(array(
                            'taxonomy' => 'product_cat',
                            'hide_empty' => false
                        ));
                        $total_categories = is_array($categories) ? count($categories) : 0;
                        
                        $translated_categories = 0;
                        if (is_array($categories)) {
                            foreach ($categories as $cat) {
                                if (get_term_meta($cat->term_id, '_translated_name_tr', true)) {
                                    $translated_categories++;
                                }
                            }
                        }
                        ?>
                        <ul class="dt-stats-list">
                            <li>
                                <strong>Toplam Çeviri:</strong> 
                                <?php echo number_format($total_translations); ?>
                            </li>
                            <li>
                                <strong>Toplam Kategori:</strong> 
                                <?php echo $total_categories; ?>
                            </li>
                            <li>
                                <strong>Çevrilmiş Kategori:</strong> 
                                <?php echo $translated_categories; ?>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="dt-card">
                        <h3>🔗 Hızlı Bağlantılar</h3>
                        <ul class="dt-links-list">
                            <li>
                                <a href="<?php echo admin_url('admin.php?page=dynamic-translate-categories'); ?>">
                                    <span class="dashicons dashicons-category"></span>
                                    Kategori Çevirileri
                                </a>
                            </li>
                            <li>
                                <a href="https://platform.openai.com/account/usage" target="_blank">
                                    <span class="dashicons dashicons-chart-line"></span>
                                    OpenAI Kullanım İstatistikleri
                                </a>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="dt-card">
                        <h3>ℹ️ Bilgi</h3>
                        <p><strong>Versiyon:</strong> <?php echo DYNAMIC_TRANSLATE_VERSION; ?></p>
                        <p>Bu eklenti OpenAI'nin ChatGPT API'sini kullanarak dinamik çeviri yapar.</p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX: API bağlantısını test et
     */
    public function ajax_test_connection() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        
        if (empty($api_key)) {
            wp_send_json_error('API anahtarı boş olamaz.');
        }
        
        $translator = new Dynamic_Translate_ChatGPT_Translator();
        $translator->set_api_key($api_key);
        
        $result = $translator->test_connection();
        
        if ($result['success']) {
            wp_send_json_success($result['message']);
        } else {
            wp_send_json_error($result['message']);
        }
    }
}

