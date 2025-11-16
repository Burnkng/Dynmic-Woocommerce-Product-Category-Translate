<?php
/**
 * ChatGPT Translator Class
 * OpenAI API ile çeviri işlemlerini yönetir
 */

if (!defined('ABSPATH')) {
    exit;
}

class Dynamic_Translate_ChatGPT_Translator {
    
    private $api_key;
    private $model;
    private $api_url = 'https://api.openai.com/v1/chat/completions';
    
    /**
     * Constructor
     */
    public function __construct() {
        $settings = get_option('dynamic_translate_settings');
        $this->api_key = isset($settings['api_key']) ? $settings['api_key'] : '';
        $this->model = isset($settings['model']) ? $settings['model'] : 'gpt-3.5-turbo';
    }
    
    /**
     * API anahtarını ayarla
     */
    public function set_api_key($api_key) {
        $this->api_key = $api_key;
    }
    
    /**
     * Modeli ayarla
     */
    public function set_model($model) {
        $this->model = $model;
    }
    
    /**
     * Metni çevir
     * 
     * @param string $text Çevrilecek metin
     * @param string $target_lang Hedef dil (varsayılan: tr)
     * @param string $source_lang Kaynak dil (varsayılan: en)
     * @param string $context Ek bağlam bilgisi
     * @return array|WP_Error Çeviri sonucu veya hata
     */
    public function translate($text, $target_lang = 'tr', $source_lang = 'en', $context = '') {
        
        // API anahtarı kontrolü
        if (empty($this->api_key)) {
            return new WP_Error('no_api_key', 'OpenAI API anahtarı bulunamadı.');
        }
        
        // Boş metin kontrolü
        if (empty(trim($text))) {
            return new WP_Error('empty_text', 'Çevrilecek metin boş.');
        }
        
        // Cache kontrol et
        $cache_key = 'dt_' . md5($text . $target_lang . $source_lang);
        $cached_translation = get_transient($cache_key);
        
        if ($cached_translation !== false) {
            return array(
                'success' => true,
                'translated_text' => $cached_translation,
                'from_cache' => true
            );
        }
        
        // Prompt hazırla
        $prompt = $this->prepare_prompt($text, $target_lang, $source_lang, $context);
        
        // API isteği hazırla
        $body = array(
            'model' => $this->model,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'Sen profesyonel bir çevirmensin. Sadece çeviriyi yap, hiçbir ek açıklama veya yorum ekleme. Verilen metni olduğu gibi çevir.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => 0.3,
            'max_tokens' => 1000
        );
        
        // API isteği gönder
        $response = wp_remote_post($this->api_url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key
            ),
            'body' => json_encode($body),
            'timeout' => 30
        ));
        
        // Hata kontrolü
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Bilinmeyen API hatası';
            
            return new WP_Error('api_error', 'OpenAI API Hatası: ' . $error_message, array('code' => $response_code));
        }
        
        // Yanıtı parse et
        $data = json_decode($response_body, true);
        
        if (!isset($data['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', 'API yanıtı geçersiz.');
        }
        
        $translated_text = trim($data['choices'][0]['message']['content']);
        
        // Tırnak işaretlerini temizle (ChatGPT bazen tırnak içinde döndürür)
        $translated_text = trim($translated_text, '"\'');
        
        // Cache'e kaydet (24 saat)
        set_transient($cache_key, $translated_text, DAY_IN_SECONDS);
        
        return array(
            'success' => true,
            'translated_text' => $translated_text,
            'from_cache' => false,
            'usage' => isset($data['usage']) ? $data['usage'] : null
        );
    }
    
    /**
     * Prompt hazırla
     */
    private function prepare_prompt($text, $target_lang, $source_lang, $context) {
        
        $lang_names = array(
            'tr' => 'Türkçe',
            'en' => 'İngilizce',
            'de' => 'Almanca',
            'fr' => 'Fransızca',
            'es' => 'İspanyolca',
            'it' => 'İtalyanca',
            'ar' => 'Arapça',
            'ru' => 'Rusça'
        );
        
        $target_lang_name = isset($lang_names[$target_lang]) ? $lang_names[$target_lang] : $target_lang;
        $source_lang_name = isset($lang_names[$source_lang]) ? $lang_names[$source_lang] : $source_lang;
        
        $prompt = "Lütfen aşağıdaki metni $source_lang_name dilinden $target_lang_name diline çevir. Sadece çevrilmiş metni döndür, başka bir şey ekleme.\n\n";
        
        if (!empty($context)) {
            $prompt .= "Bağlam: $context\n\n";
        }
        
        $prompt .= "Metin: $text";
        
        return $prompt;
    }
    
    /**
     * Toplu çeviri yap
     * 
     * @param array $texts Çevrilecek metinler
     * @param string $target_lang Hedef dil
     * @param string $source_lang Kaynak dil
     * @return array Çeviri sonuçları
     */
    public function translate_bulk($texts, $target_lang = 'tr', $source_lang = 'en') {
        $results = array();
        
        foreach ($texts as $key => $text) {
            $result = $this->translate($text, $target_lang, $source_lang);
            
            if (is_wp_error($result)) {
                $results[$key] = array(
                    'success' => false,
                    'error' => $result->get_error_message(),
                    'original' => $text
                );
            } else {
                $results[$key] = array(
                    'success' => true,
                    'original' => $text,
                    'translated' => $result['translated_text'],
                    'from_cache' => $result['from_cache']
                );
            }
            
            // Rate limiting için kısa bir bekleme
            if (!$result['from_cache']) {
                sleep(1);
            }
        }
        
        return $results;
    }
    
    /**
     * API bağlantısını test et
     */
    public function test_connection() {
        $test_text = "Hello";
        $result = $this->translate($test_text, 'tr', 'en');
        
        if (is_wp_error($result)) {
            return array(
                'success' => false,
                'message' => $result->get_error_message()
            );
        }
        
        return array(
            'success' => true,
            'message' => 'API bağlantısı başarılı! Test çevirisi: "' . $result['translated_text'] . '"'
        );
    }
}

