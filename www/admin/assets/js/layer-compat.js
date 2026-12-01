var layer = (function(){
    var loadingIndex = 0;
    var loadingElements = {};
    var zIndex = 10000;

    function getZIndex(){
        return ++zIndex;
    }

    function createOverlay(clickToClose){
        var overlay = document.createElement('div');
        overlay.className = 'layer-overlay';
        overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.45);z-index:' + getZIndex() + ';display:flex;align-items:center;justify-content:center;';
        if(clickToClose){
            overlay.onclick = function(e){
                if(e.target === overlay){
                    overlay.remove();
                }
            };
        }
        return overlay;
    }

    function createModal(options){
        var overlay = createOverlay(true);
        var modal = document.createElement('div');
        modal.className = 'layer-modal';
        var width = options.area && options.area[0] ? options.area[0] : '400px';
        modal.style.cssText = 'background:#fff;border-radius:8px;width:' + width + ';max-width:90%;max-height:90vh;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.2);animation:modalIn 0.2s ease;';
        
        var html = '';
        if(options.title !== false){
            html += '<div class="layer-title" style="padding:16px 20px;border-bottom:1px solid #f0f0f0;font-size:16px;font-weight:500;color:#303133;">' + (options.title || '提示') + '</div>';
        }
        html += '<div class="layer-content" style="padding:20px;font-size:14px;color:#606266;max-height:60vh;overflow-y:auto;">' + (options.content || '') + '</div>';
        
        if(options.btn && options.btn.length > 0){
            html += '<div class="layer-btn" style="padding:12px 20px;border-top:1px solid #f0f0f0;text-align:right;">';
            for(var i = 0; i < options.btn.length; i++){
                var btnClass = i === 0 ? 'layer-btn-primary' : 'layer-btn-default';
                html += '<button class="' + btnClass + '" data-index="' + i + '" style="margin-left:8px;padding:8px 20px;border-radius:6px;font-size:14px;cursor:pointer;border:1px solid;' + (i === 0 ? 'background:#409EFF;color:#fff;border-color:#409EFF;' : 'background:#fff;color:#606266;border-color:#dcdfe6;') + '">' + options.btn[i] + '</button>';
            }
            html += '</div>';
        }
        
        modal.innerHTML = html;
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        var index = ++loadingIndex;
        overlay.dataset.layerIndex = index;
        
        if(options.btn && options.btn.length > 0 && options.yes){
            modal.querySelector('.layer-btn-primary').onclick = function(){
                options.yes(index);
            };
        }
        if(options.btn && options.btn.length > 1 && options.btn2){
            modal.querySelector('.layer-btn-default').onclick = function(){
                options.btn2(index);
            };
        }
        
        return index;
    }

    function createAlert(msg, options, yes){
        if(typeof options === 'function'){
            yes = options;
            options = {};
        }
        options = options || {};
        
        var overlay = createOverlay(true);
        var modal = document.createElement('div');
        modal.className = 'layer-modal';
        var icon = options.icon || 0;
        var iconHtml = '';
        var iconColor = '#409EFF';
        
        if(icon === 1 || icon === 6){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="48" height="48" fill="#52c41a"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm193.5 278.6l-210.6 292c-12.7 17.7-39 17.7-51.7 0L318.5 484.9c-3.8-5.3 0-12.7 6.5-12.7h46.9c10.3 0 19.9 5 25.9 13.3l71.2 98.8 157.2-218c6-8.4 15.7-13.3 25.9-13.3H699c6.5 0 10.3 7.4 6.5 12.7z"/></svg>';
            iconColor = '#52c41a';
        } else if(icon === 2 || icon === 5){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="48" height="48" fill="#ff4d4f"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm165.4 618.2l-66-.3L512 563.4l-99.4 118.5-66.1.3c-4.4 0-8-3.5-8-8 0-1.9.7-3.7 1.9-5.2l130.1-155L340.5 359a8.32 8.32 0 01-1.9-5.2c0-4.4 3.6-8 8-8l66.1.3L512 464.6l99.4-118.5 66-.3c4.4 0 8 3.5 8 8 0 1.9-.7 3.7-1.9 5.2L553.5 514l130 155c1.2 1.5 1.9 3.3 1.9 5.2 0 4.4-3.6 8-8 8z"/></svg>';
            iconColor = '#ff4d4f';
        } else if(icon === 7){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="48" height="48" fill="#faad14"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm-32 232c0-4.4 3.6-8 8-8h48c4.4 0 8 3.6 8 8v272c0 4.4-3.6 8-8 8h-48c-4.4 0-8-3.6-8-8V296zm32 440a48.01 48.01 0 010-96 48.01 48.01 0 010 96z"/></svg>';
            iconColor = '#faad14';
        }
        
        modal.style.cssText = 'background:#fff;border-radius:8px;width:360px;max-width:90%;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.2);animation:modalIn 0.2s ease;';
        
        var html = '<div style="padding:30px;text-align:center;">';
        if(iconHtml){
            html += '<div style="margin-bottom:16px;">' + iconHtml + '</div>';
        }
        html += '<div style="font-size:14px;color:#606266;line-height:1.6;">' + msg + '</div>';
        html += '</div>';
        html += '<div style="padding:12px 20px;border-top:1px solid #f0f0f0;text-align:center;"><button class="layer-btn-ok" style="padding:8px 30px;border-radius:6px;font-size:14px;cursor:pointer;background:#409EFF;color:#fff;border:1px solid #409EFF;">确定</button></div>';
        
        modal.innerHTML = html;
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        var index = ++loadingIndex;
        overlay.dataset.layerIndex = index;
        
        modal.querySelector('.layer-btn-ok').onclick = function(){
            overlay.remove();
            if(yes) yes(index);
        };
        
        return index;
    }

    function createConfirm(msg, options, yes, cancel){
        if(typeof options === 'function'){
            cancel = yes;
            yes = options;
            options = {};
        }
        options = options || {};
        
        var overlay = createOverlay(false);
        var modal = document.createElement('div');
        modal.className = 'layer-modal';
        modal.style.cssText = 'background:#fff;border-radius:8px;width:380px;max-width:90%;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.2);animation:modalIn 0.2s ease;';
        
        var html = '<div style="padding:24px;text-align:center;">';
        html += '<svg viewBox="0 0 1024 1024" width="48" height="48" fill="#faad14" style="margin-bottom:12px;"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm-32 232c0-4.4 3.6-8 8-8h48c4.4 0 8 3.6 8 8v272c0 4.4-3.6 8-8 8h-48c-4.4 0-8-3.6-8-8V296zm32 440a48.01 48.01 0 010-96 48.01 48.01 0 010 96z"/></svg>';
        html += '<div style="font-size:14px;color:#606266;line-height:1.6;">' + msg + '</div>';
        html += '</div>';
        html += '<div style="padding:12px 20px;border-top:1px solid #f0f0f0;text-align:center;">';
        html += '<button class="layer-btn-cancel" style="padding:8px 24px;border-radius:6px;font-size:14px;cursor:pointer;background:#fff;color:#606266;border:1px solid #dcdfe6;margin-right:12px;">取消</button>';
        html += '<button class="layer-btn-ok" style="padding:8px 24px;border-radius:6px;font-size:14px;cursor:pointer;background:#409EFF;color:#fff;border:1px solid #409EFF;">确定</button>';
        html += '</div>';
        
        modal.innerHTML = html;
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        var index = ++loadingIndex;
        overlay.dataset.layerIndex = index;
        
        modal.querySelector('.layer-btn-ok').onclick = function(){
            overlay.remove();
            if(yes) yes(index);
        };
        
        modal.querySelector('.layer-btn-cancel').onclick = function(){
            overlay.remove();
            if(cancel) cancel(index);
        };
        
        return index;
    }

    function createMsg(msg, type, time){
        type = type || 'info';
        time = time || 2000;
        
        var toast = document.createElement('div');
        toast.className = 'layer-toast layer-toast-' + type;
        
        var bgColor = '#fff';
        var iconHtml = '';
        
        if(type === 1){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="20" height="20" fill="#52c41a"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm193.5 278.6l-210.6 292c-12.7 17.7-39 17.7-51.7 0L318.5 484.9c-3.8-5.3 0-12.7 6.5-12.7h46.9c10.3 0 19.9 5 25.9 13.3l71.2 98.8 157.2-218c6-8.4 15.7-13.3 25.9-13.3H699c6.5 0 10.3 7.4 6.5 12.7z"/></svg>';
        } else if(type === 2){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="20" height="20" fill="#ff4d4f"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm165.4 618.2l-66-.3L512 563.4l-99.4 118.5-66.1.3c-4.4 0-8-3.5-8-8 0-1.9.7-3.7 1.9-5.2l130.1-155L340.5 359a8.32 8.32 0 01-1.9-5.2c0-4.4 3.6-8 8-8l66.1.3L512 464.6l99.4-118.5 66-.3c4.4 0 8 3.5 8 8 0 1.9-.7 3.7-1.9 5.2L553.5 514l130 155c1.2 1.5 1.9 3.3 1.9 5.2 0 4.4-3.6 8-8 8z"/></svg>';
        } else if(type === 7){
            iconHtml = '<svg viewBox="0 0 1024 1024" width="20" height="20" fill="#faad14"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm-32 232c0-4.4 3.6-8 8-8h48c4.4 0 8 3.6 8 8v272c0 4.4-3.6 8-8 8h-48c-4.4 0-8-3.6-8-8V296zm32 440a48.01 48.01 0 010-96 48.01 48.01 0 010 96z"/></svg>';
        } else {
            iconHtml = '<svg viewBox="0 0 1024 1024" width="20" height="20" fill="#409EFF"><path d="M512 64C264.6 64 64 264.6 64 512s200.6 448 448 448 448-200.6 448-448S759.4 64 512 64zm32 664c0 4.4-3.6 8-8 8h-48c-4.4 0-8-3.6-8-8V456c0-4.4 3.6-8 8-8h48c4.4 0 8 3.6 8 8v272zm-32-344a48.01 48.01 0 010-96 48.01 48.01 0 010 96z"/></svg>';
        }
        
        toast.style.cssText = 'position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:' + bgColor + ';padding:12px 20px;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.15);display:flex;align-items:center;gap:10px;z-index:' + getZIndex() + ';animation:toastIn 0.2s ease;';
        toast.innerHTML = iconHtml + '<span style="font-size:14px;color:#303133;">' + msg + '</span>';
        document.body.appendChild(toast);
        
        var index = ++loadingIndex;
        
        setTimeout(function(){
            toast.style.animation = 'toastOut 0.2s ease forwards';
            setTimeout(function(){
                toast.remove();
            }, 200);
        }, time);
        
        return index;
    }

    function createLoading(icon, options){
        options = options || {};
        var shade = options.shade !== false;
        var shadeColor = '#fff';
        var shadeOpacity = 0.1;
        
        if(options.shade && options.shade[0] !== undefined){
            shadeOpacity = options.shade[0];
        }
        if(options.shade && options.shade[1] !== undefined){
            shadeColor = options.shade[1];
        }
        
        var overlay = document.createElement('div');
        overlay.className = 'layer-loading-overlay';
        overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;z-index:' + getZIndex() + ';display:flex;align-items:center;justify-content:center;';
        
        if(shade){
            overlay.style.background = shadeColor === '#fff' ? 'rgba(255,255,255,' + shadeOpacity + ')' : 'rgba(0,0,0,' + shadeOpacity + ')';
        }
        
        var spinner = document.createElement('div');
        spinner.className = 'layer-loading-spinner';
        spinner.style.cssText = 'width:40px;height:40px;border:3px solid #f0f0f0;border-top-color:#409EFF;border-radius:50%;animation:spin 0.8s linear infinite;';
        overlay.appendChild(spinner);
        document.body.appendChild(overlay);
        
        var index = ++loadingIndex;
        loadingElements[index] = overlay;
        
        return index;
    }

    return {
        open: function(options){
            return createModal(options);
        },
        alert: function(msg, options, yes){
            return createAlert(msg, options, yes);
        },
        confirm: function(msg, options, yes, cancel){
            return createConfirm(msg, options, yes, cancel);
        },
        msg: function(msg, options){
            var type = 0;
            var time = 2000;
            if(options && options.icon !== undefined){
                type = options.icon;
            }
            if(options && options.time !== undefined){
                time = options.time;
            }
            return createMsg(msg, type, time);
        },
        load: function(icon, options){
            return createLoading(icon, options);
        },
        close: function(index){
            if(index && loadingElements[index]){
                loadingElements[index].remove();
                delete loadingElements[index];
            } else {
                var overlay = document.querySelector('.layer-overlay:last-child, .layer-loading-overlay:last-child');
                if(overlay) overlay.remove();
            }
        },
        closeAll: function(){
            document.querySelectorAll('.layer-overlay, .layer-loading-overlay, .layer-toast').forEach(function(el){
                el.remove();
            });
            loadingElements = {};
        },
        title: function(title){
            var titleEl = document.querySelector('.layer-title');
            if(titleEl) titleEl.textContent = title;
        },
        style: function(index, options){
            // 兼容方法，暂不实现
        },
        iframe: function(options){
            // iframe 弹窗
            options.content = '<iframe src="' + options.content + '" style="width:100%;height:100%;border:none;"></iframe>';
            return createModal(options);
        },
        tips: function(msg, follow, options){
            // 提示层，简化实现
            return createMsg(msg, 0, 2000);
        }
    };
})();

// 添加动画样式
(function(){
    var style = document.createElement('style');
    style.textContent = '@keyframes modalIn{from{transform:scale(0.95);opacity:0;}to{transform:scale(1);opacity:1;}}@keyframes toastIn{from{opacity:0;transform:translate(-50%,-50%) scale(0.8);}to{opacity:1;transform:translate(-50%,-50%) scale(1);}}@keyframes toastOut{from{opacity:1;transform:translate(-50%,-50%) scale(1);}to{opacity:0;transform:translate(-50%,-50%) scale(0.8);}}@keyframes spin{to{transform:rotate(360deg);}}';
    document.head.appendChild(style);
})();
