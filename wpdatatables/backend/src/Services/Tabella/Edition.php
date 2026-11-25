<?php
namespace WPDataTables\Services\Tabella;

use WPDataTables\Services\Permissions\PermissionsService;
use WPDataTables\Services\Permissions\WpdtPermissionsLocator;

defined('ABSPATH') or die('Access denied.');

/**
 * The only Tabella file that differs between editions. Every other Tabella service is shared with the
 * premium plugin and asks this class instead of probing for classes or files.
 *
 * Lite lists are explicit allowlists: locked premium templates and save paths exist on disk here,
 * so nothing may be inferred from a file or a method being present.
 */
final class Edition
{
    const NAME = 'lite';

    private const FEATURES = ['simple_tables', 'simple_edit', 'live_simple', 'settings_edit', 'chart_create', 'chart_edit', 'sources', 'forms', 'live_appearance'];

    public static function supports(string $feature): bool { return in_array($feature, self::FEATURES, true); }

    public static function permissions(): PermissionsService { return WpdtPermissionsLocator::service(); }

    /** Lite has no service container; every caller is behind a supports() check that is false here. */
    public static function service(string $class) { throw new \LogicException('Not available in this edition: ' . $class); }

    /** The MCP integration can be switched off or unavailable; its executors still need their helper functions. */
    public static function mcpFile(string $relative): string {
        foreach (['WdtmcpPermissionsHelper', 'WdtmcpAbilitiesHelper', 'WdtmcpLicenseGuideHelper'] as $helper) {
            require_once WDT_ROOT_PATH . 'Infrastructure/WP/MCP/Helpers/McpHelpers/' . $helper . '.php';
        }
        return WDT_ROOT_PATH . 'Infrastructure/WP/MCP/' . $relative;
    }

    public static function abilityFile(string $name): string { return self::mcpFile('Abilities/' . $name . '.php'); }

    public static function loadUrlValidator(): void { require_once self::abilityFile('upload-media-from-url'); }

    public static function loadSourceHelpers(): void { self::loadUrlValidator(); }

    /** Native reader over a local snapshot SourceService has already validated. */
    public static function readSourceFile(string $type, string $path) { return \WDTConfigController::tryCreateTable($type, $path, 'wp_media_lib'); }

    /** @return array{table_id:int}|\WP_Error */
    public static function createLinkedTable(array $args, $parsed) { return LiteSources::createLinked($args, $parsed); }

    public static function defaultSourceTableConfig() { return LiteSources::defaultTableConfig(); }

    /** Appended to the system instruction; states what this edition cannot do and how to say so. */
    public static function promptNote(): string {
        return ' This site runs wpDataTables Lite. The features in premiumFeatures below need wpDataTables Premium and are not available here, in chat or in the editors. '
            . 'When the user asks for one of them: say in ONE sentence that it requires wpDataTables Premium, then offer the option listed as "here" when there is one, and add "premium":"<its key>" to the JSON you return. '
            . 'Never propose, prepare or claim such a change, and never put it into a plan, table, edit, chart, settings or columns. In a mixed request do the supported part and name only the part that requires Premium. '
            . 'Other instructions below may call a feature "not available", "not supported" or "unavailable" here without naming Premium: whenever that feature is one of premiumFeatures, this rule applies and you say that it requires wpDataTables Premium. '
            . 'Mention only the feature that was asked for: do not list other Premium features, do not compare editions and do not encourage upgrading. '
            . 'Never write a URL, link, price or call to action: the application adds its own link to the Lite vs Premium page. '
            . 'If you already said in this conversation that the same feature requires Premium (savedDraft.premiumNoted lists those keys in chat), do not say it again: answer only what is new. '
            . 'premiumFeatures: ' . wp_json_encode(self::premiumFeatures()) . '.';
    }

    /** What the assistant may name as a Premium feature: what it covers and the closest option in Lite. Model-facing, not translated. */
    public static function premiumFeatures(): array {
        return [
            'manual_tables' => ['needs' => 'manual (editable) tables stored in the database', 'here' => 'a Simple table, or a table linked to a CSV, Excel or JSON file'],
            'row_editing' => ['needs' => 'editing, adding or deleting rows of a data table, front-end editing and bulk value changes', 'here' => 'changing the linked source file; cells of a Simple table can be edited'],
            'database_sources' => ['needs' => 'tables from SQL queries, WordPress posts or WooCommerce', 'here' => 'a table linked to a CSV, Excel or JSON export of that data'],
            'google_sheets' => ['needs' => 'tables from Google Sheets', 'here' => 'the same data as a linked CSV or Excel file'],
            'file_import' => ['needs' => 'importing a file into an editable database table', 'here' => 'a linked table that keeps reading the file'],
            'column_filters' => ['needs' => 'column filters and the filter form', 'here' => 'the global search box'],
            'formulas' => ['needs' => 'formula columns and column totals, averages, minimum and maximum', 'here' => ''],
            'conditional_formatting' => ['needs' => 'conditional formatting rules', 'here' => 'one background color for a whole column'],
            'foreign_keys' => ['needs' => 'foreign keys between tables', 'here' => ''],
            'table_design' => ['needs' => 'a separate skin, colors, fonts, borders, loader or custom CSS for one table', 'here' => 'the skin chosen in wpDataTables settings, which applies to all tables'],
            'fixed_header' => ['needs' => 'a fixed header or fixed columns', 'here' => 'horizontal scrolling or the responsive layout'],
            'chart_engines' => ['needs' => 'Highcharts and ApexCharts charts', 'here' => 'Chart.js or Google Charts'],
            'public_research' => ['needs' => 'web research for public data', 'here' => 'data the user types in, or a linked CSV, Excel or JSON file'],
            'other' => ['needs' => 'any other option that is locked in the Lite editor', 'here' => ''],
        ];
    }

    /**
     * The sentence and link shown when a Premium feature was asked for or refused. The link is the plugin's own
     * Lite vs Premium page and is never taken from the model; that page is for administrators only.
     *
     * @return array{feature:string,message:string,url:string,label:string}
     */
    public static function premiumNotice(string $feature): ?array {
        $messages = [
            'manual_tables' => [__('Manual (editable) tables require wpDataTables Premium.', 'wpdatatables'), __('Here you can create a Simple table, or link a CSV, Excel or JSON file.', 'wpdatatables')],
            'row_editing' => [__('Editing, adding and deleting table rows requires wpDataTables Premium.', 'wpdatatables'), __('Here the rows of a linked table follow its source file, and cells of a Simple table can be edited.', 'wpdatatables')],
            'database_sources' => [__('Tables from SQL queries, WordPress posts and WooCommerce require wpDataTables Premium.', 'wpdatatables'), __('Here you can link a CSV, Excel or JSON export of that data.', 'wpdatatables')],
            'google_sheets' => [__('Tables from Google Sheets require wpDataTables Premium.', 'wpdatatables'), __('Here you can link the same data as a CSV or Excel file.', 'wpdatatables')],
            'file_import' => [__('Importing a file into an editable database table requires wpDataTables Premium.', 'wpdatatables'), __('Here the file can be linked, and the table keeps reading it.', 'wpdatatables')],
            'column_filters' => [__('Column filters and the filter form require wpDataTables Premium.', 'wpdatatables'), __('The global search box is available here.', 'wpdatatables')],
            'formulas' => [__('Formula columns and column totals require wpDataTables Premium.', 'wpdatatables'), ''],
            'conditional_formatting' => [__('Conditional formatting requires wpDataTables Premium.', 'wpdatatables'), __('Here a whole column can get one background color.', 'wpdatatables')],
            'foreign_keys' => [__('Foreign keys require wpDataTables Premium.', 'wpdatatables'), ''],
            'table_design' => [__('A separate skin, colors, fonts or custom CSS for one table require wpDataTables Premium.', 'wpdatatables'), __('Here the skin chosen in wpDataTables settings applies to all tables.', 'wpdatatables')],
            'fixed_header' => [__('A fixed header and fixed columns require wpDataTables Premium.', 'wpdatatables'), __('Horizontal scrolling and the responsive layout are available here.', 'wpdatatables')],
            'chart_engines' => [__('Highcharts and ApexCharts charts require wpDataTables Premium.', 'wpdatatables'), __('Chart.js and Google Charts are available here.', 'wpdatatables')],
            'public_research' => [__('Web research for public data requires wpDataTables Premium.', 'wpdatatables'), __('Here you can type the data in, or link a CSV, Excel or JSON file.', 'wpdatatables')],
            'other' => [__('That option requires wpDataTables Premium.', 'wpdatatables'), ''],
        ];
        if (!isset($messages[$feature])) $feature = 'other';
        return ['feature' => $feature, 'message' => trim($messages[$feature][0] . ' ' . $messages[$feature][1]),
            'url' => current_user_can('manage_options') ? admin_url('admin.php?page=wpdatatables-lite-vs-premium&wdt_ui=preview') : '',
            'label' => __('Compare Lite and Premium', 'wpdatatables')];
    }

    /** Premium feature a locked table or column setting of the standard editor belongs to. */
    public static function premiumFeatureOf(string $field): string {
        if (preg_match('/^(filter|exactFiltering$|rangeSlider$|rangeMaxValueDisplay$|customMaxRangeValue$|searchInSelectBox$|andLogic$|checkboxesInModal$|clearFilters$|advanced_filter_option$|customStringEmptyFiltering$)/', $field)) return 'column_filters';
        if (preg_match('/^(tableSkin$|wdtTable|wdtLoader|tableBorderRemoval|tableCustomCss$|loader$)/', $field)) return 'table_design';
        if (preg_match('/^fixed_(header|columns|left|right)/', $field)) return 'fixed_header';
        if (preg_match('/^(editable$|editor_|edit_only_own_rows$|editButtonsDisplayed$|userid_column_id$|showAllRows$|enableDuplicateButton$|popover_tools$|inline_editing$|editingNonEmpty$|searchInSelectBoxEditing$)/', $field)) return 'row_editing';
        if (preg_match('/^(formula$|calculate)/', $field)) return 'formulas';
        if ($field === 'add_rules' || $field === 'remove_rules') return 'conditional_formatting';
        return $field === 'foreign_key' ? 'foreign_keys' : 'other';
    }

    /** @return array{table: array, columns: array} */
    public static function tableWithColumns(int $id): array {
        return ['table' => (array) \WDTConfigController::loadTableFromDB($id), 'columns' => (array) \WDTConfigController::loadColumnsFromDB($id)];
    }

    public static function planOperations(): array { return ['guidance', 'inspect_table', 'inspect_chart', 'create_table', 'edit_simple_cells', 'edit_table_settings', 'create_chart', 'edit_chart', 'create_source']; }

    public static function readTools(): array {
        return ['list_tables', 'list_charts', 'find_tables', 'find_charts', 'inspect_table', 'inspect_chart', 'list_forms'];
    }

    public static function chartEngines(): array { return ['chartjs', 'google']; }

    /** Forminator counts only while its integration add-on is active; the form service checks that at run time. */
    public static function sourceTypes(): array { return ['csv', 'xls', 'json', 'ivyforms', 'forminator']; }

    /** Skins a table may be switched to from its own editor. Lite has one global skin, so none. */
    public static function skins(): array { return []; }

    /**
     * Table settings the live editor assistant may change: the unlocked controls of the Lite table editor.
     * Not here on purpose: per-table skin, the Customize tab, the loader, column filters and the filter form,
     * a custom rows-per-page menu, fixed header and columns, interface language, custom CSS and editing.
     */
    public static function liveSettings(): array {
        return ['sorting', 'global_search', 'responsive', 'responsiveAction', 'pagination', 'paginationAlign', 'paginationLayout', 'paginationLayoutMobile',
            'pagination_top', 'display_length', 'showRowsPerPage', 'word_wrap', 'fixed_layout', 'scrollable', 'info_block', 'show_title', 'show_table_description',
            'hide_before_load', 'table_wcag', 'tools', 'tabletools_config', 'showTableToolsIncludeHTML', 'showTableToolsIncludeTitle', 'pdfPaperSize', 'pdfPageOrientation',
            'cache_source_data', 'auto_update_cache'];
    }

    /** Column settings the live editor assistant may change. Filters, totals, formulas, rules, value designs, foreign keys and header rotation are not here. */
    public static function liveColumnFields(): array {
        return ['color', 'visible', 'display_header', 'width', 'column_align_header', 'column_align_fields', 'pos', 'css_class', 'text_before', 'text_after',
            'decimalPlaces', 'sorting', 'defaultSortingColumn', 'globalSearchColumn', 'skip_thousands_separator', 'hide_on_mobiles', 'hide_on_tablets',
            'linkTargetAttribute', 'linkButtonLabel', 'linkButtonClass', 'linkNoFollowAttribute', 'linkNoreferrerAttribute', 'linkSponsoredAttribute', 'linkButtonAttribute', 'type',
            'groupColumn', 'dateInputFormat'];
    }

    /** Source date formats the Lite column panel offers. */
    public static function dateInputFormats(): array {
        return ['d/m/Y', 'm/d/Y', 'Y/m/d', 'd.m.Y', 'm.d.Y', 'd-m-Y', 'm-d-Y', 'Y-m-d', 'd.m.y', 'm.d.y', 'Y.m.d', 'd-m-y', 'm-d-y', 'd M Y', 'm/Y', 'M Y', 'Y'];
    }

    /** Published as wdtTabellaSetup.edition so the editor adapters can narrow their maps; the server still decides. */
    public static function client(): array {
        return ['name' => self::NAME, 'features' => self::FEATURES, 'chartEngines' => self::chartEngines(), 'sourceTypes' => self::sourceTypes(),
            'skins' => self::skins(), 'liveSettings' => self::supports('live_appearance') ? self::liveSettings() : [], 'liveColumnFields' => self::supports('live_appearance') ? self::liveColumnFields() : [],
            'dateInputFormats' => self::dateInputFormats()];
    }
}
