//添加直播课堂
admin.addLive = function(teacher_id) {
    var school_id = $('#form_mhm_id option:selected').val();
    var tid       = $('#form_teacher_id option:selected').val();
    if(tid){
        teacher_id = tid;
    }
    if (school_id != 0) {
        $.ajax({
            type: 'POST',
            url: U('course/AdminVideo/findSchoolTeacher'),
            data: {
                mhm_id: school_id,
                teacher_id: teacher_id
            },
            dataType: "json",
            cache: false,
            success: function(data) {
                $('#dl_teacher_id').html(data.info).show();
            }
        });
    } else {
        $('#dl_teacher_id').hide();
    }
}
admin.choiceSchool = function(obj) {
    var school_id = obj.value;
    if (school_id != 0) {
        $.ajax({
            type: 'POST',
            url: U('course/AdminVideo/findSchoolTeacher'),
            data: {
                mhm_id: school_id
            },
            dataType: "json",
            cache: false,
            success: function(data) {
                $('#dl_teacher_id').html(data.info).show();
            }
        });
    } else {
        $('#dl_teacher_id').hide();
    }
}
//检查添加直播课堂表单提交
admin.checkLive = function(form) {
    if (form.video_title.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播课堂名称不能为空');
        return false;
    }
    if ($('.mzTopLevel option:selected').val() <= 0) {
        ui.error('请选择直播课堂分类');
        return false;
    }
    if (form.mhm_id.value.replace(/^ +| +$/g, '') == '') {
        ui.error('请选择机构');
        return false;
    }
    if (form.cover.value.replace(/^ +| +$/g, '') == '') {
        ui.error('请上传直播课堂封面');
        return false;
    }
    if (form.video_intro.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播课堂信息不能为空');
        return false;
    }
    if (form.t_price.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播课堂价格不能为空');
        return false;
    }
    if (isNaN(form.t_price.value)) {
        ui.error('直播课堂价格必须为数字');
        return false;
    }
    if (form.listingtime.value.replace(/^ +| +$/g, '') == '') {
        ui.error('上架时间不能为空');
        return false;
    }
    if (form.uctime.value.replace(/^ +| +$/g, '') == '') {
        ui.error('下架时间不能为空');
        return false;
    }
    return true;
};
/**
 *
 * @param id
 * @returns {boolean}
 * 直播操作
 */
admin.doaction = function(id, action, type, status) {
    if ("undefined" == typeof(id) || id == '') id = admin.getChecked();
    if (id == '') {
        ui.error('请选择要操作的直播');
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('live/AdminLive/doaction' + action), {
                id: id,
                type: type,
                status: status
            }, function(obj) {
                admin.ajaxReloads(obj);
            }, 'json');
        }
    });
};
admin.jump = function(type, id) {
    window.location.href = U('live/AdminLive/add' + type + 'LiveRoom') + "&id=" + id;
};
/**
 * 处理ajax返回数据之后的刷新操作
 */
admin.ajaxReloads = function(obj) {
    if (obj.status == 1) {
        ui.success(obj.info, 3);
        window.location.reload();
    } else {
        ui.error(obj.info, 3);
    }
};
//检查排课提交
admin.checkCourse = function(form) {
    if (form.shool_id.value.replace(/^ +| +$/g, '') == '') {
        ui.error('机构名称不能为空');
        return false;
    }
    if (form.con_num.value.replace(/^ +| +$/g, '') == '') {
        ui.error('请输入并发量');
        return false;
    }
    if (form.beginTime.value.replace(/^ +| +$/g, '') == '') {
        ui.error('请输入开始时间');
        return false;
    }
    if (form.school_id.value.replace(/^ +| +$/g, '') == '') {
        ui.error('请输入结束时间');
        return false;
    }
};
//处理排课
admin.mzArcourse = function(_id, action, title, type) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('live/ArrangeCourse/' + action), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
/**
 * 展视互动
 * ————————————————————————————
 */
/**
 * 光慧
 * ————————————————————————————
 */
/**
 * CC
 * ————————————————————————————
 */
//检查CC添加直播间表单提交
admin.addCcLiveRoom = function(form) {
    if (form.subject.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播课时名称不能为空');
        return false;
    }
    if (form.speaker_id.value.replace(/^ +| +$/g, '') == '') {
        ui.error('演讲人不能为空');
        return false;
    }
    if (form.startDate.value.replace(/^ +| +$/g, '') == '') {
        ui.error('开始时间不能为空');
        return false;
    }
    if (form.invalidDate.value.replace(/^ +| +$/g, '') == '') {
        ui.error('结束时间不能为空');
        return false;
    }
    if (form.maxNum.value.replace(/^ +| +$/g, '') == '') {
        ui.error('最大并发不能为空');
        return false;
    }
    if (form.uiMode.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播模版不能为空');
        return false;
    }
    if (form.teacherToken.value.replace(/^ +| +$/g, '') == '') {
        ui.error('老师口令不能为空');
        return false;
    }
    if (isNaN(form.assistantToken.value)) {
        ui.error('助教口令不能为空');
        return false;
    }
    if (form.studentToken.value.replace(/^ +| +$/g, '') == '') {
        ui.error('学生口令不能为空');
        return false;
    }
    if (form.description.value.replace(/^ +| +$/g, '') == '') {
        ui.error('直播课时信息不能为空');
        return false;
    }
    return true;
};
//cc开启推流  只有视频的可以开启
admin.uiMode = function(obj) {
    var uiMode = obj.value;
    if (uiMode == 1) {
        $('#dl_webJoin').show();
    } else {
        $('#dl_webJoin').hide();
    }
}
admin.checkLoadCC = function() {
    $('#dl_webJoin').hide();
}
//处理折扣
admin.mzPrice = function(_id, action, title, type) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    $.post(U('live/AdminConPrice/' + action), {
        id: id
    }, function(msg) {
        admin.ajaxReload(msg);
    }, 'json');
};
////处理折扣
admin.delPrice = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("折扣不能为空");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            if (_id) {
                $.post(U('live/AdminConPrice/' + action), {
                    id: id
                }, function(msg) {
                    admin.ajaxReload(msg);
                }, 'json');
            } else {
                $.post(U('live/AdminConPrice/' + action), {
                    ids: id
                }, function(msg) {
                    admin.ajaxReload(msg);
                }, 'json');
            }
        }
    });
}
//直播课审核
admin.crossVideo = function(id, cross, title, uid) {
    if (!id) {
        ui.error("请选择要操作的课程");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/crossVideo'), {
                id: id,
                cross: cross
            }, function(txt) {
                if (txt.status == 0) {
                    ui.error(txt.info);
                } else {
                    ui.success(txt.info, {
                        end: function() {
                            window.location.href = window.location.href;
                        }
                    });
                }
            }, 'json');
        }
    });
};

//审核直播课
admin.activeVideo = function(id,action,cross,activity){
    if(!id){
        ui.error("请选择要审核的课程");
        return false;
    }

    ui.confirm("确定要进行此操作吗？", {
        yes: function () {
            $.post(U('course/'+action+'/crossVideo'), {id: id, cross: cross, activity:activity}, function (txt) {
                if (txt.status == 0) {
                    ui.error(txt.info);
                } else {
                    ui.success(txt.info);
                    window.location.href = window.location.href;
                }
            }, 'json');
        }
    });
};

//发布回放
admin.doactionPlayback = function(id,type){
    if(type == 'close'){
        var info = "关闭";
    } else {
        var info = "发布";
    }
    if(!id){
        ui.error("请选择要"+info+"回放的课时");
        return false;
    }


    ui.confirm("确定要"+info+"该课时的回放吗？", {
        yes: function () {
            $.post(U('live/AdminLive/doactionPlayback'), {id: id,type:type}, function (txt) {
                if (txt.status == 0) {
                    ui.error(txt.info);
                } else {
                    ui.success(txt.info);
                    setTimeout(window.location.href = window.location.href,2000);
                }
            }, 'json');
        }
    });
};

//手动发布回放
admin.addTreeCategory = function(id)
{
  if(typeof id === "undefined") {
    return false;
  }

  ui.box.load(U('live/AdminLive/addLesson')+'&id='+id, "发布回放");
  return false;
};

//提交验证
admin.SubmitCheck = function(OPEN_SCHOOL, isAdmin, cc_max_user_num){
    
    if ( '' == $("input[name='video_title']").val() ) {
        ui.error('请输入直播课堂名称');
        return false;
    }

    if ( '0' == $("#dl_live_cate select").val() ) {
        ui.error('请选择分类');
        return false;
    }

    if(OPEN_SCHOOL){
        if ( '0' == $("#form_mhm_id").val() ) {
            ui.error('请选择机构');
            return false;
        }
    }

    if ( '' == $("input[name='cover']").val() ) {
        ui.error('请上传直播课堂封面');
        return false;
    }

    var intro = $("[name='video_intro']").val();
    if ( '' == intro || typeof(intro) == 'undefined' ) {
        ui.error('请输入直播简介');
        return false;
    }

    var maxNums = $("#form_maxmannums").val();
    var isNum = /^[0-9]*$/;
    if ( '' == maxNums ){
        ui.error('最大并发量不能为空');
        return false;
    } else if( !isNum.test(maxNums) ){
        ui.error('最大并发量格式错误');
        return false;
    } else if( cc_max_user_num && maxNums > cc_max_user_num){
        ui.error('最大并发量不能大于'+cc_max_user_num);
        return false;
    }

    var isPrice = /^[0-9.]*$/;
    var v_Price = $("#form_v_price").val();
    var t_Price = $("#form_t_price").val();
    if ( '' == v_Price ){
        ui.error('市场价格不能为空');
        return false;
    } else if( !isPrice.test(v_Price) ){
        ui.error('市场价格必须为数字');
        return false;
    }
    if ( '' == t_Price ){
        ui.error('销售价格不能为空');
        return false;
    } else if( !isPrice.test(t_Price) ){
        ui.error('销售价格必须为数字');
        return false;
    }

    var listingtime = $("#form_listingtime").val();
    if ( '' == listingtime ) {
        ui.error('上架时间不能为空');
        return false;
    }

    var uctime = $("#form_uctime").val();
    if ( '' == uctime ) {
        ui.error('下架时间不能为空');
        return false;
    }
    var start = new Date(listingtime.replace("-", "/").replace("-", "/"));
    var end   = new Date(uctime.replace("-", "/").replace("-", "/"));
    if(end<start){
        ui.error('下架时间不能小于上架时间');
        return false;   
    }

    if(isAdmin){
        var order_num = $("#form_video_order_count_mark").val();
        var view_num  = $("#form_view_nums_mark").val();
        if( !isNum.test(order_num) ){
            ui.error('学习人数必须为正整数');
            return false;
        }
        if( !isNum.test(view_num) ){
            ui.error('浏览人数必须为正整数');
            return false;
        }
        if( parseInt(order_num) > parseInt(view_num) ){
            ui.error('学习人数不能大于浏览人数');
            return false;   
        }
    }

};


// 百家云小班课系统配置提交验证
admin.checkBjyConfig = function(){
    var xbk_max = $("input[name='xbk_max_users']").val();
    if(xbk_max > 12){
        ui.error('小班课最大支持人数不能大于12人');
        return false;
    }else if(xbk_max == ''){
        ui.error('小班课最大支持人数不能为空');
        return false;
    }
}

/** 删除直播评论 */
admin.delContent = function(id) {
    if (!id) {
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('live/AdminLive/delProperty'), {
                id: id,
            }, function(txt) {
                if (txt.status == 0) {
                    ui.error(txt.info);
                } else {
                    ui.success(txt.info, {
                        end: function() {
                            window.location.href = window.location.href
                        }
                    });
                }
            }, 'json');
        }
    });
};

// 删除直播评论回复内容
admin.reviewhuifu = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择删除的内容");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('live/AdminLive/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}


admin.disableMount = function(vid,type){
    var vids = vid ? [vid] : admin.getChecked();
    if(!vids || vids.length == 0){
        ui.error('请选择要操作的课程');
        return false;
    }
    var type = type || 'Video';
    ui.confirm("确定要禁用分销吗？", {
        yes: function() {
            $.post(U('live/Admin'+type+'Mount/disableMount'), {
                vids: vids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}

admin.enableMount = function(vid,type){
    var vids = vid ? [vid] : admin.getChecked();
    if(!vids || vids.length == 0){
        ui.error('请选择要操作的课程');
        return false;
    }
    var type = type || 'Video';
    ui.confirm("确定允许分销吗？", {
        yes: function() {
            $.post(U('live/Admin'+type+'Mount/enableMount'), {
                vids: vids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
