<?php
/**
 * Category Translator Class
 * WooCommerce kategori çevirilerini yönetir
 */

if (!defined('ABSPATH')) {
    exit;
}

class Dynamic_Translate_Category_Translator {
    
    private $translator;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->translator = new Dynamic_Translate_ChatGPT_Translator();
        
        // Admin hooks
        add_action('admin_menu', array($this, 'add_menu_page'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_translate_single_category', array($this, 'ajax_translate_single_category'));
        add_action('wp_ajax_translate_all_categories', array($this, 'ajax_translate_all_categories'));
        add_action('wp_ajax_get_categories_list', array($this, 'ajax_get_categories_list'));
        add_action('wp_ajax_restore_single_category', array($this, 'ajax_restore_single_category'));
        add_action('wp_ajax_restore_all_categories', array($this, 'ajax_restore_all_categories'));
    }
    
    /**
     * Admin menü sayfası ekle
     */
    public function add_menu_page() {
        add_submenu_page(
            'dynamic-translate',
            'Kategori Çevirileri',
            'Kategori Çevirileri',
            'manage_options',
            'dynamic-translate-categories',
            array($this, 'render_categories_page')
        );
    }
    
    /**
     * Script ve style'ları yükle
     */
    public function enqueue_scripts($hook) {
        if ($hook !== 'dynamic-translate_page_dynamic-translate-categories') {
            return;
        }
        
        wp_enqueue_style(
            'dynamic-translate-categories',
            DYNAMIC_TRANSLATE_PLUGIN_URL . 'assets/css/categories.css',
            array(),
            DYNAMIC_TRANSLATE_VERSION
        );
        
        wp_enqueue_script(
            'dynamic-translate-categories',
            DYNAMIC_TRANSLATE_PLUGIN_URL . 'assets/js/categories.js',
            array('jquery'),
            DYNAMIC_TRANSLATE_VERSION,
            true
        );
        
        wp_localize_script('dynamic-translate-categories', 'dynamicTranslate', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dynamic_translate_nonce')
        ));
    }
    
    /**
     * Kategoriler sayfasını render et
     */
    public function render_categories_page() {
        ?>
        <div class="wrap">
            <h1>
                <span class="dashicons dashicons-translation"></span>
                Kategori Çevirileri
            </h1>
            
            <div class="dt-categories-container">
                <div class="dt-actions-bar">
                    <button id="dt-refresh-categories" class="button">
                        <span class="dashicons dashicons-update"></span>
                        Kategorileri Yenile
                    </button>
                    <button id="dt-translate-all" class="button button-primary">
                        <span class="dashicons dashicons-translation"></span>
                        Tüm Kategorileri Çevir
                    </button>
                    <button id="dt-restore-all" class="button button-secondary">
                        <span class="dashicons dashicons-undo"></span>
                        Tümünü Geri Yükle
                    </button>
                    <span class="dt-loading" style="display:none;">
                        <span class="spinner is-active"></span>
                    </span>
                </div>
                
                <div class="dt-stats">
                    <div class="dt-stat-box">
                        <span class="dt-stat-label">Toplam Kategori:</span>
                        <span class="dt-stat-value" id="dt-total-categories">0</span>
                    </div>
                    <div class="dt-stat-box">
                        <span class="dt-stat-label">Çevrilmiş:</span>
                        <span class="dt-stat-value dt-stat-success" id="dt-translated-categories">0</span>
                    </div>
                    <div class="dt-stat-box">
                        <span class="dt-stat-label">Çevrilmemiş:</span>
                        <span class="dt-stat-value dt-stat-warning" id="dt-untranslated-categories">0</span>
                    </div>
                </div>
                
                <div id="dt-categories-list" class="dt-categories-list">
                    <!-- Kategoriler buraya yüklenecek -->
                </div>
                
                <div id="dt-messages"></div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Tüm kategorileri getir
     */
    public function get_all_categories() {
        $args = array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC'
        );
        
        $categories = get_terms($args);
        
        if (is_wp_error($categories)) {
            return array();
        }
        
        $result = array();
        
        foreach ($categories as $category) {
            $translated = get_term_meta($category->term_id, '_translated_name_tr', true);
            
            $result[] = array(
                'id' => $category->term_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'count' => $category->count,
                'parent' => $category->parent,
                'translated_name' => $translated ? $translated : '',
                'is_translated' => !empty($translated)
            );
        }
        
        return $result;
    }
    
    /**
     * Tek bir kategoriyi çevir
     */
    public function translate_category($category_id) {
        $category = get_term($category_id, 'product_cat');
        
        if (is_wp_error($category) || !$category) {
            return new WP_Error('invalid_category', 'Geçersiz kategori ID.');
        }
        
        // Orijinal adı yedekle (ilk çeviride)
        $original_backup = get_term_meta($category_id, '_original_name_en', true);
        if (empty($original_backup)) {
            update_term_meta($category_id, '_original_name_en', $category->name);
        }
        
        // Kategori adını çevir
        $translation_result = $this->translator->translate(
            $category->name,
            'tr',
            'en',
            'Bu bir e-ticaret ürün kategorisi adıdır.'
        );
        
        if (is_wp_error($translation_result)) {
            return $translation_result;
        }
        
        $translated_name = $translation_result['translated_text'];
        
        // Direkt kategori adını güncelle (VERİTABANINDA)
        $update_result = wp_update_term($category_id, 'product_cat', array(
            'name' => $translated_name
        ));
        
        if (is_wp_error($update_result)) {
            return $update_result;
        }
        
        // Meta bilgileri güncelle
        update_term_meta($category_id, '_translated_name_tr', $translated_name);
        update_term_meta($category_id, '_translation_date', current_time('mysql'));
        update_term_meta($category_id, '_is_translated', '1');
        
        // Açıklama varsa onu da çevir ve direkt güncelle
        $translated_description = '';
        if (!empty($category->description)) {
            // Orijinal açıklamayı yedekle
            $original_desc_backup = get_term_meta($category_id, '_original_description_en', true);
            if (empty($original_desc_backup)) {
                update_term_meta($category_id, '_original_description_en', $category->description);
            }
            
            $desc_result = $this->translator->translate(
                $category->description,
                'tr',
                'en',
                'Bu bir e-ticaret ürün kategorisi açıklamasıdır.'
            );
            
            if (!is_wp_error($desc_result)) {
                $translated_description = $desc_result['translated_text'];
                
                // Direkt açıklamayı güncelle
                wp_update_term($category_id, 'product_cat', array(
                    'description' => $translated_description
                ));
                
                update_term_meta($category_id, '_translated_description_tr', $translated_description);
            }
        }
        
        // Log'a kaydet
        $this->log_translation(
            $category->name,
            $translated_name,
            'en',
            'tr',
            'product_category',
            $category_id
        );
        
        // Cache'leri temizle
        clean_term_cache($category_id, 'product_cat');
        
        return array(
            'success' => true,
            'original_name' => $category->name,
            'translated_name' => $translated_name,
            'translated_description' => $translated_description,
            'from_cache' => $translation_result['from_cache']
        );
    }
    
    /**
     * Çeviriyi veritabanına logla
     */
    private function log_translation($original, $translated, $source_lang, $target_lang, $item_type, $item_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'dynamic_translate_log';
        
        $wpdb->insert(
            $table_name,
            array(
                'original_text' => $original,
                'translated_text' => $translated,
                'source_lang' => $source_lang,
                'target_lang' => $target_lang,
                'item_type' => $item_type,
                'item_id' => $item_id
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d')
        );
    }
    
    /**
     * AJAX: Tek kategori çevir
     */
    public function ajax_translate_single_category() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $category_id = intval($_POST['category_id']);
        
        $result = $this->translate_category($category_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }
    
    /**
     * AJAX: Tüm kategorileri çevir
     */
    public function ajax_translate_all_categories() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $categories = $this->get_all_categories();
        $results = array(
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => array()
        );
        
        foreach ($categories as $category) {
            // Zaten çevrilmişse atla
            if ($category['is_translated']) {
                $results['skipped']++;
                continue;
            }
            
            $result = $this->translate_category($category['id']);
            
            if (is_wp_error($result)) {
                $results['failed']++;
                $results['details'][] = array(
                    'id' => $category['id'],
                    'name' => $category['name'],
                    'status' => 'failed',
                    'message' => $result->get_error_message()
                );
            } else {
                $results['success']++;
                $results['details'][] = array(
                    'id' => $category['id'],
                    'name' => $category['name'],
                    'translated' => $result['translated_name'],
                    'status' => 'success'
                );
            }
            
            // Rate limiting
            sleep(1);
        }
        
        wp_send_json_success($results);
    }
    
    /**
     * AJAX: Kategorileri listele
     */
    public function ajax_get_categories_list() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $categories = $this->get_all_categories();
        
        wp_send_json_success($categories);
    }
    
    /**
     * Kategoriyi orijinal haline geri yükle
     */
    public function restore_category($category_id) {
        $category = get_term($category_id, 'product_cat');
        
        if (is_wp_error($category) || !$category) {
            return new WP_Error('invalid_category', 'Geçersiz kategori ID.');
        }
        
        // Orijinal adı al
        $original_name = get_term_meta($category_id, '_original_name_en', true);
        if (empty($original_name)) {
            return new WP_Error('no_backup', 'Bu kategori için orijinal yedek bulunamadı.');
        }
        
        // Kategori adını geri yükle
        $update_result = wp_update_term($category_id, 'product_cat', array(
            'name' => $original_name
        ));
        
        if (is_wp_error($update_result)) {
            return $update_result;
        }
        
        // Açıklamayı geri yükle (varsa)
        $original_description = get_term_meta($category_id, '_original_description_en', true);
        if (!empty($original_description)) {
            wp_update_term($category_id, 'product_cat', array(
                'description' => $original_description
            ));
        }
        
        // Meta bilgileri temizle
        delete_term_meta($category_id, '_translated_name_tr');
        delete_term_meta($category_id, '_translated_description_tr');
        delete_term_meta($category_id, '_is_translated');
        delete_term_meta($category_id, '_translation_date');
        
        // Cache'leri temizle
        clean_term_cache($category_id, 'product_cat');
        
        return array(
            'success' => true,
            'original_name' => $original_name,
            'category_name' => $category->name
        );
    }
    
    /**
     * AJAX: Tek kategoriyi geri yükle
     */
    public function ajax_restore_single_category() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $category_id = intval($_POST['category_id']);
        
        $result = $this->restore_category($category_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }
    
    /**
     * AJAX: Tüm kategorileri geri yükle
     */
    public function ajax_restore_all_categories() {
        check_ajax_referer('dynamic_translate_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkiniz yok.');
        }
        
        $categories = $this->get_all_categories();
        $results = array(
            'success' => 0,
            'failed' => 0,
            'skipped' => 0
        );
        
        foreach ($categories as $category) {
            // Çevrilmemişse atla
            if (!$category['is_translated']) {
                $results['skipped']++;
                continue;
            }
            
            $result = $this->restore_category($category['id']);
            
            if (is_wp_error($result)) {
                $results['failed']++;
            } else {
                $results['success']++;
            }
        }
        
        wp_send_json_success($results);
    }
}

