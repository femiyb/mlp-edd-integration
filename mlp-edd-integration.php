<?php  
/**  
 * Plugin Name: MultilingualPress EDD Integration  
 * Description: Preserves Easy Digital Downloads meta fields during MultilingualPress post copying and linking  
 * Version: 0.0.1  
 * Author: Femi
 * Requires at least: 5.0  
 * Tested up to: 6.3  
 * Requires PHP: 7.4  
 */  
  
// Prevent direct access  
  
if (!defined('ABSPATH')) {  
    exit;  
}  
  
class MLP_EDD_Integration {  
      
    private const EDD_META_KEYS = [  
        'edd_price', '_variable_pricing', '_edd_price_options_mode',   
        'edd_variable_prices', '_edd_default_price_id', 'edd_download_files',  
        '_edd_product_type', '_edd_bundled_products', '_edd_bundled_products_conditions',  
        '_edd_hide_purchase_link', '_edd_download_tax_exclusive', '_edd_button_behavior',  
        '_edd_quantities_disabled', 'edd_product_notes', '_edd_purchase_text',  
        '_edd_purchase_style', '_edd_purchase_color'  
    ];  
  
    private $preservedMeta = [];  
  
    public function __construct() {  
        add_action('plugins_loaded', [$this, 'init']);  
    }  
  
    public function init(): void {  
        if (!$this->isEDDActive() || !$this->isMLPActive()) {  
            return;  
        }  
  
        // Use the CORRECT filter from PostRelationSaveHelper  
        add_filter('multilingualpress.sync_post_meta_keys', [$this, 'handleCopyEDDFields'], 10, 3);  
          
        // Preserve meta during regular saves (non-copy operations)  
        add_action('multilingualpress.metabox_before_update_remote_post', [$this, 'preserveEDDMeta'], 10, 3);  
        add_action('multilingualpress.metabox_after_update_remote_post', [$this, 'restoreEDDMeta'], 10, 3);  
    }  
  
    /**  
     * Handle EDD field copying - follows ACF pattern but with correct filter  
     */  
    public function handleCopyEDDFields(array $keysToSync, $context, $request): array {  
        $multilingualpress = $request->bodyValue('multilingualpress', INPUT_POST, FILTER_DEFAULT, FILTER_FORCE_ARRAY);  
        $sourcePostId = $context->sourcePostId();  
        $remoteSiteId = $context->remoteSiteId();  
        $translation = (array) ($multilingualpress["site-{$remoteSiteId}"] ?? []);  
          
        // Check if copy content is requested and this is an EDD download  
        $copyContentIsChecked = (bool) ($translation['remote-content-copy'] ?? false);  
          
        if (!$translation || !$copyContentIsChecked || get_post_type($sourcePostId) !== 'download') {  
            return $keysToSync;  
        }  
  
        // Add EDD meta keys to sync  
        return array_merge($keysToSync, self::EDD_META_KEYS);  
    }  
  
    /**  
     * Preserve EDD meta before MultilingualPress updates remote post  
     */  
    public function preserveEDDMeta($context, $post, $operation): void {  
        $remotePostId = $context->remotePostId();  
          
        if (!$remotePostId || get_post_type($remotePostId) !== 'download') {  
            return;  
        }  
  
        // Store current EDD meta values  
        $this->preservedMeta[$remotePostId] = [];  
        foreach (self::EDD_META_KEYS as $metaKey) {  
            $value = get_post_meta($remotePostId, $metaKey, true);  
            if ($value !== '') {  
                $this->preservedMeta[$remotePostId][$metaKey] = $value;  
            }  
        }  
    }  
  
    /**  
     * Restore EDD meta after MultilingualPress updates remote post  
     */  
    public function restoreEDDMeta($context, $post, $operation): void {  
        $remotePostId = $context->remotePostId();  
          
        if (!$remotePostId || !isset($this->preservedMeta[$remotePostId])) {  
            return;  
        }  
  
        // Restore preserved EDD meta  
        foreach ($this->preservedMeta[$remotePostId] as $metaKey => $value) {  
            update_post_meta($remotePostId, $metaKey, $value);  
        }  
  
        // Clean up  
        unset($this->preservedMeta[$remotePostId]);  
    }  
  
    private function isEDDActive(): bool {  
        return class_exists('Easy_Digital_Downloads');  
    }  
  
    private function isMLPActive(): bool {  
        return class_exists('Inpsyde\\MultilingualPress\\Framework\\Module\\ModuleManager');  
    }  
}  
  
new MLP_EDD_Integration();
