/**
 * 码支付收款码图片上传解码（纯前端处理，图片不会上传到服务器，避免木马执行风险）
 * 依赖：jsQR (https://github.com/cozmo/jsQR)
 */
window.MepayQrUpload = window.MepayQrUpload || {
    // 允许的图片 MIME 前缀
    imageTypePrefix: 'image/',
    // 最大 5MB
    maxFileSize: 5 * 1024 * 1024,

    /**
     * 检查浏览器是否支持所需 API
     */
    isSupported: function(){
        return !!(window.FileReader && window.File && window.FileList && window.jsQR);
    },

    /**
     * 解码二维码图片文件
     * @param {File} file 用户选择的文件
     * @param {Object} callbacks 回调 {onStart(), onSuccess(text), onError(msg)}
     */
    decode: function(file, callbacks){
        callbacks = callbacks || {};
        var onStart = callbacks.onStart || function(){};
        var onSuccess = callbacks.onSuccess || function(){};
        var onError = callbacks.onError || function(msg){ alert(msg); };

        if(!this.isSupported()){
            onError('当前浏览器不支持图片解码，请更换现代浏览器或手动填写');
            return;
        }

        if(!file){
            onError('未选择文件');
            return;
        }

        // 校验文件类型：必须是图片（防伪装木马第一步）
        if(!file.type || file.type.indexOf(this.imageTypePrefix) !== 0){
            onError('请选择图片文件（jpg/png/gif/webp 等）');
            return;
        }

        // 校验文件大小
        if(file.size > this.maxFileSize){
            onError('图片大小不能超过 5MB');
            return;
        }

        onStart();

        var reader = new FileReader();
        var self = this;

        reader.onerror = function(){
            onError('读取图片失败，请重新选择');
        };

        reader.onload = function(e){
            var dataUrl = e.target.result;
            var img = new Image();
            img.onload = function(){
                // 图片能正常加载，说明是有效图片文件（防伪装木马第二步）
                self._decodeImage(img, onSuccess, onError);
            };
            img.onerror = function(){
                onError('图片加载失败，文件可能不是有效图片');
            };
            img.src = dataUrl;
        };

        reader.readAsDataURL(file);
    },

    /**
     * 使用 jsQR 解码图片
     */
    _decodeImage: function(img, onSuccess, onError){
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');
        canvas.width = img.width;
        canvas.height = img.height;
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        var imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var code = window.jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: 'attemptBoth'
        });

        if(code && code.data){
            var text = code.data.trim();
            if(text){
                onSuccess(text);
                return;
            }
        }
        onError('未能识别二维码，请上传清晰的收款码图片');
    }
};
