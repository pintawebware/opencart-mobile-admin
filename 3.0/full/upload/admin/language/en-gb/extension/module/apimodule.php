<?php
$_['heading_title']          = '<img style="height:45px;" src="view/image/apimodule/icon.png"/> Mobile Admin <span style="font-size:12px; color:#999">[2.10.1] by <a href="" style="font-size:1em; color:#999" target="_blank">Pinta Webware</a></span>';

// Text
$_['text_connected_devices'] = 'Connected devices';
$_['text_created_at']        = 'Created at';
$_['text_default']           = 'Default';
$_['text_delete']            = 'Delete';
$_['text_deleted']           = 'Device has been deleted!';
$_['text_edit']              = 'Settings module';
$_['text_last_login']        = 'Last login';
$_['text_module']            = 'Module';
$_['text_name']              = 'Device name';
$_['text_not_deleted']       = 'Device has not been deleted!';
$_['text_oc']                = 'Device oc';
$_['text_success']           = 'Settings changed successfully!';
$_['text_username']          = 'Username';
$_['text_device_model']      = 'Device model';
$_['text_version']           = 'Version';

// Entry
$_['entry_name']             = 'Name module';
$_['entry_status']           = 'Status';
$_['entry_store']            = 'Stores';

// Error
$_['error_name']             = 'The module name must be between 3 and 64 characters!';
$_['error_permission']       = 'You are not authorized to manage this module!';
$_['error_push_limit']       = 'The monthly limit for sending push notifications has been exceeded. To continue sending, purchase the premium version of the mobile application';

// AI daily summary
$_['text_summary_heading'] = 'AI daily summary';
$_['entry_summary_status'] = 'Enable daily summary';
$_['entry_summary_lang'] = 'Summary language';
$_['entry_summary_time'] = 'Summary time (store time zone)';
$_['entry_summary_stuck_statuses'] = 'Stuck-order status IDs, comma-separated (empty = Pending + Processing)';
$_['entry_summary_low_stock'] = 'Low-stock threshold (pieces)';
$_['text_lowstock_heading'] = 'Low stock alerts';
$_['entry_lowstock_status'] = 'Low stock list and push';
$_['entry_lowstock_threshold'] = 'Low stock threshold (pieces)';
$_['help_lowstock'] = 'A product, or an option value with stock tracking, is low when its quantity is at or below the threshold (0 = only sold out). Independent of the AI summary threshold. The push is sent once; it is sent again after the stock went back above the threshold.';
$_['entry_ai_provider'] = 'AI provider';
$_['text_ai_provider_none'] = 'Off (template text only)';
$_['text_ai_provider_openai'] = 'OpenAI';
$_['text_ai_provider_custom'] = 'OpenAI-compatible (custom URL)';
$_['entry_ai_base_url'] = 'Base URL';
$_['entry_ai_model'] = 'Model';
$_['entry_ai_key'] = 'API key';
$_['text_ai_key_set'] = 'A key is saved. Leave empty to keep it.';
$_['text_ai_key_clear'] = 'Remove the saved key';
$_['entry_summary_cron_url'] = 'Cron URL';
$_['text_summary_cron'] = 'Call this URL every 15 minutes from cron: it generates yesterday\'s summary once after the summary time and sends one push. Keep it secret.';
$_['text_summary_ai_privacy'] = 'Only aggregated numbers and product names are sent to the AI provider, never customer data. If the AI fails or invents numbers, the template text is used.';
$_['error_summary_settings'] = 'Check the daily summary settings: language, time (HH:MM), threshold (a whole number), provider, base URL (https).';

// Token lifetime
$_['entry_token_ttl_days'] = 'Token lifetime (days)';
$_['help_token_ttl_days'] = 'How long a mobile app login stays valid without use (1-365, default 30). Every API call extends it.';
$_['error_token_ttl'] = 'Token lifetime must be a whole number of days from 1 to 365.';

// Mobile pairing (QR)
$_['text_mobile_heading'] = 'Mobile app connection (QR)';
$_['text_mobile_help'] = 'Connect the mobile app without typing your admin password: create a connection, then scan the QR code in the app (Add store - Scan QR). The code is valid for 10 minutes and works once. The connection acts with the rights of the admin who creates it.';
$_['entry_device_name'] = 'Device name (optional)';
$_['button_pair'] = 'Create connection';
$_['text_pair_scan'] = 'Scan this QR code in the mobile app';
$_['text_pair_text'] = 'Or paste this text into the app';
$_['text_pair_expires'] = 'The code expires in %s min and works once.';
$_['text_connections'] = 'Mobile connections';
$_['text_no_connections'] = 'No mobile connections yet.';
$_['column_device'] = 'Device';
$_['column_user'] = 'Admin';
$_['column_created'] = 'Created';
$_['column_last_used'] = 'Last used';
$_['button_revoke'] = 'Revoke';
$_['text_revoke_confirm'] = 'Revoke this connection? The app will have to connect again.';
$_['text_revoked'] = 'The connection was revoked.';
$_['text_never'] = 'never';
$_['error_pair'] = 'Could not complete the action. Reload the page and try again.';
