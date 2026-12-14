OPENCART-MOBILE-ADMIN 
=====================
Opencart extension for 1.5 and higher, contains API for managing store from smartphone.
View and process orders, push-notification of new orders, quick access to clients of your store. 
### Module 2.10.2 (OpenCart 2.0-2.3)
Removes leftover files from older versions on upgrade. The OpenCart extension installer never deletes files, so an upgrade used to leave the old module's files in place. After uploading 2.10.2, refresh Extensions > Modifications. Then check that these are gone or hold the new placeholder (`{"error_code":"gone"}`):
* OpenCart 2.3: `catalog/model/module/apimodule.php` is removed on the first API request after the refresh. `catalog/controller/module/apimodule.php` and `catalog/controller/module/apimodule/apimodule.php` are replaced by placeholders.
* OpenCart 2.0-2.2: the `catalog/controller/module/apimodule/` and `catalog/model/module/apimodule/` folders. They are removed automatically on 2.1 and 2.2; on 2.0.x delete them by hand.

### Security fix (December 2026, module 2.10.1)
The code in this repository was replaced with the current fixed module (2.10.1). The 2019 code had a SQL injection in `login` (an API token without the password), unauthenticated endpoints, unsafe image upload and unauthenticated device-token endpoints. Update the module on every store: use the archives in this repository (1.5, 2.0-2.2, 2.3, 3.0). API tokens issued by the old module stop working once; the mobile app asks for a new login. The OpenCart 1.5 build gets only security fixes.
Push notifications and the device list need the Pinta push backend key: add `define('PINTA_MOBILE_API_KEY', '<key from Pinta>');` to both `config.php` and `admin/config.php`; without it the API works and push is switched off.

***

###  Installation
***
Installation process is different for some OpenCart versions, before installation check the manual:
### Manual for OpenCart 1.5 and higher
#### To install extension on your website, you need to:
1. Follow the link https://github.com/pintawebware/opencart-mobile-admin/releases and download the extension according to the version of your store
![step 1](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%201.png?raw=true)

2. Install Vqmod to your website. If Vqmod is already installed - skip to next step. 
    1. Follow the link: https://github.com/vqmod/vqmod/releases
    2. Download release with the “Latest Release” mark (at the time of writing - 2.6.1) 
      ![step 2.2](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/Step%202.2.png?raw=true)
    3. Login into your website via any FTP-client (for example, Filezilla)
    4. In the window “Remote site” open the root of your website
    5. In the window “Local site” open the folder with unpacked archiveм 
    6. Right mouse button click on folder called “vqmod”, in the opened menu hit “Upload”
      ![step 2.6](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%202.6.png?raw=true)
     7. Open in your web-browser following link: http://your-cool-site.com/vqmod/install/
      > If you got the message “VQMOD HAS BEEN INSTALLED ON YOUR SYSTEM!” - it means that you have successfully installed vqmod, go to the next step.
      If your got the message "VQMOD ALREADY INSTALLED!" - it means that you have already installed vqmod on your site, go to the next step.
      The message "ONE OR MORE FILES COULD NOT BE WRITTEN" - says that you do not have permissions on some files, please contact with your system administrator to proceed.

3. Unpack downloaded archive into any directory 
4. Login into your website via any FTP-client (for example, Filezilla)
5. In the window “Remote site” open the root of your site
6. In the window “Local site” open the directory that contains unpacked archive data.
7. Pick extracted data and hit “Upload” 
![step 7](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%207.png?raw=true)
8. The installation of extension is completed, for the next step you can install application using Google Play or iTunes.


### Manual for OpenCart 2.0 and higher
> For the module to work, you need a version of php 5.4 and higher.
For online stores owners on OpenCart version 2 and above. After installing the module on some intermediate versions, the website can go into development mode. Be sure, after installing the module, check the settings, the development mode should be turned off! To check, go to System - Settings - Edit (current site) - Server tab.
![step 0](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%200.jpg?raw=true)
#### To install extension on your website, you need to:
1. Follow the link https://github.com/pintawebware/opencart-mobile-admin/releases and download the extension according to the version of your store
![step 1](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/Step%201a.jpg?raw=true)
2. Login to your store as “Administrator” and go to Extensions -> Extension installer
![step 2](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%202a.jpg?raw=true)
3. Press Upload and choose extension-archive that you have downloaded previously
![step 3](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%203a.jpg?raw=true)
4. Next step to install the extension, press “Continue”
![step 4](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%204a.jpg?raw=true)
5. The installation process will begin, and when its finished you will see “Success: The extension has been installed!” message.
![step 5](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%205a.jpg?raw=true)
6. After installation, go to the "Extensions" - "Modifications", select "Check update apimodule" and click on the update button. 
![step 6](https://github.com/pintawebware/opencart-mobile-admin/blob/master/Images/step%206a.jpg?raw=true)
7.The installation of extension is completed, for the next step you can install application using.

#### Use this link to download applications:
* [Google Play](https://play.google.com/store/apps/details?id=com.pinta.opencart.opencartmobileadmin)
* [AppStore](https://itunes.apple.com/ua/app/opencart-mobile-admin/id1213731316?l=ru&mt=8)

Before installation for some OpenCart version, please check that OpenCart Extension Installer is configured properly,
especially FTP configs.
In case of installation error - download this additional extension: [https://www.opencart.com](https://www.opencart.com/index.php?route=marketplace/extension/info&extension_id=18892) and try again.

***
### ATTENTION!!!
Installation extension for some OpenCart 2.0 and higher your website may switch to the Maintenance Mode, for proper work of store and application make sure that Maintenance Mode is turned off. 
To make sure: System -> Settings -> Edit -> Server -> Maintenance Mode
***
