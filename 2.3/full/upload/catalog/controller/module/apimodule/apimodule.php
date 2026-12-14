<?php
// A 2016 build of this module kept its API controller at this path. The
// extension installer copies files but never deletes them, so this file
// replaces the old one on upgrade. The API lives in extension/module/apimodule.
class ControllerModuleApimoduleApimodule extends Controller
{
    public function __construct($registry)
    {
        http_response_code(410);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(array('error_code' => 'gone')));
    }
}
