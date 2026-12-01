<?php
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    die('require PHP >= 8,1 !');
}

if (!isset($_GET['skip_sg17'])) {
    // 判断是否已安装：config.php 有有效数据库配置 或 install.lock 存在
    $is_installed = false;
    $configFile = __DIR__ . '/config.php';
    if (file_exists($configFile)) {
        $cfg = file_get_contents($configFile);
        if (preg_match("/'user'\s*=>\s*'[^']+'/", $cfg) && 
            preg_match("/'dbname'\s*=>\s*'[^']+'/", $cfg)) {
            $is_installed = true;
        }
    }
    // install.lock 存在同样视为已安装
    if (!$is_installed && file_exists(__DIR__ . '/install/install.lock')) {
        $is_installed = true;
    }
    if ($is_installed) {
        $sg17_detected = true;
    } else {
        $sg17_detected = function_exists('sg_load');
    }
    if (!$sg17_detected) {
        header('Location: install/sg17_guide.php');
        exit;
    }
}

$is_defend = true;
$allow_search = true;
include("./includes/common.php");

if(isset($_GET['doc'])){
    $doc = trim($_GET['doc']);
    if(!$conf['apiurl'])$conf['apiurl'] = $siteurl;
    $loadfile = \lib\Template::loadDoc($doc);
    include $loadfile;
    exit;
}

$mod = isset($_GET['mod'])?$_GET['mod']:'index';

if(isset($_GET['invite'])){
    $invite_code = trim($_GET['invite']);
    $uid = get_invite_uid($invite_code);
    if($uid && is_numeric($uid)){
        $_SESSION['invite_uid'] = intval($uid);
    }
}

if($mod=='index'){
    if($conf['homepage']==2){
        echo '<html><frameset framespacing="0" border="0" rows="0" frameborder="0">
        <frame name="main" src="'.$conf['homepage_url'].'" scrolling="auto" noresize>
    </frameset></html>';
        exit;
    }elseif($conf['homepage']==1){
        exit("<script language='javascript'>window.location.href='/user/';</script>");
    }
}

$loadfile = \lib\Template::load($mod);
include $loadfile;

// 检查首页客服开关
$cs_home_enabled = true; // 默认开启
try {
    $cs_home_enabled_result = $DB->getColumn("SELECT setting_value FROM pre_service_settings WHERE setting_key = 'home_enabled'");
    if ($cs_home_enabled_result !== false && intval($cs_home_enabled_result) !== 1) {
        $cs_home_enabled = false;
    }
} catch (Exception $e) {
    // 表不存在或其他错误，默认开启
    $cs_home_enabled = true;
}

if ($cs_home_enabled) {
    include './chat.php';
}