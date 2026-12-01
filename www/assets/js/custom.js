var location_url = window.location.href;
var parameter_str = location_url.split('?')[1];
if (parameter_str !== undefined) {
    parameter_str = parameter_str.split('#')[0];
    var $_GET = {};
    var parameter_arr = parameter_str.split('&');
    var tmp_arr;
    for (var i = 0, len = parameter_arr.length; i <= len - 1; i++) {
        tmp_arr = parameter_arr[i].split('=');
        $_GET[tmp_arr[0]] = decodeURIComponent(tmp_arr[1]);
    }
    window.$_GET = $_GET;
} else {
    window.$_GET = [];
}

function searchSubmit(){
	$('#listTable').bootstrapTable('refresh');
	return false;
}
function searchClear(){
	$('#searchToolbar').find('input[name]').each(function() {
		$(this).val('');
	});
	$('#searchToolbar').find('select[name]').each(function() {
		$(this).find('option:first').prop("selected", 'selected');
	});
	$('#listTable').bootstrapTable('refresh');
}
function updateToolbar(){
    $('#searchToolbar').find(':input[name]').each(function() {
		var name = $(this).attr('name');
		if(typeof window.$_GET[name] != 'undefined')
			$(this).val(window.$_GET[name]);
	})
}
function updateQueryStr(obj){
	var arr = [];
    for (var p in obj){
		if (obj.hasOwnProperty(p) && typeof obj[p] != 'undefined' && obj[p] != '') {
			arr.push(p + "=" + encodeURIComponent(obj[p]));
		}
	}
	history.replaceState({}, null, '?'+arr.join("&"));
}

if (typeof $.fn.bootstrapTable !== "undefined") {
    $.fn.bootstrapTable.custom = {
        method: 'post',
        contentType: "application/x-www-form-urlencoded",
        sortable: true,
        pagination: true,
        sidePagination: 'server',
        pageNumber: 1,
        pageSize: 20,
        pageList: [10, 15, 20, 30, 50, 100],
		loadingFontSize: '18px',
		toolbar: '#searchToolbar',
		showColumns: true,
		minimumCountColumns: 2,
		showFullscreen: true,
		paginationPreText: '前页',
		paginationNextText: '后页',
		showJumpTo: true,
		paginationLoop: false,
		queryParamsType: '',
		queryParams: function(params) {
			$('#searchToolbar').find(':input[name]').each(function() {
				params[$(this).attr('name')] = $(this).val()
			})
			updateQueryStr(params);
			params.offset = params.pageSize * (params.pageNumber-1);
			params.limit = params.pageSize;
			return params;
		},
        formatLoadingMessage: function(){
			return '';
		},
		formatShowingRows: function(t,n,r,e){
			return '显示第 '+t+' 到第 '+n+' 条, 总共 <b>'+r+'</b> 条';
		},
		formatRecordsPerPage: function(t){
			return '每页显示 '+t+' 条';
		},
		formatNoMatches: function(){
			return '没有找到匹配的记录';
		}
    };
    $.extend($.fn.bootstrapTable.defaults, $.fn.bootstrapTable.custom);
}

function httpGet(url, callback){
	$.ajax({
		url: url,
		type: 'get',
		dataType: 'json',
		success: function (res) {
			callback(res)
		},
		error: function () {
			if (typeof layer !== "undefined") {
				layer.closeAll();
				layer.msg('服务器错误');
			}
		}
	});
}

function httpPost(url, data, callback){
	$.ajax({
		url: url,
		type: 'post',
		data: data,
		dataType: 'json',
		success: function (res) {
			callback(res)
		},
		error: function () {
			if (typeof layer !== "undefined") {
				layer.closeAll();
				layer.msg('服务器错误');
			}
		}
	});
}

var isMobile = function(){
	if( /Android|SymbianOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Windows Phone|Midp/i.test(navigator.userAgent)) {
		return true;
	}
	return false;
}

function showSuccessAlert(message, title, callback){
	if(typeof layer !== "undefined"){
		layer.alert(message, {icon: 1, title: title || '成功'}, function(index){
			layer.close(index);
			if(typeof callback === 'function') callback();
		});
	} else {
		alert(message);
		if(typeof callback === 'function') callback();
	}
}

function showErrorAlert(message, title, callback){
	if(typeof layer !== "undefined"){
		layer.alert(message, {icon: 2, title: title || '错误'}, function(index){
			layer.close(index);
			if(typeof callback === 'function') callback();
		});
	} else {
		alert(message);
		if(typeof callback === 'function') callback();
	}
}

function showConfirm(message, title, confirmCallback, cancelCallback){
	if(typeof layer !== "undefined"){
		layer.confirm(message, {
			title: title || '确认',
			btn: ['确定', '取消']
		}, function(index){
			layer.close(index);
			if(typeof confirmCallback === 'function') confirmCallback();
		}, function(index){
			layer.close(index);
			if(typeof cancelCallback === 'function') cancelCallback();
		});
	} else {
		if(confirm(message)){
			if(typeof confirmCallback === 'function') confirmCallback();
		} else {
			if(typeof cancelCallback === 'function') cancelCallback();
		}
	}
}

function convertToTabs(container, tabs){
	if(typeof container === 'string' && typeof tabs === 'object'){
		var $container = $(container);
		if($container.length === 0) return;
		
		var $panels = $container.find('.panel');
		if($panels.length === 0) return;
		
		var tabHtml = '<ul class="nav nav-tabs" style="margin-bottom: 20px;">';
		var contentHtml = '<div class="tab-content">';
		var isFirst = true;
		
		$panels.each(function(index){
			var $panel = $(this);
			var $heading = $panel.find('.panel-heading');
			var $body = $panel.find('.panel-body');
			var title = $heading.find('.panel-title').text().trim();
			var tabId = 'tab-' + index + '-' + Math.random().toString(36).substr(2, 9);
			
			if(tabs && tabs[title]){
				title = tabs[title];
			}
			
			tabHtml += '<li' + (isFirst ? ' class="active"' : '') + '><a href="#' + tabId + '" data-toggle="tab">' + title + '</a></li>';
			contentHtml += '<div class="tab-pane' + (isFirst ? ' active' : '') + '" id="' + tabId + '">';
			contentHtml += '<div class="panel panel-default"><div class="panel-body">' + $body.html() + '</div></div>';
			contentHtml += '</div>';
			
			isFirst = false;
		});
		
		tabHtml += '</ul>';
		contentHtml += '</div>';
		
		$container.html(tabHtml + contentHtml);
		
		$container.find('.nav-tabs a').off('click').on('click', function(e){
			e.preventDefault();
			var href = $(this).attr('href');
			
			$(this).parent().parent().find('li').removeClass('active');
			$(this).parent().addClass('active');
			
			$container.find('.tab-pane').removeClass('active');
			$(href).addClass('active');
		});
	} else if($('.nav-tabs').length > 0 && $('.tab-content').length > 0){
		var $tabs = $('.nav-tabs');
		var $content = $('.tab-content');
		
		$tabs.find('li a').off('click').on('click', function(e){
			e.preventDefault();
			var href = $(this).attr('href');
			
			$tabs.find('li').removeClass('active');
			$(this).parent().addClass('active');
			
			$content.find('.tab-pane').removeClass('active');
			$(href).addClass('active');
		});
	}
}

function showToast(message, type){
	type = type || 'info';
	if(typeof layer !== "undefined"){
		var iconMap = { success: 1, error: 2, warning: 0, info: 6 };
		layer.msg(message, { icon: iconMap[type] || 6, time: 2000 });
	} else {
		alert(message);
	}
}

$(document).ready(function(){
	convertToTabs();
});
