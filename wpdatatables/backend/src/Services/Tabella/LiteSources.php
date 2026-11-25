<?php
namespace WPDataTables\Services\Tabella;

defined('ABSPATH') or die('Access denied.');

/**
 * Lite-only: creates a linked table through the same save path as the native constructor
 * (sanitizeTableConfig, saveTableToDB, saveColumns). The premium plugin uses its MCP executor instead.
 */
final class LiteSources
{
    public static function defaultTableConfig(): \stdClass {
        $table = \WDTConfigController::getConfigDefaults();
        $table->show_title = 1;
        $table->responsive = 1;
        $table->file_location = 'wp_any_url';
        $table->columns = [];
        return $table;
    }

    /**
     * @param array $args   title, source_type and either attachment_id or source_url; all checked by SourceService.
     * @param object $parsed Result of Edition::readSourceFile() for the reviewed snapshot.
     * @return array{table_id:int}|\WP_Error
     */
    public static function createLinked(array $args, $parsed) {
        global $wpdb;
        $type = (string) ($args['source_type'] ?? '');
        $attachment = (int) ($args['attachment_id'] ?? 0);
        if (!in_array($type, ['csv', 'xls', 'json'], true) || empty($parsed->table)) {
            return new \WP_Error('tabella_source', __('This source cannot be linked.', 'wpdatatables'));
        }
        $url = $attachment ? wp_get_attachment_url($attachment) : (string) ($args['source_url'] ?? '');
        if (!$url) return new \WP_Error('tabella_source', __('This source cannot be linked.', 'wpdatatables'));

        $table = self::defaultTableConfig();
        $table->title = (string) ($args['title'] ?? '');
        $table->table_type = $type;
        $table->content = esc_url_raw($url);
        // The native JSON reader always takes a URL; CSV and Excel media files are read from disk.
        $table->file_location = $attachment && $type !== 'json' ? 'wp_media_lib' : 'wp_any_url';
        // A linked public URL keeps being read through the bounded, public-address-only reader.
        $table->tabella_public_source = !$attachment;
        $table = \WDTConfigController::sanitizeTableConfig($table);
        \WDTConfigController::saveTableToDB($table);
        if ($wpdb->last_error !== '') return new \WP_Error('tabella_source', __('The table could not be saved.', 'wpdatatables'));
        $id = (int) $wpdb->insert_id;
        if ($id < 1) return new \WP_Error('tabella_source', __('The table could not be saved.', 'wpdatatables'));
        try {
            \WDTConfigController::saveColumns([], $parsed->table, $id);
        } catch (\Exception $error) {
            return new \WP_Error('tabella_source', __('The table columns could not be saved.', 'wpdatatables'));
        }
        return ['table_id' => $id];
    }
}
