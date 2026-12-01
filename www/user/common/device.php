<?php
namespace user\common {

class Device {
    private static $isMobile = null;
    
    public static function isMobile() {
        if (self::$isMobile !== null) {
            return self::$isMobile;
        }
        
        // 检查强制设备切换Cookie（仅在显式请求时信任）
        if (isset($_COOKIE['force_device'])) {
            $forcedDevice = $_COOKIE['force_device'];
            $realIsMobile = self::checkUserAgentIsMobile();
            // 如果cookie与真实设备类型一致，直接使用
            if (($forcedDevice === 'h5' && $realIsMobile) || ($forcedDevice === 'pc' && !$realIsMobile)) {
                self::$isMobile = ($forcedDevice === 'h5');
                return self::$isMobile;
            }
            // cookie与真实设备不匹配（如PC上留有h5 cookie），清除cookie并使用真实检测
            self::clearForceDevice();
        }
        
        $realIsMobile = self::checkUserAgentIsMobile();
        self::$isMobile = $realIsMobile;
        return $realIsMobile;
    }
    
    /**
     * 通过User-Agent检测是否为移动设备
     */
    public static function checkUserAgentIsMobile() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // 更全面的移动设备检测正则表达式
        $mobileRegex = '/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino|android|ipad|playbook|silk/i';
        
        if (preg_match($mobileRegex, $userAgent)) {
            return true;
        }
        
        // 检查HTTP头
        if (isset($_SERVER['HTTP_X_WAP_PROFILE']) || isset($_SERVER['HTTP_PROFILE'])) {
            return true;
        }
        
        if (isset($_SERVER['HTTP_ACCEPT']) && strpos(strtolower($_SERVER['HTTP_ACCEPT']), 'application/vnd.wap.xhtml+xml') !== false) {
            return true;
        }
        
        // 检查屏幕宽度相关的HTTP头（某些浏览器会发送）
        if (isset($_SERVER['HTTP_X_MOBILE']) && $_SERVER['HTTP_X_MOBILE'] === 'true') {
            return true;
        }
        
        // 检查是否为平板设备（iPad等平板应该显示H5界面）
        if (preg_match('/ipad|tablet|playbook|silk/i', $userAgent)) {
            return true;
        }
        
        // 检查UC浏览器和QQ浏览器的移动版本
        if (preg_match('/ucbrowser.*mobile|qqbrowser.*mobile|micromessenger/i', strtolower($userAgent))) {
            return true;
        }
        
        // 检查微信内置浏览器
        if (strpos($userAgent, 'MicroMessenger') !== false) {
            return true;
        }
        
        return false;
    }
    
    public static function forceDevice($device) {
        setcookie('force_device', $device, time() + 86400 * 30, '/');
        self::$isMobile = ($device === 'h5');
    }
    
    public static function redirect($page, $params = []) {
        $baseUrl = self::isMobile() ? './h5/' : './pc/';
        $url = $baseUrl . $page . '.php';
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        header("Location: $url");
        exit;
    }
    
    public static function getDeviceType() {
        return self::isMobile() ? 'h5' : 'pc';
    }
    
    public static function getBasePath() {
        return self::isMobile() ? './h5/' : './pc/';
    }
    
    public static function clearForceDevice() {
        setcookie('force_device', '', time() - 3600, '/');
        self::$isMobile = null;
    }
}

}

namespace {

if (!function_exists('isMobileDevice')) {
    function isMobileDevice() {
        return \user\common\Device::isMobile();
    }
}

if (!function_exists('getDeviceType')) {
    function getDeviceType() {
        return \user\common\Device::getDeviceType();
    }
}

if (!function_exists('redirectToDevice')) {
    function redirectToDevice($page, $params = []) {
        \user\common\Device::redirect($page, $params);
    }
}

}