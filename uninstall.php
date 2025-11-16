<?php
/**
 * Eklenti Kaldırma İşlemleri
 * Eklenti silindiğinde çalışır
 */

// Direkt erişimi engelle
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Eklenti ayarlarını sil
delete_option('dynamic_translate_settings');

// Transientleri temizle
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '%_transient_dt_%' OR option_name LIKE '%_transient_timeout_dt_%'");

// Log tablosunu sil (isteğe bağlı - yorumu kaldırarak aktif edebilirsiniz)
// $table_name = $wpdb->prefix . 'dynamic_translate_log';
// $wpdb->query("DROP TABLE IF EXISTS {$table_name}");

// Term meta verilerini sil (isteğe bağlı - yorumu kaldırarak aktif edebilirsiniz)
// $wpdb->query("DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '_translated_%'");
// $wpdb->query("DELETE FROM {$wpdb->termmeta} WHERE meta_key = '_translation_date'");

// Cache'leri temizle
wp_cache_flush();

