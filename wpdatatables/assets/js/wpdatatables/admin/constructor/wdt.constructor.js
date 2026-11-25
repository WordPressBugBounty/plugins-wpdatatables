var constructedTableData = {
    name: '',
    method: '',
    table_description: '',
    columnCount: 0,
    columns: []
};



// Keep opt-in admin presentation when the existing wizard changes screens.
function wdtConstructorPreviewUrl(destination) {
    if (!document.querySelector('.wdt-editor-refresh')) return destination;
    var url = new URL(destination, window.location.href);
    if (url.origin === window.location.origin && url.searchParams.get('page') === 'wpdatatables-constructor') url.searchParams.set('wdt_ui', 'preview');
    return url.href;
}

(function ($) {

    var wdtNonce = $('#wdtNonce').val();
    var customUploader;
    var nextStepButton = $('#wdt-constructor-next-step');
    var previousStepButton = $('#wdt-constructor-previous-step');

    // Keep the native template buttons and handlers; only group their existing panels.
    var simpleSetup = document.querySelector('.wdt-editor-refresh #wpdt-simple-setup-data');
    if (simpleSetup) {
        var categories = Array.from(simpleSetup.querySelectorAll('.wdt-category-heading'));
        var tabs = document.createElement('div');
        tabs.className = 'wdt-template-tabs';
        tabs.setAttribute('role', 'tablist');
        var libraryHeading = simpleSetup.querySelector('.wdt-template-library-heading');
        libraryHeading.id = 'wdt-template-library-heading';
        tabs.setAttribute('aria-labelledby', libraryHeading.id);
        libraryHeading.after(tabs);
        var panels = [];
        categories.forEach(function (heading, index) {
            var headingRow = heading.closest('.row');
            var row = headingRow.nextElementSibling;
            if (!row || !row.querySelector('.wdt-simple-table-template')) return;
            var panel = document.createElement('div');
            panel.className = 'row';
            while (row && !row.querySelector('.wdt-category-heading') && row.querySelector('.wdt-simple-table-template')) {
                var followingRow = row.nextElementSibling;
                Array.from(row.children).forEach(function (child) { panel.appendChild(child); });
                row.remove();
                row = followingRow;
            }
            headingRow.after(panel);
            var tab = document.createElement('button');
            tab.type = 'button'; tab.id = 'wdt-template-tab-' + index;
            tab.setAttribute('role', 'tab');
            panel.id = 'wdt-template-panel-' + index;
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.classList.add('wdt-template-panel');
            tab.setAttribute('aria-controls', panel.id);
            tab.textContent = heading.dataset.wdtCategoryLabel + ' (' + panel.querySelectorAll('.wdt-simple-table-template').length + ')';
            headingRow.hidden = true;
            headingRow.classList.add('wdt-template-legacy-heading');
            panels.push({tab: tab, panel: panel});
            tabs.appendChild(tab);
            tab.addEventListener('click', function () { selectTemplateCategory(index); });
            tab.addEventListener('keydown', function (event) {
                var target = index;
                if (event.key === 'ArrowRight') target = (index + 1) % panels.length;
                else if (event.key === 'ArrowLeft') target = (index + panels.length - 1) % panels.length;
                else if (event.key === 'Home') target = 0;
                else if (event.key === 'End') target = panels.length - 1;
                else return;
                event.preventDefault(); selectTemplateCategory(target); panels[target].tab.focus();
            });
        });
        function selectTemplateCategory(index) {
            panels.forEach(function (item, position) {
                var selected = index === position;
                item.tab.setAttribute('aria-selected', String(selected));
                item.tab.tabIndex = selected ? 0 : -1;
                item.panel.hidden = !selected;
            });
        }
        selectTemplateCategory(0);
    }

    

    $('.wdt-constructor-type-selecter-block .card:not([data-toggle="html-premium-popover"])').on('click', function () {
        $('.wdt-constructor-type-selecter-block .card').removeClass('selected').addClass('not-selected');
        $(this).addClass('selected').removeClass('not-selected');
        nextStepButton.prop('disabled', false);
        if ($(this).closest('.wdt-editor-refresh').length) {
            nextStepButton.trigger('click');
            var nextPanel = $('.wdt-editor-refresh .wdt-constructor-step:visible').first();
            if (nextPanel.length && nextPanel.data('step') !== 1) {
                nextPanel.attr('tabindex', '-1').trigger('focus');
            }
        }
    });
    $('.wdt-editor-refresh .wdt-constructor-type-selecter-block .card:not(.wdt-premium-feature):not(.wdt-ai-constructor-card)')
        .attr({role: 'button', tabindex: '0'})
        .on('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                $(this).trigger('click');
            }
        });

    /**
     * Next step handler
     */
    nextStepButton.click(function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        var $curStepBlock = $('div.wdt-constructor-step:visible:eq(0)');
        var curStep = $curStepBlock.data('step');

        switch (curStep) {
            case 1:
                $curStepBlock.hide();
                previousStepButton.prop('disabled', false);
                var inputMethod = $('.wdt-constructor-type-selecter-block .card.selected').data('value');
                constructedTableData.method = inputMethod;
                switch (inputMethod) {
                    case 'simple':
                        $('div.wdt-constructor-step[data-step="1-0"]').animateFadeIn();
                        nextStepButton.hide();
                        previousStepButton.prop('disabled', false);
                        previousStepButton.hide();
                        $('.wdt-constructor-create-custom-buttons').show();
                        break;
                    case 'ivyforms':
                        $('.wdt-preload-layer').animateFadeIn();
                        window.location.replace(wdtConstructorPreviewUrl(window.location.pathname + '?page=wpdatatables-constructor&source=ivyforms'));
                        break;
                    case 'source':
                    default:
                        $('.wdt-preload-layer').animateFadeIn();
                        window.location.replace(wdtConstructorPreviewUrl(window.location.pathname + '?page=wpdatatables-constructor&source'));
                        break;
                }
                break;

            
        }
    });

    /**
     * Change table name for Simple table
     */
    $('#wdt-constructor-simple-table-name').change(function (e) {
        e.preventDefault();
        constructedTableData.name = $(this).val();
    });
    /**
     * Change table description for Simple table
     */
    $('#wdt-constructor-simple-table-description').change(function (e) {
        e.preventDefault();
        constructedTableData.table_description = $(this).val();
    });

    /**
     * Handler which creates the table
     */
    $('#wdt-simple-table-constructor').click(function (e) {
        e.preventDefault();
        $('.wdt-preload-layer').animateFadeIn();
        if (constructedTableData.method == 'simple'){

            var columns = $('#wdt-simple-table-number-of-columns').val(),
                rows = $('#wdt-simple-table-number-of-rows').val(),
                wdtNonce = $('#wdtNonce').val();

            if (columns == "" || columns == 0) {
                wdtNotify(wpdatatables_edit_strings.error, wpdatatables_edit_strings.numberOfColumnsError, 'danger');
                $('.wdt-preload-layer').animateFadeOut();
                return;
            }

            if ( rows == "" || rows == 0) {
                wdtNotify(wpdatatables_edit_strings.error, wpdatatables_edit_strings.numberOfRowsError, 'danger');
                $('.wdt-preload-layer').animateFadeOut();
                return;
            }

            var colWidths = Array(parseInt(columns)).fill(null).map((u, i) => i)

            $('#wdt-constructor-simple-table-name').change();
            $('#wdt-constructor-simple-table-description').change();

            constructedTableData.title = constructedTableData.name;
            constructedTableData.table_type = constructedTableData.method;
            constructedTableData.content = {};
            constructedTableData.content.rowNumber = parseInt(rows);
            constructedTableData.content.colNumber = parseInt(columns);
            constructedTableData.content.colHeaders = [];
            constructedTableData.content.mergedCells = [];
            constructedTableData.content.reloadCounter = 0;
            constructedTableData.content.colWidths = colWidths.fill(100,0,parseInt(columns));
            constructedTableData.advanced_settings = {};
            constructedTableData.advanced_settings.table_description = constructedTableData.table_description;

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpdatatables_create_simple_table',
                    tableData: JSON.stringify(constructedTableData),
                    templateId : 0,
                    wdtNonce: wdtNonce
                },
                success: function (link) {
                    window.location = wdtConstructorPreviewUrl(link);
                },
                error: function (data) {
                    $('#wdt-error-modal .modal-body').html('There was an error while trying to generate the table! ' + data.statusText + ' ' + data.responseText);
                    $('#wdt-error-modal').modal('show');
                    $('.wdt-preload-layer').animateFadeOut();
                }
            })

        }

    });
    $('.wdt-simple-table-template').hover(function (e) {
        $('.wdt-simple-table-template').removeClass('selected')
        $(this).addClass('selected')
    });
    $('.wdt-simple-table-template .wdt-simple-table-constructor').click(function (e) {
        e.preventDefault();
        $('.wdt-preload-layer').animateFadeIn();
        if (constructedTableData.method == 'simple'){

            $('#wdt-constructor-simple-table-name').change();
            $('#wdt-constructor-simple-table-description').change();

            constructedTableData.advanced_settings = {};
            constructedTableData.advanced_settings.table_description = constructedTableData.table_description;
            constructedTableData.content = {};
            constructedTableData.title = constructedTableData.name;
            constructedTableData.table_type = constructedTableData.method;
            constructedTableData.templateId = $(this).parent().parent().data('template_id')

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpdatatables_create_simple_table',
                    tableData: JSON.stringify(constructedTableData),
                    templateId: constructedTableData.templateId,
                    wdtNonce: wdtNonce
                },
                success: function (link) {
                    window.location = wdtConstructorPreviewUrl(link);
                },
                error: function (data) {
                    $('#wdt-error-modal .modal-body').html('There was an error while trying to generate the table! ' + data.statusText + ' ' + data.responseText);
                    $('#wdt-error-modal').modal('show');
                    $('.wdt-preload-layer').animateFadeOut();
                }
            })

        }

    });
    

})(jQuery);
