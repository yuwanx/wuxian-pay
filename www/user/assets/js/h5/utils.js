var H5UI = {
    toast: function(msg, duration) {
        duration = duration || 2000;
        var t = document.createElement('div');
        t.className = 'toast-msg';
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(function() { t.remove(); }, duration);
    },
    showLoading: function() {
        var m = document.createElement('div');
        m.className = 'loading-mask';
        m.id = 'h5LoadingMask';
        m.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(m);
    },
    hideLoading: function() {
        var m = document.getElementById('h5LoadingMask');
        if (m) m.remove();
    },
    confirm: function(title, content, onConfirm, onCancel) {
        if(typeof content === 'function'){
            onCancel = onConfirm;
            onConfirm = content;
            content = '';
        }
        var m = document.createElement('div');
        m.className = 'modal-overlay';
        m.id = 'h5ConfirmModal';
        m.innerHTML = '<div class="modal-box"><div class="modal-hd">' + title + '</div>' + (content ? '<div class="modal-bd">' + content + '</div>' : '') + '<div class="modal-ft"><button class="modal-btn" id="h5ModalCancel">取消</button><button class="modal-btn" id="h5ModalConfirm">确定</button></div></div>';
        document.body.appendChild(m);
        document.getElementById('h5ModalCancel').onclick = function() { m.remove(); if (onCancel) onCancel(); };
        document.getElementById('h5ModalConfirm').onclick = function() { m.remove(); if (onConfirm) onConfirm(); };
        m.onclick = function(e) { if (e.target === m) { m.remove(); if (onCancel) onCancel(); } };
    },
    alert: function(title, content, onOk) {
        var m = document.createElement('div');
        m.className = 'modal-overlay';
        m.id = 'h5AlertModal';
        m.innerHTML = '<div class="modal-box"><div class="modal-hd">' + title + '</div><div class="modal-bd">' + content + '</div><div class="modal-ft"><button class="modal-btn" id="h5ModalOk" style="flex:1;border-right:none;color:#2563eb;font-weight:600">确定</button></div></div>';
        document.body.appendChild(m);
        document.getElementById('h5ModalOk').onclick = function() { m.remove(); if (onOk) onOk(); };
        m.onclick = function(e) { if (e.target === m) { m.remove(); if (onOk) onOk(); } };
    },
    formatDate: function(dateStr) {
        if (!dateStr) return '--';
        var d = new Date(dateStr.replace(/-/g, '/'));
        return ('0' + (d.getMonth()+1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2) + ' ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    },
    formatMoney: function(money) { return '¥' + parseFloat(money || 0).toFixed(2); },
    getStatusText: function(s) { return {0:'未支付',1:'已支付',2:'已退款',3:'已冻结'}[s]||'未知'; },
    getStatusClass: function(s) { return {0:'text-warning',1:'text-success',2:'text-danger',3:'text-info'}[s]||'text-info'; },
    ajax: function(opt) {
        var self = this;
        opt = Object.assign({type:'GET',dataType:'json',showLoading:true},opt);
        if (opt.showLoading) self.showLoading();
        return $.ajax({type:opt.type,url:opt.url,data:opt.data,dataType:opt.dataType,
            success:function(r){if(opt.showLoading)self.hideLoading();if(opt.success)opt.success(r)},
            error:function(){if(opt.showLoading)self.hideLoading();self.toast('网络请求失败');if(opt.error)opt.error()}
        });
    }
};

(function(){
    var lastTouchEnd = 0;
    document.addEventListener('touchend',function(e){
        var now = Date.now();
        if(now - lastTouchEnd <= 300) e.preventDefault();
        lastTouchEnd = now;
    },false);
})();