// 中国省份地图 GeoJSON 数据（兼容 echarts-gl 3D渲染）
// 数据来源：阿里云 DataV GeoAtlas
(function(root, factory) {
    if (typeof define === 'function' && define.amd) {
        define(['exports', 'echarts'], factory);
    } else if (typeof exports === 'object' && typeof exports.nodeName !== 'string') {
        factory(exports, require('echarts'));
    } else {
        factory({}, root.echarts);
    }
}(this, function(exports, echarts) {
    if (!echarts) {
        console.error('ECharts is not Loaded');
        return;
    }
    if (!echarts.registerMap) {
        console.error('ECharts Map is not loaded');
        return;
    }

    // 通过 fetch 加载 JSON 文件
    fetch('assets/bigdata/js/china-geo.json')
        .then(function(response) { return response.json(); })
        .then(function(geoJson) {
            echarts.registerMap('china', geoJson);
            // 触发自定义事件通知地图数据已加载
            window.dispatchEvent(new CustomEvent('chinaGeoLoaded'));
        })
        .catch(function(err) {
            console.error('Failed to load china-geo.json:', err);
        });
}));
