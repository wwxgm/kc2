/** 删除单个问题 */
admin.delWenda = function(_id, action, uid, wd_description, ctime) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择删除的问答");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('wenda/AdminWenda/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/** 批量删除 */
admin.delWendaAll = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择删除的问答");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('wenda/AdminWenda/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/** 删除问答回复 */
admin.delWendahuifu = function(_id, action, uid, description, ctime) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择删除的回复");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('wenda/AdminWenda/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/** 批量删除问答回复 */
admin.delWendafuihuAll = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择删除的回复");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('wenda/AdminWenda/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}