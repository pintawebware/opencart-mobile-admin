<?php echo $header; ?>
<div id="content">
    <ul class="breadcrumb">
        <?php foreach ($breadcrumbs as $breadcrumb) { ?>
            <?php echo $breadcrumb['separator']; ?><a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a>
        <?php } ?>
    </ul>
    <div class="page-header">
        <div class="container-fluid">
            <?php if ($version && empty($ext)) { ?>
                <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> Обновите модуль
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php } ?>
            <?php if ($error_warning) { ?>
                <div class="warning"><?php echo $error_warning; ?></div>
            <?php } ?>
            <div class="pull-right" style="float: right;">
                <?php if ($version) { ?>
                    <a href="<?php echo $update; ?>" data-toggle="tooltip" title="<?php echo $button_update; ?>" class="btn btn-success"><i class="fa fa-refresh"></i></a>
                <?php } ?>
                <div class="buttons">
                    <a onclick="$('#form').submit();" class="button"><?php echo $button_save; ?></a>
                    <a href="<?php echo $cancel; ?>" class="button"><?php echo $button_cancel; ?></a>
                </div>
            </div>
            <h1><?php echo $heading_title; ?></h1>
        </div>
    </div>
    <div class="container-fluid">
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
                <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form" class="form-horizontal">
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
                </form>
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
                    <td style="width: 30%"><?php echo $text_device_model; ?></td>
                    <td style="width: 30%"><?php echo $text_oc; ?></td>
                    <td style="width: 20%" class="td_date"><?php echo $text_created_at; ?></td>
                    <td style="width: 20%"><?php echo $text_delete; ?></td>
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
                                        <img class="trash" src="<?php echo $image_trash_src; ?>">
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