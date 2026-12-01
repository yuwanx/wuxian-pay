(function() {
    'use strict';
    
    var AUTH_CONFIG = {
        proxyApi: '/admin/ajax.php?act=proxy_auth_check',
        checkInterval: 3600000,
        timeout: 10000,
        minCheckInterval: 300000,
        storageKey: 'auth_check_state'
    };
    
    var authState = {
        isValid: false,
        lastCheck: 0,
        isChecking: false
    };
    
    function loadState() {
        try {
            var saved = localStorage.getItem(AUTH_CONFIG.storageKey);
            if (saved) {
                var data = JSON.parse(saved);
                if (data && typeof data.lastCheck === 'number') {
                    authState.lastCheck = data.lastCheck;
                    authState.isValid = data.isValid || false;
                }
            }
        } catch (e) {}
    }
    
    function saveState() {
        try {
            localStorage.setItem(AUTH_CONFIG.storageKey, JSON.stringify({
                lastCheck: authState.lastCheck,
                isValid: authState.isValid
            }));
        } catch (e) {}
    }
    
    function checkAuthFromProxy(callback) {
        var url = window.location.origin + AUTH_CONFIG.proxyApi;
        
        var xhr = new XMLHttpRequest();
        xhr.timeout = AUTH_CONFIG.timeout;
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res && res.code === 0) {
                            callback(true, res.data, res.api);
                        } else {
                            callback(false, null, null);
                        }
                    } catch (e) {
                        callback(false, null, null);
                    }
                } else {
                    callback(false, null, null);
                }
            }
        };
        xhr.ontimeout = function() {
            callback(false, null, null);
        };
        xhr.onerror = function() {
            callback(false, null, null);
        };
        xhr.send();
    }
    
    function showAuthWarning() {
        if (document.getElementById('js-auth-warning')) {
            return;
        }
        
        var banner = document.createElement('div');
        banner.id = 'js-auth-warning';
        banner.style.cssText = 'background:#fff3e0;color:#e65100;padding:12px 20px;text-align:center;font-size:14px;border-bottom:2px solid #ffcc02;position:relative;z-index:99999;font-family:Arial,sans-serif;line-height:1.6;';
        banner.innerHTML = '<span style="font-weight:600;">⚠ 授权验证未通过</span> — ' +
            '授权服务器暂不可达，系统功能可能受限。' +
            ' <button onclick="doJsProxyAuth()" style="margin-left:10px;padding:4px 16px;background:#409EFF;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:12px;">尝试重新验证</button>' +
            ' <button onclick="document.getElementById(\'js-auth-warning\').remove()" style="margin-left:8px;padding:4px 12px;background:transparent;color:#999;border:1px solid #ddd;border-radius:4px;cursor:pointer;font-size:12px;">× 关闭</button>' +
            ' <span id="js-auth-proxy-status" style="margin-left:10px;font-size:12px;"></span>';
        
        document.body.insertBefore(banner, document.body.firstChild);
        
        // 暴露全局函数供banner按钮使用
        window.doJsProxyAuth = function() {
            var status = document.getElementById('js-auth-proxy-status');
            if (status) status.textContent = '验证中...';
            
            checkAuthFromProxy(function(success, data, api) {
                if (success) {
                    authState.isValid = true;
                    saveState();
                    hideAuthWarning();
                } else {
                    var status = document.getElementById('js-auth-proxy-status');
                    if (status) status.textContent = '验证失败，请检查授权码配置';
                    setTimeout(function() {
                        if (status) status.textContent = '';
                    }, 5000);
                }
            });
        };
    }
    
    function hideAuthWarning() {
        var warning = document.getElementById('js-auth-warning');
        if (warning) {
            warning.remove();
        }
    }
    
    function performAuthCheck(force) {
        var now = Date.now();
        
        if (authState.isChecking) {
            return;
        }
        
        if (!force && authState.isValid && (now - authState.lastCheck < AUTH_CONFIG.minCheckInterval)) {
            return;
        }
        
        authState.isChecking = true;
        
        checkAuthFromProxy(function(success, data, api) {
            authState.isChecking = false;
            authState.lastCheck = now;
            
            if (success) {
                authState.isValid = true;
                hideAuthWarning();
            } else {
                authState.isValid = false;
                showAuthWarning();
            }
            
            saveState();
        });
    }
    
    function startPeriodicCheck() {
        setInterval(function() {
            if (!authState.isValid) {
                performAuthCheck(true);
            }
        }, AUTH_CONFIG.checkInterval);
    }
    
    function init() {
        loadState();
        
        var now = Date.now();
        var needCheck = !authState.isValid || (now - authState.lastCheck > AUTH_CONFIG.minCheckInterval);
        
        if (needCheck) {
            setTimeout(function() {
                performAuthCheck(true);
            }, 2000);
        }
        
        startPeriodicCheck();
        
        window.addEventListener('focus', function() {
            var now = Date.now();
            if (now - authState.lastCheck > AUTH_CONFIG.minCheckInterval) {
                performAuthCheck(false);
            }
        });
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            init();
        });
    } else {
        init();
    }
    
    window.__authCheck = {
        check: performAuthCheck,
        getState: function() {
            return {
                isValid: authState.isValid,
                lastCheck: authState.lastCheck,
                isChecking: authState.isChecking
            };
        }
    };
    
})();
