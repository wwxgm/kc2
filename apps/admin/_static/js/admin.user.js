// 添加用户验证信息
admin.addUserSubmitCheck = function(form) {
    if (getLength(form.password.value) < 1) {
        ui.error('密码不能为空');
        return false;
    }
    if (!admin.checkUser(form)) {
        return false;
    }
    // if ($('input[name="user_group[]"]:checked').length < 1) {
    //     ui.error('请选择用户组');
    //     return false;
    // }
    return true;
};
// 检验用户基本信息
admin.checkUser = function(form) {
    if (getLength(form.uname.value) < 1) {
        ui.error('昵称不能为空');
        return false;
    }
    return true;
};
// 禁用用户
admin.delUser = function(id) {
    if ("undefined" == typeof(id) || id == '') id = admin.getChecked();
    if (id == '') {
        ui.error('请选择要禁用的用户');
        return false;
    }
    var dodel = '禁用';
    $.post(U('basic/Message/doPost'), {
        to: id,
        dodel: dodel,
        content: "111"
    }, function(msg) {}, 'json');
    ui.confirm('确定要禁用选中用户？', {
        yes: function() {
            $.post(U('admin/User/doDeleteUser'), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
admin.del1User = function(id) {
    if ("undefined" == typeof(id) || id == '') id = admin.getChecked();
    if (id == '') {
        ui.error('请选择要删除的用户');
        return false;
    }
    var dodel = '删除';
    $.post(U('basic/Message/doPost'), {
        to: id,
        dodel: dodel,
        content: "111"
    }, function(msg) {}, 'json');
    ui.confirm('确定要删除选中用户？', {
        yes: function() {
            $.post(U('admin/User/doDeleteUser'), {
                id: id,del:1
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
// 彻底删除用户
admin.trueDelUser = function(id) {
    var id = admin.getChecked();
    id = ("undefined" == typeof(id) || id == '') ? admin.getChecked() : id;
    if (id == '') {
        ui.error('请选择要删除的用户');
        return false;
    }
    ui.confirm('确定要彻底删除选中用户？删除后数据无法恢复', {
        yes: function() {
            $.post(U('admin/User/doTrueDeleteUser'), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
// 恢复用户
admin.rebackUser = function(id) {
    if ("undefined" == typeof(id) || id == '') id = admin.getChecked();
    if (id == '') {
        ui.error('请选择要恢复的用户');
        return false;
    }
    ui.confirm('确定要恢复选中用户？', {
        yes: function() {
            $.post(U('admin/User/doRebackUser'), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//转移用户组
admin.changeUserGroup = function() {
    var id = admin.getChecked();
    if (id == '') {
        ui.error('请选择用户');
        return false;
    }
    var url = U('admin/User/moveGroup') + '&uid=' + id;
    //ui.tbox("load('"+url+"','转移用户组')");
    ui.box.load(url, '转移用户组');
};
//导出用户
admin.exportUser = function() {
    var id = admin.getChecked();
    if (id == '') {
        ui.error('请选择用户');
        return false;
    }
    location.href = U('admin/User/exportUser') + '&uid=' + id;
};
admin.domoveUsergroup = function() {
    var ids = new Array();
    $.each($('#movegroup input:checked'), function(i, n) {
        if ($(n).val() != '0' && $(n).val() != '') {
            ids.push($(n).val());
        }
    });
    if (ids.length < 1) {
        ui.error('请选择用户组');
        return false;
    }
    ids = ids.join(',');
    var uid = $('#uid').val();
    $.post(U('admin/User/domoveUsergroup'), {
        uid: uid,
        user_group_id: ids
    }, function(msg) {
        admin.ajaxReload(msg);
    }, 'json');
};

//处理学习记录
admin.mzLearnEdit = function(_id, action, title, type) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error('请选择要' + title + '的' + type);
        return false;
    }
    ui.confirm('确定要' + title + '选中的' + type + '？', {
        yes: function() {
            $.post(U('course/AdminVideo/' + action), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};