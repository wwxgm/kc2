var MY_JS_PATH = SITE_URL + '/apps/' + APPNAME + '/_static/';
//彻底删除用户积分及其关联流水
admin.delUserGreditAFlow = function(ids) {
    var ids = ids ? ids : admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要删除的记录");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('mall/AdminGlobal/delUserGreditAFlow'), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//导入后台公用的JS
document.write(unescape('%3Cscript src="' + MY_JS_PATH + 'js/admin.goods.js"%3E%3C/script%3E'));