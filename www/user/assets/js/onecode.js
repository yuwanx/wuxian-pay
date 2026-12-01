var config;

// 隐藏的canvas用于生成二维码图片
var $hiddenCanvas = $('<canvas id="qrCanvas" style="display:none;"></canvas>');
$('body').append($hiddenCanvas);

// 生成带背景的收款码图片 (返回 dataURL)
function generateQrImage(styleName, callback) {
    if (!config || !config[styleName]) {
        callback(null);
        return;
    }
    var cfg = config[styleName];
    var codeUrl = $('#code_url').val();
    var recNameVal = $("input[name='codename']").val() || '';

    // 先创建二维码canvas
    var qrContainer = $('<div id="qrTemp"></div>');
    $('body').append(qrContainer);
    $(qrContainer).qrcode({
        render: "canvas",
        width: cfg.qrWidth,
        height: cfg.qrHeight,
        text: codeUrl,
        foreground: cfg.foreground,
        background: cfg.background
    });

    var canvas = document.getElementById('qrCanvas');
    canvas.width = cfg.imgWidth;
    canvas.height = cfg.imgHeight;
    var ctx = canvas.getContext("2d");

    var bgImg = new Image();
    bgImg.crossOrigin = "Anonymous";
    bgImg.src = cfg.url;
    bgImg.onload = function() {
        // 绘制背景
        var bg = ctx.createPattern(bgImg, "no-repeat");
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, cfg.imgWidth, cfg.imgHeight);

        // 绘制收款名称
        ctx.textAlign = "center";
        ctx.font = cfg.font;
        ctx.fillStyle = cfg.fontColor;
        if (recNameVal) {
            var nameLeft = cfg.recNameLeft || cfg.imgWidth / 2;
            ctx.fillText("扫码向 " + recNameVal + " 付款", nameLeft, cfg.recNameTop);
        }

        // 绘制二维码
        var qrCanvasEl = qrContainer.find('canvas')[0];
        ctx.drawImage(qrCanvasEl, cfg.qrLeft, cfg.qrTop);

        var dataUrl = canvas.toDataURL("image/png");
        qrContainer.remove();
        callback(dataUrl);
    };
    bgImg.onerror = function() {
        // 背景图加载失败，仅显示二维码
        var qrCanvasEl = qrContainer.find('canvas')[0];
        canvas.width = cfg.qrWidth + 40;
        canvas.height = cfg.qrHeight + 40;
        ctx.fillStyle = "#FFFFFF";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(qrCanvasEl, 20, 20);
        var dataUrl = canvas.toDataURL("image/png");
        qrContainer.remove();
        callback(dataUrl);
    };
}

// 初始化风格卡片交互
function initStyleCards() {
    var $grid = $('#styleGrid');
    if (!$grid.length) return;

    // 从 cookie 恢复上次选中的风格
    var savedStyle = $.cookie('styleName') || 'default';

    // 设置初始选中状态
    $grid.find('.style-card').removeClass('active');
    var $active = $grid.find('.style-card[data-style="' + savedStyle + '"]');
    if ($active.length) {
        $active.addClass('active');
    } else {
        $grid.find('.style-card:first').addClass('active');
    }

    // 绑定卡片点击事件 → 弹窗显示收款码
    $grid.off('click').on('click', '.style-card', function() {
        var $this = $(this);
        var style = $this.data('style');
        var styleName = $this.find('.style-card-name').text();

        // 更新选中状态
        $grid.find('.style-card').removeClass('active');
        $this.addClass('active');
        $.cookie('styleName', style);

        if (!config || !config[style]) {
            layer.msg('配置加载中，请稍候...', {icon: 2});
            return;
        }

        // 显示加载弹窗
        var ii = layer.load(1, {shade: [0.3, '#000']});

        generateQrImage(style, function(dataUrl) {
            layer.close(ii);
            if (!dataUrl) {
                layer.msg('生成失败', {icon: 2});
                return;
            }

            // 弹出显示收款码
            layer.open({
                type: 1,
                title: '<span style="font-size:16px;font-weight:600;"><i class="fa fa-qrcode" style="color:#3182ce;"></i> ' + styleName + ' 收款码</span>',
                area: ['380px', '520px'],
                shadeClose: true,
                skin: 'layui-layer-rim',
                content: '<div style="text-align:center;padding:20px 20px 10px;">' +
                         '<img src="' + dataUrl + '" style="max-width:300px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,0.1);">' +
                         '</div>' +
                         '<div style="text-align:center;padding:10px 20px 20px;">' +
                         '<button onclick="saveQrImage(\'' + dataUrl + '\')" class="btn btn-success" style="margin-right:10px;"><i class="fa fa-download"></i> 保存图片</button>' +
                         '<button onclick="layer.closeAll()" class="btn btn-default"><i class="fa fa-close"></i> 关闭</button>' +
                         '</div>',
                cancel: function() { layer.closeAll(); }
            });
        });
    });

    // 加载配置后设置预览图
    $.ajax({
        type: 'get',
        url: "./assets/js/config.json",
        dataType: "json",
        async: true,
        success: function(data) {
            config = data;
            $grid.find('.style-card-preview').each(function() {
                var $preview = $(this);
                var styleKey = $preview.data('img');
                var cfg = config[styleKey];
                if (cfg && cfg.url) {
                    var $img = $('<img src="' + cfg.url + '" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;">');
                    $img.on('error', function() { $(this).remove(); });
                    $preview.prepend($img);
                }
            });
        },
        error: function() {
            // config.json加载失败，卡片无预览图，但仍可点击生成
        }
    });
}

// 保存图片
function saveQrImage(dataUrl) {
    var link = document.createElement('a');
    link.download = '聚合收款码.png';
    link.href = dataUrl;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    layer.msg('已保存收款码图片', {icon: 1, time: 1500});
}

$(document).ready(function(){
    var clipboard = new Clipboard('.copy-btn');
    clipboard.on('success', function (e) {
        layer.msg('复制成功！', {icon: 1});
    });
    clipboard.on('error', function (e) {
        layer.msg('复制失败，请长按链接后手动复制', {icon: 2});
    });

    $("#editName").click(function(){
        var codename = $("input[name='codename']").val();
        var ii = layer.load(2, {shade:[0.1,'#fff']});
        $.ajax({
            type: "POST",
            url: "ajax2.php?act=edit_codename",
            data: {codename: codename},
            dataType: 'json',
            success: function(data) {
                layer.close(ii);
                if(data.code == 1){
                    layer.alert(data.msg, {icon: 1}, function(){window.location.reload()});
                }else{
                    layer.alert(data.msg);
                }
            }
        });
    });

    initStyleCards();
});
