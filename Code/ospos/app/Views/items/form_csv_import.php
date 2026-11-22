<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open_multipart('items/importCsvFile/', ['id' => 'csv_form', 'class' => 'form-horizontal']) ?>
    <fieldset id="item_basic_info">

        <div class="form-group form-group-sm">
            <div class="col-xs-12">
                <a href="<?= esc('items/generateCsvFile', 'attr') ?>"><?= lang('Common.download_import_template') ?></a>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <div class="col-xs-12">
                <div class="fileinput fileinput-new input-group" data-provides="fileinput">
                    <div class="form-control" data-trigger="fileinput"><i class="glyphicon glyphicon-file fileinput-exists"></i><span class="fileinput-filename"></span></div>
                    <span class="input-group-addon input-sm btn btn-default btn-file">
                        <span class="fileinput-new"><?= lang('Common.import_select_file') ?></span><span class="fileinput-exists"><?= lang('Common.import_change_file') ?></span><input type="file" id="file_path" name="file_path" accept=".csv">
                    </span>
                    <a href="#" class="input-group-addon input-sm btn btn-default fileinput-exists" data-dismiss="fileinput"><?= lang('Common.import_remove_file') ?></a>
                </div>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <div class="col-xs-12">
                <button type="button" id="csv_preview_button" class="btn btn-info btn-sm"><?= lang('Items.csv_preview') ?></button>
            </div>
        </div>
        <div id="csv_preview_status" role="status" aria-live="polite"></div>
        <div id="csv_preview_table" class="table-responsive" style="max-height: 260px; overflow: auto;" hidden></div>
    </fieldset>
<?= form_close() ?>

<script type="text/javascript">
    // Validation and submit handling
    $(document).ready(function() {
        const form = $('#csv_form');
        const previewButton = form.find('#csv_preview_button');
        const previewStatus = form.find('#csv_preview_status');
        const previewTable = form.find('#csv_preview_table');
        let previewVersion = 0;

        form.find('.fileinput').on('change.bs.fileinput clear.bs.fileinput', function() {
            previewVersion++;
            previewTable.empty().prop('hidden', true);
            previewStatus.empty().removeClass('alert alert-info alert-danger');
            previewButton.prop('disabled', false);
        });

        previewButton.on('click', function() {
            if (!form.valid()) {
                return;
            }
            const version = ++previewVersion;
            previewButton.prop('disabled', true);
            previewTable.empty().prop('hidden', true);
            previewStatus.empty().removeClass('alert alert-info alert-danger');
            form.ajaxSubmit({
                url: '<?= esc(site_url('items/previewCsvFile'), 'js') ?>',
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    if (version !== previewVersion) {
                        return;
                    }
                    previewStatus.addClass(response.success ? 'alert alert-info' : 'alert alert-danger').text(response.message);
                    if (response.success) {
                        const table = $('<table>').addClass('table table-bordered table-condensed');
                        const heading = $('<tr>');
                        response.headers.forEach(function(header) {
                            heading.append($('<th>').text(header));
                        });
                        table.append($('<thead>').append(heading));
                        const body = $('<tbody>');
                        response.rows.forEach(function(values) {
                            const row = $('<tr>');
                            values.forEach(function(value) {
                                row.append($('<td>').css('white-space', 'pre-wrap').text(value));
                            });
                            body.append(row);
                        });
                        previewTable.append(table.append(body)).prop('hidden', false);
                    }
                },
                error: function() {
                    if (version === previewVersion) {
                        previewStatus.addClass('alert alert-danger').text(<?= json_encode(lang('Items.csv_import_failed')) ?>);
                    }
                },
                complete: function() {
                    if (version === previewVersion) {
                        previewButton.prop('disabled', false);
                    }
                }
            });
        });

        form.validate($.extend({
            submitHandler: function(form) {
                $(form).ajaxSubmit({
                    success: function(response) {
                        dialog_support.hide();
                        table_support.handle_submit('<?= esc('items') ?>', response);
                    },
                    dataType: 'json'
                });
            },

            errorLabelContainer: '#error_message_box',

            rules: {
                file_path: 'required'
            },

            messages: {
                file_path: "<?= lang('Common.import_full_path') ?>"
            }
        }, form_support.error));
    });
</script>
