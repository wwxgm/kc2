var MY_JS_PATH = SITE_URL + '/apps/' + APPNAME + '/_static/';
//处理所有笔记
admin.delNoteAllEdit = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择删除的笔记");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminNote/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//处理评论
admin.mzNotecomment = function(_id, action, title, type) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error('请选择要' + title + '的' + type);
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/AdminNote/' + action), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json')
        }
    });
};
//处理提问
admin.mzQuestionEdit = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择删除的提问");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminQuestion/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//提交验证
admin.SubmitCheck = function(OPEN_SCHOOL){


    if ( '0' == $("#dl_album_category select").val() ) { //.last()
        ui.error('请选择套餐分类');
        return false;
    }
    if ( '0' == $("#dl_myAdminLevelhidden select").val() ) {
        ui.error('请选择套餐分类');
        return false;
    }

    if ( '' == $("input[name='album_title']").val() ) {
        ui.error('请输入套餐名称');
        return false;
    }

    if(OPEN_SCHOOL){
        if ( '0' == $("#form_mhm_id").val() ) {
            ui.error('请选择机构');
            return false;
        }
    }

    var intro = $("[name='album_intro']").val();
    if ( '' == intro || typeof(intro) == 'undefined' ) {
        ui.error('请输入套餐简介');
        return false;
    }

    var video_num = $("input[name='video[]']:checked").length;
    if ( '0' == video_num ) {
        ui.error('请选择课程');
        return false;
    }

    if ( '' == $("input[name='cover']").val() ) {
        ui.error('还没有上传封面');
        return false;
    }
}
//导入后台公用的JS
document.write(unescape('%3Cscript src="' + MY_JS_PATH + 'js/admin.video.js"%3E%3C/script%3E'));
document.write(unescape('%3Cscript src="' + MY_JS_PATH + 'js/admin.teacher.js"%3E%3C/script%3E'));