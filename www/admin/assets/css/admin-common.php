<?php
if(!defined('IN_ADMIN')) exit('Access Denied');
?>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<link rel="stylesheet" href="./assets/css/admin-element.css?v=1.3">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
<link href="/assets/vendor/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet"/>
<link href="/assets/vendor/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
<link href="../assets/css/bootstrap-table.css?v=1" rel="stylesheet"/>
<script src="/assets/vendor/modernizr/2.8.3/modernizr.min.js"></script>
<script src="/assets/vendor/jquery/3.4.1/jquery.min.js"></script>
<script src="/assets/vendor/twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="/assets/vendor/layer/3.1.1/layer.js"></script>
<script src="../assets/js/bootstrap-table.min.js"></script>
<script src="../assets/js/custom.js"></script>
<style>
html, body { height: auto; min-height: 100%; background: var(--fill-blank); }
.page-container { padding: 20px; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.page-title { font-size: 18px; font-weight: 600; color: var(--text-primary); display: flex; align-items: center; gap: 10px; }
.page-title i { color: var(--primary-color); }
.page-actions { display: flex; align-items: center; gap: 12px; }
.content-card { background: var(--white); border-radius: var(--card-radius); box-shadow: var(--card-shadow); margin-bottom: 20px; }
.content-card-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--border-lighter); }
.content-card-title { font-size: 15px; font-weight: 500; color: var(--text-primary); display: flex; align-items: center; gap: 8px; }
.content-card-title::before { content: ''; width: 3px; height: 14px; background: var(--primary-color); border-radius: 2px; }
.content-card-body { padding: 20px; }
.toolbar-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 12px; }
.toolbar-left, .toolbar-right { display: flex; align-items: center; gap: 12px; }
.filter-group { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.filter-item { display: flex; align-items: center; gap: 8px; }
.filter-item label { font-size: 13px; color: var(--text-secondary); white-space: nowrap; }
.filter-item .el-input { width: 160px; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: var(--fill-blank); color: var(--text-secondary); font-weight: 500; padding: 12px 16px; text-align: left; font-size: 13px; border-bottom: 1px solid var(--border-lighter); }
.data-table td { padding: 12px 16px; font-size: 14px; color: var(--text-regular); border-bottom: 1px solid var(--border-lighter); vertical-align: middle; }
.data-table tbody tr:hover { background: var(--fill-light); }
.data-table .text-center { text-align: center; }
.data-table .text-right { text-align: right; }
.data-table .text-primary { color: var(--primary-color); }
.data-table .text-success { color: var(--success-color); }
.data-table .text-warning { color: var(--warning-color); }
.data-table .text-danger { color: var(--danger-color); }
.table-empty { text-align: center; padding: 40px 20px; color: var(--text-secondary); }
.table-empty i { font-size: 48px; color: var(--border-light); margin-bottom: 12px; display: block; }
.pagination-wrapper { display: flex; align-items: center; justify-content: space-between; padding: 16px 0; border-top: 1px solid var(--border-lighter); margin-top: 16px; }
.pagination-info { font-size: 13px; color: var(--text-secondary); }
.pagination-btns { display: flex; align-items: center; gap: 8px; }
.pagination-btn { min-width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; font-size: 13px; color: var(--text-regular); background: var(--white); border: 1px solid var(--border-color); border-radius: 4px; cursor: pointer; transition: all 0.2s; }
.pagination-btn:hover { color: var(--primary-color); border-color: var(--primary-color); }
.pagination-btn.active { color: var(--white); background: var(--primary-color); border-color: var(--primary-color); }
.pagination-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; display: flex; align-items: flex-start; gap: 10px; }
.alert i { font-size: 18px; margin-top: 2px; }
.alert-info { background: rgba(64, 158, 255, 0.1); border: 1px solid rgba(64, 158, 255, 0.2); color: var(--primary-color); }
.alert-success { background: rgba(103, 194, 58, 0.1); border: 1px solid rgba(103, 194, 58, 0.2); color: var(--success-color); }
.alert-warning { background: rgba(230, 162, 60, 0.1); border: 1px solid rgba(230, 162, 60, 0.2); color: var(--warning-color); }
.alert-danger { background: rgba(245, 108, 108, 0.1); border: 1px solid rgba(245, 108, 108, 0.2); color: var(--danger-color); }
.toast { position: fixed; top: 20px; left: 50%; transform: translateX(-50%) translateY(-100%); padding: 12px 20px; background: var(--white); border-radius: 8px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); display: flex; align-items: center; gap: 10px; z-index: 10000; transition: transform 0.3s; }
.toast.show { transform: translateX(-50%) translateY(0); }
.toast i { font-size: 18px; }
.toast.success i { color: var(--success-color); }
.toast.error i { color: var(--danger-color); }
.toast.warning i { color: var(--warning-color); }
.toast.info i { color: var(--primary-color); }
.form-group { margin-bottom: 20px; }
.form-label { display: block; font-size: 13px; font-weight: 500; color: var(--text-secondary); margin-bottom: 8px; }
.form-control { width: 100%; padding: 10px 14px; font-size: 14px; color: var(--text-primary); background: var(--white); border: 1px solid var(--border-color); border-radius: 6px; transition: all 0.2s; box-sizing: border-box; }
.form-control:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(64, 158, 255, 0.15); }
.form-control::placeholder { color: var(--text-placeholder); }
.form-hint { font-size: 12px; color: var(--text-secondary); margin-top: 6px; }
.form-select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23909399' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; padding-right: 36px; cursor: pointer; }
.input-group { display: flex; align-items: stretch; }
.input-group .form-control { border-radius: 6px 0 0 6px; flex: 1; }
.input-group-addon { background: var(--fill-blank); border: 1px solid var(--border-color); border-left: none; padding: 10px 14px; color: var(--text-secondary); border-radius: 0 6px 6px 0; display: flex; align-items: center; font-size: 14px; }
.input-group-addon:first-child { border-left: 1px solid var(--border-color); border-right: none; border-radius: 6px 0 0 6px; }
.input-group-addon:last-child .form-control { border-radius: 0 6px 6px 0; }
.badge { display: inline-flex; align-items: center; padding: 3px 10px; font-size: 11px; font-weight: 500; border-radius: 9999px; }
.badge-success { background: rgba(103, 194, 58, 0.1); color: var(--success-color); }
.badge-warning { background: rgba(230, 162, 60, 0.1); color: var(--warning-color); }
.badge-danger { background: rgba(245, 108, 108, 0.1); color: var(--danger-color); }
.badge-info { background: rgba(64, 158, 255, 0.1); color: var(--primary-color); }
.badge-default { background: var(--fill-blank); color: var(--text-secondary); }
.tag { display: inline-flex; align-items: center; padding: 2px 8px; font-size: 11px; border-radius: 4px; background: var(--fill-blank); color: var(--text-secondary); }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 16px; font-size: 13px; font-weight: 500; border-radius: 6px; border: 1px solid transparent; cursor: pointer; transition: all 0.2s; text-decoration: none; line-height: 1.5; }
.btn-sm { padding: 5px 14px; font-size: 12px; }
.btn-lg { padding: 12px 24px; font-size: 15px; }
.btn-xs { padding: 3px 8px; font-size: 12px; }
.btn-primary { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
.btn-primary:hover { background: var(--primary-light); border-color: var(--primary-light); color: #fff; }
.btn-success { background: rgba(103, 194, 58, 0.1); color: var(--success-color); border-color: rgba(103, 194, 58, 0.2); }
.btn-success:hover { background: var(--success-color); color: #fff; }
.btn-warning { background: rgba(230, 162, 60, 0.1); color: var(--warning-color); border-color: rgba(230, 162, 60, 0.2); }
.btn-warning:hover { background: var(--warning-color); color: #fff; }
.btn-danger { background: rgba(245, 108, 108, 0.1); color: var(--danger-color); border-color: rgba(245, 108, 108, 0.2); }
.btn-danger:hover { background: var(--danger-color); color: #fff; }
.btn-info { background: rgba(64, 158, 255, 0.1); color: var(--primary-color); border-color: rgba(64, 158, 255, 0.2); }
.btn-info:hover { background: var(--primary-color); color: #fff; }
.btn-default { background: var(--white); color: var(--text-secondary); border-color: var(--border-color); }
.btn-default:hover { border-color: var(--primary-color); color: var(--primary-color); }
.btn-white { background: var(--white); color: var(--text-secondary); border-color: var(--border-color); }
.btn-white:hover { border-color: var(--primary-color); color: var(--primary-color); }
.btn-link { background: transparent; color: var(--primary-color); border: none; padding: 0; }
.btn-link:hover { color: var(--primary-light); }
.card { background: var(--white); border-radius: 8px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06); border: 1px solid var(--border-lighter); overflow: hidden; margin-bottom: 20px; }
.card-header { padding: 16px 20px; border-bottom: 1px solid var(--border-lighter); background: var(--fill-light); display: flex; align-items: center; justify-content: space-between; }
.card-header h3 { margin: 0; font-size: 16px; font-weight: 600; color: var(--text-primary); display: flex; align-items: center; gap: 8px; }
.card-header h3::before { content: ''; width: 4px; height: 16px; background: var(--primary-color); border-radius: 2px; }
.card-body { padding: 20px; }
.card-footer { padding: 12px 20px; border-top: 1px solid var(--border-lighter); background: var(--fill-light); }
.tabs { display: flex; border-bottom: 1px solid var(--border-lighter); margin-bottom: 20px; background: var(--fill-light); padding: 8px 12px 0; border-radius: 8px 8px 0 0; }
.tab-item { padding: 12px 20px; font-size: 14px; color: var(--text-secondary); cursor: pointer; border-bottom: 2px solid transparent; transition: all 0.2s; background: transparent; border-top: none; border-left: none; border-right: none; }
.tab-item:hover { color: var(--primary-color); background: rgba(64, 158, 255, 0.08); }
.tab-item.active { color: #fff; background: var(--primary-color); border-radius: 6px 6px 0 0; }
.modal-content { border-radius: 12px; border: none; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2); }
.modal-header { padding: 16px 20px; border-bottom: 1px solid var(--border-lighter); background: var(--fill-light); border-radius: 12px 12px 0 0; }
.modal-title { font-size: 16px; font-weight: 600; color: var(--text-primary); }
.modal-body { padding: 20px; }
.modal-footer { padding: 12px 20px; border-top: 1px solid var(--border-lighter); background: var(--fill-light); border-radius: 0 0 12px 12px; }
.close { font-size: 20px; color: var(--text-secondary); opacity: 1; }
.close:hover { color: var(--text-primary); }
.table { width: 100%; border-collapse: collapse; }
.table thead th { background: var(--fill-blank); color: var(--text-secondary); font-weight: 600; font-size: 13px; padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--border-lighter); white-space: nowrap; }
.table tbody td { padding: 14px 16px; font-size: 13px; color: var(--text-primary); border-bottom: 1px solid var(--border-lighter); vertical-align: middle; }
.table tbody tr:hover { background: var(--fill-light); }
.table tbody tr:last-child td { border-bottom: none; }
.table-responsive { overflow-x: auto; }
.progress { height: 8px; background: var(--fill-blank); border-radius: 4px; overflow: hidden; }
.progress-bar { height: 100%; background: var(--primary-color); border-radius: 4px; transition: width 0.3s ease; }
.progress-bar.success { background: var(--success-color); }
.progress-bar.warning { background: var(--warning-color); }
.progress-bar.danger { background: var(--danger-color); }
.switch { position: relative; display: inline-block; width: 44px; height: 22px; }
.switch input { opacity: 0; width: 0; height: 0; }
.switch-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: var(--text-placeholder); transition: all 0.2s; border-radius: 22px; }
.switch-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 2px; bottom: 2px; background-color: white; transition: all 0.2s; border-radius: 50%; }
.switch input:checked + .switch-slider { background-color: var(--primary-color); }
.switch input:checked + .switch-slider:before { transform: translateX(22px); }
.dropdown { position: relative; display: inline-block; }
.dropdown-menu { position: absolute; top: 100%; left: 0; min-width: 160px; padding: 8px 0; background: var(--white); border: 1px solid var(--border-lighter); border-radius: 8px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12); z-index: 1000; }
.dropdown-menu > li > a { display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; color: var(--text-regular); transition: all 0.2s; }
.dropdown-menu > li > a:hover { background: var(--fill-blank); color: var(--primary-color); }
.dropdown-menu .divider { height: 1px; background: var(--border-lighter); margin: 8px 0; }
.list-group { padding: 0; margin: 0; }
.list-group-item { display: flex; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--border-lighter); transition: background 0.2s; }
.list-group-item:hover { background: var(--fill-light); }
.list-group-item:last-child { border-bottom: none; }
.empty-state { text-align: center; padding: 60px 20px; }
.empty-state i { font-size: 56px; color: var(--border-light); margin-bottom: 16px; }
.empty-state h3 { font-size: 16px; color: var(--text-secondary); margin-bottom: 8px; font-weight: 400; }
.empty-state p { font-size: 13px; color: var(--text-placeholder); margin: 0; }
.stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-box { background: var(--white); border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06); border: 1px solid var(--border-lighter); transition: all 0.2s; }
.stat-box:hover { box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1); transform: translateY(-2px); }
.stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
.stat-icon.blue { background: linear-gradient(135deg, #409EFF 0%, #66b1ff 100%); color: #fff; }
.stat-icon.green { background: linear-gradient(135deg, #67C23A 0%, #85ce61 100%); color: #fff; }
.stat-icon.orange { background: linear-gradient(135deg, #E6A23C 0%, #ebb563 100%); color: #fff; }
.stat-icon.red { background: linear-gradient(135deg, #F56C6C 0%, #f78989 100%); color: #fff; }
.stat-icon.purple { background: linear-gradient(135deg, #9b59b6 0%, #b07cc6 100%); color: #fff; }
.stat-text { flex: 1; min-width: 0; }
.stat-text h4 { font-size: 26px; font-weight: 600; color: var(--text-primary); margin: 0; line-height: 1.2; }
.stat-text p { font-size: 13px; color: var(--text-secondary); margin: 4px 0 0 0; }
.search-box { position: relative; }
.search-box input { padding-left: 36px; width: 240px; }
.search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-placeholder); }
.divider { height: 1px; background: var(--border-lighter); margin: 16px 0; }
.action-btns { display: flex; gap: 6px; flex-wrap: wrap; }
.action-btns .btn { margin: 2px; }
.money-add { color: var(--success-color); font-weight: 600; }
.money-minus { color: var(--danger-color); font-weight: 600; }
.label { display: inline-flex; align-items: center; padding: 3px 10px; font-size: 11px; font-weight: 500; border-radius: 4px; }
.label-success { background: rgba(103, 194, 58, 0.1); color: var(--success-color); }
.label-warning { background: rgba(230, 162, 60, 0.1); color: var(--warning-color); }
.label-danger { background: rgba(245, 108, 108, 0.1); color: var(--danger-color); }
.label-info { background: rgba(64, 158, 255, 0.1); color: var(--primary-color); }
.label-primary { background: rgba(64, 158, 255, 0.1); color: var(--primary-color); }
.label-default { background: var(--fill-blank); color: var(--text-secondary); }
.checkbox, .radio { position: relative; display: inline-flex; align-items: center; gap: 8px; margin: 0; }
.checkbox input, .radio input { width: 16px; height: 16px; margin: 0; }
.checkbox label, .radio label { margin: 0; font-size: 13px; color: var(--text-regular); cursor: pointer; }
.form-inline { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.form-inline .form-group { display: flex; align-items: center; gap: 8px; margin-bottom: 0; }
.form-inline .form-group label { margin-bottom: 0; white-space: nowrap; }
.form-inline .form-control { width: auto; min-width: 120px; }
.btn-group { display: inline-flex; }
.btn-group .btn { border-radius: 0; }
.btn-group .btn:first-child { border-radius: 6px 0 0 6px; }
.btn-group .btn:last-child { border-radius: 0 6px 6px 0; }
.btn-group .btn:not(:last-child) { border-right: none; }
.caret { display: inline-block; width: 0; height: 0; margin-left: 4px; vertical-align: middle; border-top: 4px solid currentColor; border-right: 4px solid transparent; border-left: 4px solid transparent; }
.text-muted { color: var(--text-secondary); }
.text-center { text-align: center; }
.text-left { text-align: left; }
.text-right { text-align: right; }
.pull-right { float: right; }
.pull-left { float: left; }
.clearfix::after { content: ''; display: table; clear: both; }
@media (max-width: 1200px) { .stat-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) {
    .page-container { padding: 16px; }
    .toolbar-row { flex-direction: column; align-items: stretch; }
    .toolbar-left, .toolbar-right { justify-content: flex-start; }
    .stat-grid { grid-template-columns: 1fr; }
    .form-inline { flex-direction: column; align-items: stretch; }
    .form-inline .form-group { width: 100%; }
    .form-inline .form-control { width: 100%; }
}
</style>
<script>
function showToast(message, type) {
    type = type || 'info';
    var toast = document.createElement('div');
    toast.className = 'toast ' + type;
    var iconMap = { success: 'ri-check-circle-line', error: 'ri-close-circle-line', warning: 'ri-error-warning-line', info: 'ri-information-line' };
    toast.innerHTML = '<i class="' + iconMap[type] + '"></i><span>' + message + '</span>';
    document.body.appendChild(toast);
    setTimeout(function() { toast.classList.add('show'); }, 10);
    setTimeout(function() { toast.classList.remove('show'); setTimeout(function() { toast.remove(); }, 300); }, 3000);
}
function formatMoney(amount) { return '¥' + parseFloat(amount || 0).toFixed(2); }
function formatDate(date) {
    if(!date) return '-';
    var d = new Date(date);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') + ' ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0');
}
function showConfirm(message, title, confirmCallback, cancelCallback) {
    title = title || '确认';
    var id = 'ant-confirm-' + Date.now();
    var confirmHtml = '<div id="' + id + '" class="ant-modal-root" style="position:fixed;top:0;left:0;right:0;bottom:0;z-index:1000;">' +
        '<div class="ant-modal-mask" style="position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.45);"></div>' +
        '<div class="ant-modal-wrap" style="position:absolute;top:0;left:0;right:0;bottom:0;overflow:auto;display:flex;align-items:center;justify-content:center;">' +
        '<div class="ant-modal" style="width:416px;max-width:calc(100vw - 32px);margin:0 auto;padding:0 0 24px;background:#fff;border-radius:12px;box-shadow:0 20px 60px rgba(0, 0, 0, 0.2);">' +
        '<div class="ant-modal-content">' +
        '<div class="ant-modal-body" style="padding:24px 24px 0;">' +
        '<div style="display:flex;">' +
        '<span class="anticon" style="flex:none;margin-right:16px;font-size:22px;color:#faad14;"><i class="ri-error-warning-line"></i></span>' +
        '<div style="flex:1 1;">' +
        '<div class="ant-modal-confirm-title" style="font-size:16px;color:rgba(0,0,0,0.85);font-weight:500;margin-bottom:8px;">' + title + '</div>' +
        '<div class="ant-modal-confirm-content" style="font-size:14px;color:rgba(0,0,0,0.65);">' + message + '</div>' +
        '</div></div></div>' +
        '<div class="ant-modal-confirm-btns" style="padding:10px 16px;text-align:right;border-top:1px solid #f0f0f0;margin-top:24px;">' +
        '<button type="button" class="btn btn-default" id="' + id + '-cancel" style="min-width:80px;">取消</button>' +
        '<button type="button" class="btn btn-primary" id="' + id + '-confirm" style="min-width:80px;margin-left:8px;">确定</button>' +
        '</div></div></div></div></div>';
    $('body').append(confirmHtml);
    $('#' + id + '-confirm').click(function(){
        $('#' + id).remove();
        if(confirmCallback) confirmCallback();
    });
    $('#' + id + '-cancel').click(function(){
        $('#' + id).remove();
        if(cancelCallback) cancelCallback();
    });
}
</script>
