var MobileUI = {
    toast: function(msg, duration) {
        duration = duration || 2000;
        var toast = document.createElement('div');
        toast.className = 'toast';
        toast.textContent = msg;
        document.body.appendChild(toast);
        setTimeout(function() {
            toast.remove();
        }, duration);
    },

    showLoading: function() {
        var mask = document.createElement('div');
        mask.className = 'loading-mask';
        mask.id = 'loadingMask';
        mask.innerHTML = '<div class="loading-spinner"></div>';
        document.body.appendChild(mask);
    },

    hideLoading: function() {
        var mask = document.getElementById('loadingMask');
        if (mask) mask.remove();
    },

    confirm: function(title, content, onConfirm, onCancel) {
        var mask = document.createElement('div');
        mask.className = 'modal-mask';
        mask.id = 'confirmModal';
        mask.innerHTML = '<div class="modal-content">' +
            '<div class="modal-header">' + title + '</div>' +
            '<div class="modal-body">' + content + '</div>' +
            '<div class="modal-footer">' +
            '<button class="modal-btn" id="modalCancel">取消</button>' +
            '<button class="modal-btn" id="modalConfirm">确定</button>' +
            '</div></div>';
        document.body.appendChild(mask);

        document.getElementById('modalCancel').onclick = function() {
            mask.remove();
            if (onCancel) onCancel();
        };
        document.getElementById('modalConfirm').onclick = function() {
            mask.remove();
            if (onConfirm) onConfirm();
        };
        mask.onclick = function(e) {
            if (e.target === mask) {
                mask.remove();
                if (onCancel) onCancel();
            }
        };
    },

    alert: function(title, content, onOk) {
        var mask = document.createElement('div');
        mask.className = 'modal-mask';
        mask.id = 'alertModal';
        mask.innerHTML = '<div class="modal-content">' +
            '<div class="modal-header">' + title + '</div>' +
            '<div class="modal-body">' + content + '</div>' +
            '<div class="modal-footer">' +
            '<button class="modal-btn" id="modalOk" style="flex:1;border-right:none;color:#667eea;font-weight:600;">确定</button>' +
            '</div></div>';
        document.body.appendChild(mask);

        document.getElementById('modalOk').onclick = function() {
            mask.remove();
            if (onOk) onOk();
        };
        mask.onclick = function(e) {
            if (e.target === mask) {
                mask.remove();
                if (onOk) onOk();
            }
        };
    },

    ajax: function(options) {
        var self = this;
        var defaults = {
            type: 'GET',
            dataType: 'json',
            showLoading: true
        };
        options = Object.assign(defaults, options);

        if (options.showLoading) self.showLoading();

        $.ajax({
            type: options.type,
            url: options.url,
            data: options.data,
            dataType: options.dataType,
            success: function(res) {
                if (options.showLoading) self.hideLoading();
                if (options.success) options.success(res);
            },
            error: function(xhr, status, error) {
                if (options.showLoading) self.hideLoading();
                self.toast('网络请求失败');
                if (options.error) options.error(xhr, status, error);
            }
        });
    },

    formatDate: function(dateStr) {
        if (!dateStr) return '--';
        var d = new Date(dateStr.replace(/-/g, '/'));
        var month = (d.getMonth() + 1).toString().padStart(2, '0');
        var day = d.getDate().toString().padStart(2, '0');
        var hours = d.getHours().toString().padStart(2, '0');
        var minutes = d.getMinutes().toString().padStart(2, '0');
        return month + '-' + day + ' ' + hours + ':' + minutes;
    },

    formatMoney: function(money) {
        return '¥' + parseFloat(money || 0).toFixed(2);
    },

    getStatusText: function(status) {
        var map = {
            0: '未支付',
            1: '已支付',
            2: '已退款',
            3: '已冻结'
        };
        return map[status] || '未知';
    },

    getStatusClass: function(status) {
        var map = {
            0: 'status-warning',
            1: 'status-success',
            2: 'status-danger',
            3: 'status-info'
        };
        return map[status] || 'status-info';
    }
};

function isMobile() {
    var userAgent = navigator.userAgent || navigator.vendor || window.opera;
    var mobileRegex = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile|tablet|kindle|silk|playbook|bb10|meego/i;
    
    if (mobileRegex.test(userAgent)) {
        return true;
    }
    
    if (window.innerWidth <= 768) {
        return true;
    }
    
    return false;
}

function redirectToMobile() {
    var currentPath = window.location.pathname;
    var fileName = currentPath.substring(currentPath.lastIndexOf('/') + 1);
    
    if (fileName === '' || fileName === 'index.php') {
        window.location.href = './m_index.php';
        return true;
    }
    
    var mobileFile = fileName.replace('.php', '').replace(/^/, 'm_') + '.php';
    if (fileName.indexOf('m_') !== 0) {
        var testUrl = mobileFile;
        var xhr = new XMLHttpRequest();
        xhr.open('HEAD', testUrl, false);
        try {
            xhr.send();
            if (xhr.status === 200) {
                window.location.href = testUrl;
                return true;
            }
        } catch(e) {}
    }
    
    return false;
}

(function() {
    var currentScript = document.currentScript || (function() {
        var scripts = document.getElementsByTagName('script');
        return scripts[scripts.length - 1];
    })();
    
    if (currentScript && currentScript.hasAttribute('data-auto-redirect')) {
        if (isMobile()) {
            redirectToMobile();
        }
    }
})();
