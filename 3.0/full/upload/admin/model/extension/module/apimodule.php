<?php
class ModelExtensionModuleApimodule extends Model
{
    private $API_VERSION = 2.0;

    public function getVersion()
    {
        return $this->API_VERSION;
    }

    // public function getAllDevices()
    // {
    //     $query = $this->db->query(
    //         "SELECT udma.*, u.username "
    //        ."FROM " . DB_PREFIX . "user_device_mob_api AS udma "
    //        ."LEFT JOIN " . DB_PREFIX . "user AS u ON udma.user_id=u.user_id"
    //     );

    //     if(count($query->rows) > 0) {
    //         return $query->rows;
    //     }else{
    //         return null;
    //     }
    // }

    // public function deleteUserDeviceByToken($device_token)
    // {
    //     $sql = "DELETE FROM `" . DB_PREFIX . "user_device_mob_api` WHERE  device_token = '" . $device_token . "'";
    //     $this->db->query($sql);
    //     return;
    // }

    public function install()
    {
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "user_token_mob_api` ("
               ."`id` INT NOT NULL PRIMARY KEY AUTO_INCREMENT, "
               ."`user_id` INT NOT NULL, "
               ."`token` VARCHAR(32) NOT NULL, "
               ."`expires_at` DATETIME NULL, "
               ."`pw_fp` CHAR(64) NULL"
           .")"
        );
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "pinta_ai_summary` ("
               ."`summary_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, "
               ."`store_id` INT NOT NULL DEFAULT 0, "
               ."`summary_date` DATE NOT NULL, "
               ."`lang` VARCHAR(5) NOT NULL, "
               ."`source` VARCHAR(8) NOT NULL, "
               ."`fallback_reason` VARCHAR(32) NOT NULL DEFAULT '', "
               ."`data` MEDIUMTEXT NOT NULL, "
               ."`created_at` DATETIME NOT NULL, "
               ."`pushed_at` DATETIME DEFAULT NULL, "
               ."UNIQUE KEY `uniq_summary` (`store_id`, `summary_date`, `lang`)"
           .") ENGINE=InnoDB DEFAULT CHARSET=utf8"
        );
        // $this->db->query(
        //     "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "user_device_mob_api` ("
        //        ."`id` INT NOT NULL PRIMARY KEY AUTO_INCREMENT, "
        //        ."`user_id` INT NOT NULL, "
        //        ."`device_token` VARCHAR(500), "
        //        ."`os_type` VARCHAR(20), "
        //        ."`device_name` VARCHAR(255) DEFAULT NULL, "
        //        ."`last_login` DATETIME DEFAULT NULL, "
        //        ."`created_at` DATETIME DEFAULT NULL"
        //    .")"
        // );
    }

    public function uninstall()
    {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX."user_token_mob_api`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "mob_api_login_attempts`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "mob_api_pairing`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX."pinta_ai_summary`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "pinta_low_stock`");
        // $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX."user_device_mob_api`");
    }
}
