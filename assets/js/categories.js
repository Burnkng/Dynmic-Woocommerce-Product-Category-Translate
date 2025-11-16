/**
 * Dynamic Translate Categories JavaScript
 */

(function($) {
    'use strict';
    
    var categoriesData = [];
    var isTranslating = false;
    
    $(document).ready(function() {
        loadCategories();
        
        /**
         * Kategorileri yenile
         */
        $('#dt-refresh-categories').on('click', function(e) {
            e.preventDefault();
            loadCategories();
        });
        
        /**
         * Tüm kategorileri çevir
         */
        $('#dt-translate-all').on('click', function(e) {
            e.preventDefault();
            
            if (isTranslating) {
                showMessage('Çeviri işlemi devam ediyor, lütfen bekleyin.', 'info');
                return;
            }
            
            var untranslatedCount = categoriesData.filter(function(cat) {
                return !cat.is_translated;
            }).length;
            
            if (untranslatedCount === 0) {
                showMessage('Tüm kategoriler zaten çevrilmiş!', 'info');
                return;
            }
            
            if (!confirm(untranslatedCount + ' adet çevrilmemiş kategori var. Tümünü çevirmek istiyor musunuz?\n\nBu işlem biraz zaman alabilir.')) {
                return;
            }
            
            translateAllCategories();
        });
        
        /**
         * Tek kategori çevir (delegated event)
         */
        $(document).on('click', '.dt-translate-btn', function(e) {
            e.preventDefault();
            
            if (isTranslating) {
                showMessage('Bir çeviri işlemi zaten devam ediyor.', 'info');
                return;
            }
            
            var categoryId = $(this).data('category-id');
            translateSingleCategory(categoryId);
        });
        
        /**
         * Tek kategoriyi geri yükle (delegated event)
         */
        $(document).on('click', '.dt-restore-btn', function(e) {
            e.preventDefault();
            
            if (isTranslating) {
                showMessage('Bir işlem zaten devam ediyor.', 'info');
                return;
            }
            
            var categoryId = $(this).data('category-id');
            var categoryName = $(this).data('category-name');
            
            if (!confirm('Bu kategoriyi orijinal haline geri yüklemek istediğinize emin misiniz?\n\nKategori: ' + categoryName)) {
                return;
            }
            
            restoreSingleCategory(categoryId);
        });
        
        /**
         * Tüm kategorileri geri yükle
         */
        $('#dt-restore-all').on('click', function(e) {
            e.preventDefault();
            
            if (isTranslating) {
                showMessage('Bir işlem zaten devam ediyor.', 'info');
                return;
            }
            
            var translatedCount = categoriesData.filter(function(cat) {
                return cat.is_translated;
            }).length;
            
            if (translatedCount === 0) {
                showMessage('Geri yüklenecek çevrilmiş kategori yok!', 'info');
                return;
            }
            
            if (!confirm(translatedCount + ' adet çevrilmiş kategori var. Tümünü orijinal haline geri yüklemek istiyor musunuz?\n\nBu işlem geri alınamaz!')) {
                return;
            }
            
            restoreAllCategories();
        });
    });
    
    /**
     * Kategorileri yükle
     */
    function loadCategories() {
        showLoading(true);
        
        $.ajax({
            url: dynamicTranslate.ajax_url,
            type: 'POST',
            data: {
                action: 'get_categories_list',
                nonce: dynamicTranslate.nonce
            },
            success: function(response) {
                if (response.success) {
                    categoriesData = response.data;
                    renderCategories();
                    updateStats();
                } else {
                    showMessage('Kategoriler yüklenirken hata oluştu: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('Kategoriler yüklenirken bir hata oluştu.', 'error');
            },
            complete: function() {
                showLoading(false);
            }
        });
    }
    
    /**
     * Kategorileri render et
     */
    function renderCategories() {
        var $list = $('#dt-categories-list');
        
        if (categoriesData.length === 0) {
            $list.html(
                '<div class="dt-empty-state">' +
                    '<span class="dashicons dashicons-category"></span>' +
                    '<h3>Kategori Bulunamadı</h3>' +
                    '<p>Henüz hiç ürün kategorisi eklenmemiş.</p>' +
                '</div>'
            );
            return;
        }
        
        var html = '';
        
        categoriesData.forEach(function(category) {
            var statusClass = category.is_translated ? 'translated' : 'not-translated';
            var statusIcon = category.is_translated ? 'yes-alt' : 'marker';
            var statusText = category.is_translated ? 'Çevrildi' : 'Çevrilmedi';
            var translatedText = category.is_translated 
                ? '<div class="dt-category-translated"><span class="dashicons dashicons-translation"></span> ' + category.translated_name + '</div>'
                : '';
            
            html += '<div class="dt-category-item" data-category-id="' + category.id + '">' +
                        '<div class="dt-category-info">' +
                            '<div class="dt-category-name">' +
                                category.name +
                                '<span class="dt-category-count">(' + category.count + ' ürün)</span>' +
                            '</div>' +
                            translatedText +
                        '</div>' +
                        '<div class="dt-category-actions">' +
                            '<span class="dt-category-status ' + statusClass + '">' +
                                '<span class="dashicons dashicons-' + statusIcon + '"></span>' +
                                statusText +
                            '</span>';
            
            if (!category.is_translated) {
                html += '<button class="dt-translate-btn" data-category-id="' + category.id + '">' +
                            '<span class="dashicons dashicons-translation"></span>' +
                            'Çevir' +
                        '</button>';
            } else {
                html += '<button class="dt-translate-btn" data-category-id="' + category.id + '">' +
                            '<span class="dashicons dashicons-update"></span>' +
                            'Yeniden Çevir' +
                        '</button>' +
                        '<button class="dt-restore-btn" data-category-id="' + category.id + '" data-category-name="' + category.name + '">' +
                            '<span class="dashicons dashicons-undo"></span>' +
                            'Geri Yükle' +
                        '</button>';
            }
            
            html += '</div></div>';
        });
        
        $list.html(html);
    }
    
    /**
     * İstatistikleri güncelle
     */
    function updateStats() {
        var total = categoriesData.length;
        var translated = categoriesData.filter(function(cat) {
            return cat.is_translated;
        }).length;
        var untranslated = total - translated;
        
        $('#dt-total-categories').text(total);
        $('#dt-translated-categories').text(translated);
        $('#dt-untranslated-categories').text(untranslated);
    }
    
    /**
     * Tek kategori çevir
     */
    function translateSingleCategory(categoryId) {
        isTranslating = true;
        
        var $item = $('.dt-category-item[data-category-id="' + categoryId + '"]');
        var $button = $item.find('.dt-translate-btn');
        var originalText = $button.text();
        
        $button.prop('disabled', true).html('<span class="spinner is-active" style="float:none;margin:0;"></span> Çevriliyor...');
        
        $.ajax({
            url: dynamicTranslate.ajax_url,
            type: 'POST',
            data: {
                action: 'translate_single_category',
                nonce: dynamicTranslate.nonce,
                category_id: categoryId
            },
            success: function(response) {
                if (response.success) {
                    showMessage(
                        'Kategori başarıyla çevrildi: <strong>' + response.data.original_name + '</strong> → <strong>' + response.data.translated_name + '</strong>',
                        'success'
                    );
                    loadCategories(); // Kategorileri yeniden yükle
                } else {
                    showMessage('Çeviri hatası: ' + response.data, 'error');
                    $button.prop('disabled', false).html(originalText);
                }
            },
            error: function() {
                showMessage('Çeviri sırasında bir hata oluştu.', 'error');
                $button.prop('disabled', false).html(originalText);
            },
            complete: function() {
                isTranslating = false;
            }
        });
    }
    
    /**
     * Tüm kategorileri çevir
     */
    function translateAllCategories() {
        isTranslating = true;
        
        var $button = $('#dt-translate-all');
        $button.prop('disabled', true);
        
        showLoading(true, 'Tüm kategoriler çevriliyor, lütfen bekleyin...');
        
        // Progress bar oluştur
        var $messages = $('#dt-messages');
        $messages.html(
            '<div class="dt-progress">' +
                '<div class="dt-progress-bar">' +
                    '<div class="dt-progress-fill" style="width: 0%;">0%</div>' +
                '</div>' +
            '</div>'
        );
        
        $.ajax({
            url: dynamicTranslate.ajax_url,
            type: 'POST',
            data: {
                action: 'translate_all_categories',
                nonce: dynamicTranslate.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var message = '<strong>Çeviri tamamlandı!</strong><br>' +
                                  'Başarılı: ' + data.success + '<br>' +
                                  'Başarısız: ' + data.failed + '<br>' +
                                  'Atlanan: ' + data.skipped;
                    
                    showMessage(message, data.failed > 0 ? 'error' : 'success');
                    loadCategories();
                } else {
                    showMessage('Toplu çeviri hatası: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('Toplu çeviri sırasında bir hata oluştu.', 'error');
            },
            complete: function() {
                isTranslating = false;
                showLoading(false);
                $button.prop('disabled', false);
                $('.dt-progress').fadeOut(function() {
                    $(this).remove();
                });
            }
        });
    }
    
    /**
     * Loading göster/gizle
     */
    function showLoading(show, text) {
        var $loading = $('.dt-actions-bar .dt-loading');
        
        if (show) {
            $loading.show();
            if (text) {
                $loading.find('.spinner').after('<span>' + text + '</span>');
            }
        } else {
            $loading.hide().find('span:not(.spinner)').remove();
        }
    }
    
    /**
     * Tek kategoriyi geri yükle
     */
    function restoreSingleCategory(categoryId) {
        isTranslating = true;
        
        var $item = $('.dt-category-item[data-category-id="' + categoryId + '"]');
        var $button = $item.find('.dt-restore-btn');
        var originalText = $button.text();
        
        $button.prop('disabled', true).html('<span class="spinner is-active" style="float:none;margin:0;"></span> Geri yükleniyor...');
        
        $.ajax({
            url: dynamicTranslate.ajax_url,
            type: 'POST',
            data: {
                action: 'restore_single_category',
                nonce: dynamicTranslate.nonce,
                category_id: categoryId
            },
            success: function(response) {
                if (response.success) {
                    showMessage(
                        'Kategori başarıyla geri yüklendi: <strong>' + response.data.original_name + '</strong>',
                        'success'
                    );
                    loadCategories();
                } else {
                    showMessage('Geri yükleme hatası: ' + response.data, 'error');
                    $button.prop('disabled', false).html(originalText);
                }
            },
            error: function() {
                showMessage('Geri yükleme sırasında bir hata oluştu.', 'error');
                $button.prop('disabled', false).html(originalText);
            },
            complete: function() {
                isTranslating = false;
            }
        });
    }
    
    /**
     * Tüm kategorileri geri yükle
     */
    function restoreAllCategories() {
        isTranslating = true;
        
        var $button = $('#dt-restore-all');
        $button.prop('disabled', true);
        
        showLoading(true, 'Tüm kategoriler geri yükleniyor...');
        
        $.ajax({
            url: dynamicTranslate.ajax_url,
            type: 'POST',
            data: {
                action: 'restore_all_categories',
                nonce: dynamicTranslate.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var message = '<strong>Geri yükleme tamamlandı!</strong><br>' +
                                  'Başarılı: ' + data.success + '<br>' +
                                  'Başarısız: ' + data.failed + '<br>' +
                                  'Atlanan: ' + data.skipped;
                    
                    showMessage(message, data.failed > 0 ? 'error' : 'success');
                    loadCategories();
                } else {
                    showMessage('Geri yükleme hatası: ' + response.data, 'error');
                }
            },
            error: function() {
                showMessage('Geri yükleme sırasında bir hata oluştu.', 'error');
            },
            complete: function() {
                isTranslating = false;
                showLoading(false);
                $button.prop('disabled', false);
            }
        });
    }
    
    /**
     * Mesaj göster
     */
    function showMessage(message, type) {
        type = type || 'info';
        
        var $messages = $('#dt-messages');
        var $message = $('<div class="dt-message ' + type + '">' + message + '</div>');
        
        $messages.append($message);
        
        setTimeout(function() {
            $message.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
        
        // Mesaja scroll
        $('html, body').animate({
            scrollTop: $message.offset().top - 100
        }, 500);
    }
    
})(jQuery);

