<?php echo $header; ?><?php echo $column_left; ?>
<div id="content">
  <div class="page-header">
    <div class="container-fluid">
      <?php if ($version && empty($ext)) { ?>
        <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> Обновите модуль
          <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
      <?php } ?>
      <?php if ($ext) { ?>
        <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i>
          <?php echo $ext; ?>
          <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
      <?php } ?>
      <div class="pull-right">
        <?php if ($version) { ?>
          <a href="<?php echo $update; ?>" data-toggle="tooltip" title="<?php echo $button_update; ?>" class="btn btn-success"><i class="fa fa-refresh"></i></a>
        <?php } ?>
        <button type="submit" form="form-slideshow" data-toggle="tooltip" title="<?php echo $button_save; ?>" class="btn btn-primary"><i class="fa fa-save"></i></button>
        <a href="<?php echo $cancel; ?>" data-toggle="tooltip" title="<?php echo $button_cancel; ?>" class="btn btn-default"><i class="fa fa-reply"></i></a>
      </div>
      <h1><?php echo $heading_title; ?></h1>
      <ul class="breadcrumb">
        <?php foreach ($breadcrumbs as $breadcrumb) { ?>
          <li><a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a></li>
        <?php } ?>
      </ul>
    </div>
  </div>
  <div class="container-fluid">
    <?php if ($error_warning) { ?>
      <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?php echo $error_warning; ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
      </div>
    <?php } ?>
    <?php if ($error) { ?>
      <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i>
        <span><?php echo $error; ?></span>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
      </div>
    <?php } ?>
    <div class="panel panel-default">
      <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-pencil"></i> <?php echo $text_edit; ?></h3>
      </div>
      <div class="panel-body">
        <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form-slideshow" class="form-horizontal">
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-status"><?php echo $text_version; ?></label>
            <div class="col-sm-10 control-label">
              <div class="pull-left"><?php echo $current_version; ?></div>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label"><?php echo $entry_store; ?></label>
            <div class="col-sm-10">
              <div class="well well-sm" style="height: 150px; overflow: auto;">
                <?php foreach ($stores as $store) { ?>
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="apimodule_store[]" value="<?php echo $store['store_id']; ?>" <?php if ($apimodule_store && in_array($store['store_id'], $apimodule_store)) echo ' checked="checked"'; ?> />
                      <?php echo $store['name']; ?>
                    </label>
                  </div>
                <?php } ?>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-status"><?php echo $entry_status; ?></label>
            <div class="col-sm-10">
              <select name="apimodule_status" id="input-status" class="form-control">
                <?php if ($apimodule_status) { ?>
                  <option value="1" selected="selected"><?php echo $text_enabled; ?></option>
                  <option value="0"><?php echo $text_disabled; ?></option>
                <?php } else { ?>
                  <option value="1"><?php echo $text_enabled; ?></option>
                  <option value="0" selected="selected"><?php echo $text_disabled; ?></option>
                <?php } ?>
              </select>
            </div>
          </div>
          <legend><?php echo $text_lowstock_heading; ?></legend>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-lowstock-status"><?php echo $entry_lowstock_status; ?></label>
            <div class="col-sm-10"><select name="apimodule_lowstock_status" id="input-lowstock-status" class="form-control"><option value="1"<?php if ($summary['lowstock_status'] == '1') echo ' selected="selected"'; ?>><?php echo $text_enabled; ?></option><option value="0"<?php if ($summary['lowstock_status'] == '0') echo ' selected="selected"'; ?>><?php echo $text_disabled; ?></option></select></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-lowstock-threshold"><?php echo $entry_lowstock_threshold; ?></label>
            <div class="col-sm-10"><input type="number" name="apimodule_lowstock_threshold" id="input-lowstock-threshold" value="<?php echo htmlspecialchars((string)$summary['lowstock_threshold'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" min="0" max="999999999"/><div class="help-block"><?php echo $help_lowstock; ?></div></div>
          </div>
          <legend><?php echo $text_summary_heading; ?></legend>
          <p class="help-block"><?php echo $text_summary_ai_privacy; ?></p>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-status"><?php echo $entry_summary_status; ?></label>
            <div class="col-sm-10"><select name="apimodule_summary_status" id="input-summary-status" class="form-control"><option value="1"<?php if ($summary['summary_status'] == '1') echo ' selected="selected"'; ?>><?php echo $text_enabled; ?></option><option value="0"<?php if ($summary['summary_status'] == '0') echo ' selected="selected"'; ?>><?php echo $text_disabled; ?></option></select></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-lang"><?php echo $entry_summary_lang; ?></label>
            <div class="col-sm-10"><select name="apimodule_summary_lang" id="input-summary-lang" class="form-control"><option value="en"<?php if ($summary['summary_lang'] == 'en') echo ' selected="selected"'; ?>>English</option><option value="uk"<?php if ($summary['summary_lang'] == 'uk') echo ' selected="selected"'; ?>>Українська</option><option value="ru"<?php if ($summary['summary_lang'] == 'ru') echo ' selected="selected"'; ?>>Русский</option></select></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-time"><?php echo $entry_summary_time; ?></label>
            <div class="col-sm-10"><input type="text" name="apimodule_summary_time" id="input-summary-time" value="<?php echo htmlspecialchars((string)$summary['summary_time'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" placeholder="08:00" maxlength="5"/></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-low-stock"><?php echo $entry_summary_low_stock; ?></label>
            <div class="col-sm-10"><input type="number" name="apimodule_summary_low_stock" id="input-summary-low-stock" value="<?php echo htmlspecialchars((string)$summary['summary_low_stock'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" min="0"/></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-stuck"><?php echo $entry_summary_stuck_statuses; ?></label>
            <div class="col-sm-10"><input type="text" name="apimodule_summary_stuck_statuses" id="input-summary-stuck" value="<?php echo htmlspecialchars((string)$summary['summary_stuck_statuses'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" placeholder="1,2"/></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-ai-provider"><?php echo $entry_ai_provider; ?></label>
            <div class="col-sm-10"><select name="apimodule_ai_provider" id="input-ai-provider" class="form-control"><option value=""<?php if ($summary['ai_provider'] == '') echo ' selected="selected"'; ?>><?php echo $text_ai_provider_none; ?></option><option value="openai"<?php if ($summary['ai_provider'] == 'openai') echo ' selected="selected"'; ?>><?php echo $text_ai_provider_openai; ?></option><option value="custom"<?php if ($summary['ai_provider'] == 'custom') echo ' selected="selected"'; ?>><?php echo $text_ai_provider_custom; ?></option></select></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-ai-base-url"><?php echo $entry_ai_base_url; ?></label>
            <div class="col-sm-10"><input type="text" name="apimodule_ai_base_url" id="input-ai-base-url" value="<?php echo htmlspecialchars((string)$summary['ai_base_url'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" placeholder="https://api.openai.com/v1"/></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-ai-model"><?php echo $entry_ai_model; ?></label>
            <div class="col-sm-10"><input type="text" name="apimodule_ai_model" id="input-ai-model" value="<?php echo htmlspecialchars((string)$summary['ai_model'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" autocomplete="off" placeholder="gpt-4o-mini"/></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-ai-key"><?php echo $entry_ai_key; ?></label>
            <div class="col-sm-10">
              <input type="password" name="apimodule_ai_key" id="input-ai-key" value="" class="form-control" autocomplete="new-password"<?php if ($ai_key_set) echo ' placeholder="********"'; ?>/>
              <?php if ($ai_key_set) { ?>
                <div class="help-block"><?php echo $text_ai_key_set; ?></div>
                <div class="checkbox"><label><input type="checkbox" name="apimodule_ai_key_clear" value="1"/> <?php echo $text_ai_key_clear; ?></label></div>
              <?php } ?>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-summary-cron"><?php echo $entry_summary_cron_url; ?></label>
            <div class="col-sm-10"><input type="text" id="input-summary-cron" value="<?php echo htmlspecialchars((string)$summary_cron_url, ENT_QUOTES, 'UTF-8'); ?>" class="form-control" readonly="readonly" onclick="this.select()"/><div class="help-block"><?php echo $text_summary_cron; ?></div></div>
          </div>
        </form>
      </div>
    </div>
    <div class="panel panel-default">
      <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-qrcode"></i> <?php echo $text_mobile_heading; ?></h3>
      </div>
      <div class="panel-body">
        <input type="hidden" id="pair_action" value="<?php echo $pair_action; ?>">
        <input type="hidden" id="revoke_action" value="<?php echo $revoke_action; ?>">
        <input type="hidden" id="revoke_confirm" value="<?php echo htmlspecialchars($text_revoke_confirm, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" id="pair_error" value="<?php echo htmlspecialchars($error_pair, ENT_QUOTES, 'UTF-8'); ?>">
        <p><?php echo $text_mobile_help; ?></p>
        <?php if ($can_modify) { ?>
        <div class="form-inline" style="margin-bottom:15px;">
          <label for="input-device-name"><?php echo $entry_device_name; ?></label>
          <input type="text" id="input-device-name" class="form-control" maxlength="100" autocomplete="off"/>
          <button type="button" id="button-pair" class="btn btn-primary"><i class="fa fa-qrcode"></i> <?php echo $button_pair; ?></button>
        </div>
        <div id="pair-result" style="display:none;">
          <p><strong><?php echo $text_pair_scan; ?></strong></p>
          <div id="pair-qr" style="margin-bottom:15px;"></div>
          <p><?php echo $text_pair_text; ?></p>
          <textarea id="pair-payload" class="form-control" rows="3" readonly="readonly" onclick="this.select()"></textarea>
          <p class="help-block"><?php echo str_replace('%s', '10', $text_pair_expires); ?> <code id="pair-code"></code></p>
        </div>
        <?php } ?>
        <h4><?php echo $text_connections; ?></h4>
        <table class="table table-bordered">
          <thead><tr><td><?php echo $column_device; ?></td><td><?php echo $column_user; ?></td><td><?php echo $column_created; ?></td><td><?php echo $column_last_used; ?></td><td></td></tr></thead>
          <tbody>
          <?php foreach ($connections as $c) { ?>
            <tr>
              <td><?php echo htmlspecialchars($c['device_name'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($c['username'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo $c['created_at']; ?></td>
              <td><?php echo $c['last_used_at'] ? $c['last_used_at'] : $text_never; ?></td>
              <td><button type="button" class="btn btn-danger revoke-connection" data-id="<?php echo (int)$c['id']; ?>"><?php echo $button_revoke; ?></button></td>
            </tr>
          <?php } if (!$connections) { ?>
            <tr><td colspan="5"><?php echo $text_no_connections; ?></td></tr>
          <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="panel panel-default">
      <input type="hidden" id="delete_action" value="<?php echo $delete_action; ?>">
      <input type="hidden" id="site_id" value="<?php echo $site_id; ?>">
      <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-table"></i> <?php echo $text_connected_devices; ?></h3>
      </div>
      <div class="alert alert-success d_none deleted" role="alert">
        <button type="button" class="close"><span aria-hidden="true">&times;</span></button>
        <?php echo $text_deleted; ?>
      </div>
      <div class="alert alert-danger d_none not_deleted" role="alert">
        <button type="button" class="close"><span aria-hidden="true">&times;</span></button>
        <?php echo $text_not_deleted; ?>
      </div>
      <table class="apimodule table table-bordered">
        <thead>
          <tr>
            <td style="width: 30%;"><?php echo $text_device_model; ?></td>
            <td style="width: 30%;"><?php echo $text_oc; ?></td>
            <td style="width: 20%;" class="td_date"><?php echo $text_created_at; ?></td>
            <td style="width: 20%;"><?php echo $text_delete; ?></td>
          </tr>
        </thead>
        <tbody>
          <?php if ($devices) { ?>
            <?php foreach ($devices as $device) { ?>
              <tr>
                <td><?php echo $device['device_model']; ?></td>
                <td><?php echo $device['device_platform']; ?></td>
                <td><?php echo $device['created_at']; ?></td>
                <td>
                  <button type="button" class="btn btn-danger delete" data-device_id="<?php echo $device['device_id']; ?>">
                    <i class="fa fa-trash-o"></i>
                  </button>
                  <img class="spinner d_none" src="<?php echo $image_spinner_src; ?>">
                </td>
              </tr>
            <?php } ?>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php echo $footer; ?>