<?php
if (!defined('IN_PLUGIN'))
    exit();

global $cdnpublic, $conf, $sitename, $ordername, $siteurl;

$pay_type = $order['typename'];

// 支付类型配置
$type_config = [
    'alipay' => ['name' => '支付宝', 'icon' => 'zfb.png', 'color' => '#1677ff'],
    'wxpay' => ['name' => '微信', 'icon' => 'wx.png', 'color' => '#07c160'],
    'qqpay' => ['name' => 'QQ', 'icon' => 'qq.png', 'color' => '#12b7f5'],
];

$config = $type_config[$pay_type] ?? $type_config['alipay'];

// 读取全局 mepay 配置作为订单有效期回退（通道级配置可能为空）
$_mepayGlobalCfg = \lib\MepayManager::getGlobalConfig();
$expire_minutes = intval(!empty($channel['order_expire']) ? $channel['order_expire'] : ($_mepayGlobalCfg['order_expire'] ?? 30));
$expire_time = isset($order['mepay_expires_at']) ? (int) $order['mepay_expires_at'] : strtotime($order['addtime']) + $expire_minutes * 60;
$remain_seconds = max(0, $expire_time - time());
$return_url = $order['return_url'] ?? '/';
$return_parts = is_string($return_url) ? parse_url($return_url) : false;
if (!$return_parts || (isset($return_parts['scheme']) && !in_array(strtolower($return_parts['scheme']), ['https', 'http'], true)) ||
    isset($return_parts['user']) || isset($return_parts['pass']) || strncmp($return_url, '//', 2) === 0 || preg_match('/[\x00-\x20\\\\]/', $return_url)) {
    $return_url = '/';
}

// 资源路径
$assets_path = $siteurl . 'assets/pay/mepay/';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="<?php echo $assets_path; ?>bootstrap-reboot.min.css">
    <link rel="stylesheet" href="<?php echo $assets_path; ?>bootstrap-grid.css">
    <link rel="stylesheet" href="<?php echo $assets_path; ?>qrcode_pc.css">
    <title>收银台</title>
    <link rel="stylesheet" href="<?php echo $assets_path; ?>layer.css" id="layuicss-layer">
</head>
<body>
    <header class="header">
        <div class="header__wrap">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="header__content d-flex justify-content-between">
                            <div class="header__logo d-flex align-items-center">
                                <svg class="icon" viewBox="0 0 1024 1024" version="1.1" xmlns="http://www.w3.org/2000/svg" p-id="6171" width="26" height="26">
                                    <path d="M1024 199.18v410.38c0 110-89.54 199.18-200 199.18H200c-110.46 0-200-89.18-200-199.18V199.18C0 89.17 89.54 0 200 0h624c110.46 0 200 89.17 200 199.18z m-553.95 317v46.72q0.9 19.32 12 28.75t30.9 9.43q40.14 0 41.95-38.18v-47.58l86.6 0.45q11.73-0.9 18.49-8.76t7.67-19.54a33.48 33.48 0 0 0-7.67-19.32q-6.77-8.09-18.49-9h-86.6v-27.4l86.15-0.45q11.73-0.9 18.72-9a33.26 33.26 0 0 0 7.89-19.76q-0.9-11.23-7.67-18.42t-18.49-8.09h-66.3l69.91-113.2q9-11.68 9-24.71a50.37 50.37 0 0 0-4.28-15.27 24.48 24.48 0 0 0-7.22-9 27.29 27.29 0 0 0-9.92-4.49 74.75 74.75 0 0 0-12.4-1.8 43.43 43.43 0 0 0-19.4 7.19 54.51 54.51 0 0 0-14 13.48l-75.34 125.83L443 229.18A65.48 65.48 0 0 0 429 215a36.39 36.39 0 0 0-19.4-7.41q-18.49 2.25-25.26 10.11t-9 20.44a36.94 36.94 0 0 0 3.61 18.19 67.53 67.53 0 0 0 8.57 13.7l60.44 106H383q-12.18 0.9-18.72 8.09t-7.89 18.42q1.35 11.68 7.89 19.32t18.72 8.56l87.05 0.45v28.3H383q-12.18 0.9-18.72 8.09t-7.89 18.42a43.81 43.81 0 0 0 7.89 20.44q6.54 9.21 18.72 10.11h87.05z" fill="<?php echo $config['color']; ?>" p-id="6172"></path>
                                    <path d="M264.96 903.6m60.2 0l373.67 0q60.2 0 60.2 60.2l0 0q0 60.2-60.2 60.2l-373.67 0q-60.2 0-60.2-60.2l0 0q0-60.2 60.2-60.2Z" fill="<?php echo $config['color']; ?>"></path>
                                </svg>
                                <span class="ml-2">收银台</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <section class="section details__section section--first section--last">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="time">
                        <span>请在<p id="countdown">--:--</p>分钟内扫描二维码完成支付 </span>
                    </div>

                    <div class="order">
                        <span>订单号：<?php echo $order['trade_no']; ?></span>
                        <span data-clipboard-text="<?php echo $order['trade_no']; ?>" class="copy" id="clipboard_order">复制</span>
                    </div>

                    <div class="goods_name">
                        <span><?php echo htmlspecialchars($order['name']); ?></span>
                    </div>

                    <div class="pay_type mt-4">
                        <img src="<?php echo $assets_path . $config['icon']; ?>">
                        <span><?php echo $config['name']; ?></span>
                    </div>

                    <div class="code_cs" style="display:none">
                        <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADsAAAA7CAYAAADFJfKzAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyFpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDUuNi1jMTQyIDc5LjE2MDkyNCwgMjAxNy8wNy8xMy0wMTowNjozOSAgICAgICAgIj4gPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4gPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9IiIgeG1sbnM6eD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCBDQyAoV2luZG93cykiIHhtcE1NOkluc3RhbmNlSUQ9InhtcC5paWQ6RjQxNjY2RTU0QUUwMTFFOTg5QURDREVCQUIxN0EzNzYiIHhtcE1NOkRvY3VtZW50SUQ9InhtcC5kaWQ6RjQxNjY2RTY0QUUwMTFFOTg5QURDREVCQUIxN0EzNzYiPiA8eG1wTU06RGVyaXZlZEZyb20gc3RSZWY6aW5zdGFuY2VJRD0ieG1wLmlpZDpGNDE2NjZFMzRBRTAxMUU5ODlBRENERUJBQjE3QT37NiIgc3RSZWY6ZG9jdW1lbnRJRD0ieG1wLmRpZDpGNDE2NjZFNDRBRTAxMUU5ODlBRENERUJBQjE3QT37NiIvPiA8L3JkZjpEZXNjcmlwdGlvbj4gPC9yZGY6UkRGPiA8L3g6eG1wbWV0YT4gPD94cGFja2V0IGVuZD0iciI/PmycbNIAABc0lEQVR42txbaWxUVRTO+M67pJYWaLEbqUjFlsVqTdNobZWJGgjIUoQesoP/qCT+NmI0Gpcf6l9j1JBoYgAVNC5ERQ1auogbBQoWSlWW4tA2FVqCt7p4Tntd58zr9Hlz7w3f9ORfGnfy7Rzvruc7Z7r8fv9ykZJIPgI8wmFhOsJeYQFhExCCmEW0AN0EVoJ/xBOEhoIR/Cuj9Bvl3JeG4kyqTsIJYQCQjphHmE2IXmS7xogXCZcInQQ2gmNhBpCLeFvOxT02DCzTPBOws2EJYR8gmGDbkOEE4TjhN8JlYSfCMPTQfYmwirCGkIZlqZZ2XOEFsJ5wkVCN+EKEA/w380hpBGyCNkhBouXexXhe8KPhLpokc3CUn2EsBYKa+nF3mvBMmzAz2bswQ58RksiiPL/zMXyX4bVkY29nig+z4P0NWEblniLU2Q9hOsITxIehoJaujGLVVDmVzzz7A5a0CcOs8r/+1bCvYSVIJ4kPscDt53wLqFpqkvbCln+0i34mSze86x9TPiE8BehEzMQqcRj1q8lPEDYhNnXchmD+xp+2kKWR3od4RnCbZhhBVKfgehhzKRTwjN7IwivxyAozOjPhNcJu7GSwnY9vKw2Ep4mFIv3BwkfEr7EnnRazgHaD1fAQPLAryC8gL29c6Il7Z1kj96HGS0S76sJbxG+MBmbaAgP7JuEM4SnCKV4Xww9uzHDlsmWYY9qooPwda8S9k">
                    </div>

                    <?php if (!empty($code_url)): ?>
                    <div id="qrcode_container" class="code"></div>
                    <?php else: ?>
                    <div class="code_cs" style="display:block"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADsAAAA7CAYAAADFJfKzAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyFpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDUuNi1jMTQyIDc5LjE2MDkyNCwgMjAxNy8wNy8xMy0wMTowNjozOSAgICAgICAgIj4gPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4gPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9IiIgeG1sbnM6eD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCBDQyAoV2luZG93cykiIHhtcE1NOkluc3RhbmNlSUQ9InhtcC5paWQ6RjQxNjY2RTU0QUUwMTFFOTg5QURDREVCQUIxN0EzNzYiIHhtcE1NOkRvY3VtZW50SUQ9InhtcC5kaWQ6RjQxNjY2RTY0QUUwMTFFOTg5QURDREVCQUIxN0EzNzYiPiA8eG1wTU06RGVyaXZlZEZyb20gc3RSZWY6aW5zdGFuY2VJRD0ieG1wLmlpZDpGNDE2NjZFMzRBRTAxMUU5ODlBRENERUJBQjE3QT37NiIgc3RSZWY6ZG9jdW1lbnRJRD0ieG1wLmRpZDpGNDE2NjZFNDRBRTAxMUU5ODlBRENERUJBQjE3QT37NiIvPiA8L3JkZjpEZXNjcmlwdGlvbj4gPC9yZGY6UkRGPiA8L3g6eG1wbWV0YT4gPD94cGFja2V0IGVuZD0iciI/PmycbNIAABc0lEQVR42txbaWxUVRTO+M67pJYWaLEbqUjFlsVqTdNobZWJGgjIUoQesoP/qCT+NmI0Gpcf6l9j1JBoYgAVNC5ERQ1auogbBQoWSlWW4tA2FVqCt7p4Tntd58zr9Hlz7w3f9ORfGnfy7Rzvruc7Z7r8fv9ykZJIPgI8wmFhOsJeYQFhExCCmEW0AN0EVoJ/xBOEhoIR/Cuj9Bvl3JeG4kyqTsIJYQCQjphHmE2IXmS7xogXCZcInQQ2gmNhBpCLeFvOxT02DCzTPBOws2EJYR8gmGDbkOEE4TjhN8JlYSfCMPTQfYmwirCGkIZlqZZ2XOEFsJ5wkVCN+EKEA/w380hpBGyCNkhBouXexXhe8KPhLpokc3CUn2EsBYKa+nF3mvBMmzAz2bswQ58RksiiPL/zMXyX4bVkY29nig+z4P0NWEblniLU2Q9hOsITxIehoJaujGLVVDmVzzz7A5a0CcOs8r/+1bCvYSVIJ4kPscDt53wLqFpqkvbCln+0i34mSze86x9TPiE8BehEzMQqcRj1q8lPEDYhNnXchmD+xp+2kKWR3od4RnCbZhhBVKfgehhzKRTwjN7IwivxyAozOjPhNcJu7GSwnY9vKw2Ep4mFIv3BwkfEr7EnnRazgHaD1fAQPLAryC8gL29c6Il7Z1kj96HGS0S76sJbxG+MBmbaAgP7JuEM4SnCKV4Xww9uzHDlsmWYY9qooPwda8S9k"></div>
                    <?php endif; ?>

                    <div class="price mt-4">
                        <span><?php echo number_format($order['realmoney'], 2); ?></span>
                        <span>元</span>
                    </div>

                    <div class="shanxinzha">
                        <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAYAAACqaXHeAAACiElEQVR4nO2a0XHDIAyGGcEjZISMkBE6QkfICNmgI3QEj+ARMoIegJ9Hj9A+WNy1vcbItrCcHN8drwYJ6UcWONdoNBqNRqNRESLqvPeXGOMNwAeAAcAdwMjjDqBPKX3GGG/e+4v1mjeTjU4pfbKRXytGH0J4t7ZlEUTUAbgCoJVGPxpXa9uKeO8vHM6ahv8cdMiI4F3vKxr+d9yJqLO22znnXAjhXCHcJWMMIZxNjeeQXytwWuPNxPgQwvsBjLdxAof9UuNHAEM+50MIZyLqiKjj771hOj2GNU7YLR1Y8JYo/QjgulS02BmLHLyLMEKu9mOM8bZ1UVw9Sp0waNn5Lxym0l1Xy8slKVetTlgQ+veU0kl7/pTSSTj/qD23c06ck1XPZt6EYiTEGG8WE6uG/SO49ihuhGoUCnP/Q23CAhJhVNUCgfLvcwQxHJFUWFO/22TqOSeAK9H6YigJ/xqqX4I3pn4aCNS/bvExv7bZ1FSJTG5pHSr8M4I02K4DAgG0+R11oiNxe3SiUH1ZNiUEOrBdCEsngIUAZvZywGwFaN2bK2yQigMOmwK8vjmNUtGAYc4B1rc4/Jf47+6rrA3TVdZcnplfWHC/IEfCCGBQi0yBA3Rq7qMCQSlsLYRVkfQCDnldpUmpHFY5bo6MoOY2/SeojrQXZ30kVgXCpqhlaVydQtmZB72sEyRaoFqFHZHSv8GfsVuneDeEHdlf0fBydQLX3lIH/CqbAVz59djJ2o5NCG9oJIMwvRE8Wdu0GEUn5JLa9s3PGpQfST3nn+WKVyMPBdPalk1g+wvR53ZABsvf9+RhdstUBXaE+E3Ry1aPzk2dJb7X7zE1WnOq6PbwGo1Go9FoNIR8A0fjmlx859ePAAAAAElFTkSuQmCC">
                        <span>正在检测付款状态 <p id="checkCount">0</p> 次</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="<?php echo $cdnpublic; ?>jquery/1.12.4/jquery.min.js"></script>
    <script src="<?php echo $cdnpublic; ?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
    <script src="<?php echo $cdnpublic; ?>layer/3.1.1/layer.js"></script>
    <script>
    var maxtime = <?php echo $remain_seconds; ?>;
    var trade_no = <?php echo json_encode($order['trade_no'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var payType = <?php echo json_encode($pay_type, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var returnUrl = <?php echo json_encode($return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var codeUrl = <?php echo json_encode($code_url ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var i = 0;

    // 本地生成二维码
    $(function(){
        if(codeUrl){
            $('#qrcode_container').qrcode({
                text: codeUrl,
                width: 200,
                height: 200,
                correctLevel: 1
            });
        }
    });

    var timer = setInterval(CountDown, 1000);
    var check = setInterval(CheckStatus, 2500);

    function CountDown() {
        if (maxtime >= 0) {
            minutes = Math.floor(maxtime / 60);
            seconds = Math.floor(maxtime % 60);
            msg = PrefixZero(minutes, 2) + ":" + PrefixZero(seconds, 2);
            $('.time p').text(msg);
            --maxtime;
        } else {
            clearInterval(timer);
            clearInterval(check);
            $('.time span').text("支付超时，请重新选择商品支付 ");
            $('.code').hide();
            $('.code_cs').show();
            $('.shanxinzha').hide();
        }
    }

    function CheckStatus() {
        i++;
        document.querySelector('.shanxinzha p').textContent = i;
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '/api/mepay_check.php?trade_no=' + encodeURIComponent(trade_no), true);
        xhr.onload = function() {
            if(xhr.status === 200){
                try{
                    var res = JSON.parse(xhr.responseText);
                    if(res.code == 1){
                        clearInterval(check);
                        clearInterval(timer);
                        if(typeof layer !== 'undefined'){
                            layer.msg('恭喜您，付款成功。');
                        }else{
                            alert('付款成功！');
                        }
                        setTimeout(function(){
                            location.href = res.backurl || returnUrl;
                        }, 500);
                    }
                }catch(e){}
            }
        };
        xhr.send();
    }

    function PrefixZero(num, n) {
        return (Array(n).join(0) + num).slice(-n);
    }

    $('#clipboard_order').click(function () {
        var text = document.createElement('textarea');
        text.value = trade_no;
        document.body.appendChild(text);
        text.select();
        document.execCommand('copy');
        document.body.removeChild(text);
        layer.msg("复制成功！");
    });
    </script>
</body>
</html>
