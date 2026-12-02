/**
 * 预览
 * @param obj
 * @param id
 * @returns {boolean}
 */
admin.resourcesPreview = function(id) {
    if (!id) {
        ui.error("请选择需预览的资源");
    }
    ui.box.load(U('course/AdminVideo/resourcesPreview') + '&id=' + id, '资源预览');
    return false;
}
//课时审核
admin.crossVideoSection = function(id, vid, type, ctype) {
    if (type == 1) {
        var ids = admin.getChecked();
        ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    } else {
        ids = id;
    }
    if (ids == '') {
        ui.error("请选择要操作的课时");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/crossVideoSection'), {
                ids: ids,
                vid: vid,
                type: type,
                ctype: ctype
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
/**
 * 操作视频状态
 * @param integer id 视频ID
 * @return void
 */
admin.opervideo = function(id, field, val) {
    if ('undefined' == typeof(id) || !id) id = admin.getChecked();
    if (!id) {
        ui.error('请选择要操作的记录');
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/AdminVideo/opervideo'), {
                id: id,
                field: field,
                val: val
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//添加视频
admin.addVideoLib = function() {
    location.href = U('course/AdminVideo/addVideoLib') + '&tabHash=addVideoLib';
};
//下载cc视频
admin.doVideoDown = function() {
    location.href = U('course/AdminVideo/doVideoDown') + '&tabHash=doVideoDown';
};
//选择cc同步视频模式
admin.cclive_down_opt = function(obj) {
    var down_opt = obj.value;
    if (down_opt == 0) {
        $('#dl_videoid').show();
        $('#dl_videoid_from').hide();
        $('#dl_videoid_to').hide();
        $('#dl_num_per_page').hide();
        $('#dl_page').hide();
    } else if (down_opt == 1) {
        $('#dl_videoid').hide();
        $('#dl_videoid_from').show();
        $('#dl_videoid_to').show();
        $('#dl_num_per_page').show();
        $('#dl_page').show();
    }
}
admin.doVideoDownFun = function() {
    $('#dl_videoid_from').hide();
    $('#dl_videoid_to').hide();
    $('#dl_num_per_page').hide();
    $('#dl_page').hide();
}
/**
 * 同步上传视频
 * @param integer id 视频ID
 * @return void
 */
admin.auditVideo = function(id) {
    if ('undefined' == typeof(id) || !id) id = admin.getChecked();
    if (!id) {
        ui.error('请选择要同步的视频');
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/AdminVideo/verifyVideo'), {
                id: id
            }, function(msg) {
                if (msg.status == 1) {
                    ui.success(msg.info);
                    window.location.href = window.location.href;
                } else {
                    ui.error(msg.info);
                }
            }, 'json');
        }
    });
};
//批量禁用课程列表
admin.delVideoAll = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择课程");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//批量禁用(删除)视频库
admin.delVideoLib = function(type) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要操作的视频");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/delVideoLib'), {
                ids: ids,
                type: type
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
/**
 * 同步讲师上传视频信息
 * @param _id
 * @returns {boolean}
 */
admin.auditTeacherVideo = function(_id) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择你要同步的视频");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('classroom/AdminTeacher/doSysTeacherVideo'), {
                id: id
            }, function(msg) {
                if (msg.status == 1) {
                    ui.success(msg.info);
                    window.location.href = window.location.href;
                } else {
                    ui.error(msg.info);
                }
            }, 'json');
        }
    });
};
//批量操作线下课程列表
admin.delLineClassAll = function(action, type, status) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要操作的课程");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/Admin' + action + '/' + type), {
                ids: ids,
                status: status
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//审核线下课
admin.activeVideo = function(id, action, cross, activity) {
    if (!id) {
        ui.error("请选择要操作的课程");
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/' + action + '/crossVideo'), {
                id: id,
                cross: cross,
                activity: activity
            }, function(txt) {
                if (txt.status == 0) {
                    ui.error(txt.info);
                } else {
                    ui.success(txt.info,{
                        end:function(){
                            window.location.href = window.location.href;
                        }
                    });
                }
            }, 'json');
        }
    });
};
//立即上架、下架
admin.putawayObject = function(id, type, title, uid, status) {
    if (!id) {
        ui.error("请选择要操作的课程");
        return false;
    }
    if (status == 1) {
        var dotype = '上架';
    } else {
        var dotype = '下架';
    }
    var videotype = '课程';
    ui.confirm('确定' + dotype + videotype + '？', {
        yes: function() {
            $.post(U('course/AdminVideo/putaway'), {
                id: id,
                type: type
            }, function(txt) {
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
/**删除套餐课程
 id 套餐课id
 type: Album   Video
 property
 */
admin.delObject = function(id, type, property) {
    if (!type) {
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/Admin' + type + '/del' + type), {
                id: id,
                is_del: property
            }, function(txt) {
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
admin.delAlbums = function(id, type, property) {
    if (!type) {
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/Admin' + type + '/del' + type), {
                id: id,
                is_del: property
            }, function(txt) {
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
///删除课程
admin.delcourse = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择课程");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//批量删除套餐
admin.delAlbumAll = function(action, status) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要操作的套餐");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminAlbum/' + action), {
                ids: ids,
                status: status
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
/** 禁用课程 */
admin.closeObject = function(id, type, property, title, uid) {
    if (!type) {
        return false;
    }
    var dotype = '禁用';
    var videotype = '课程';
    var uid = uid;
    var content = title;
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/Admin' + type + '/close' + type), {
                id: id,
                is_del: property
            }, function(txt) {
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
/** 启用课程 */
admin.openObject = function(id, type, property, title, uid) {
    if (!type) {
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/Admin' + type + '/open' + type), {
                id: id,
                is_del: property
            }, function(txt) {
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
/** 删除 */
admin.delContent = function(id, type, property) {
    if (!type) {
        return false;
    }
    ui.confirm('确定要进行此操作吗？', {
        yes: function() {
            $.post(U('course/Admin' + type + '/delProperty'), {
                id: id,
                property: property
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
//视频批量审核的JS
admin.crossVideos = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要操作的课程");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
// 删除评论回复内容
admin.reviewhuifu = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择删除的内容");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminVideo/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/*删除评论回复*/
admin.commenthuifu = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择要删除的回复");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminAlbum/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/*批量删除评论回复*/
admin.delCommentAll = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要删除的评论");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminAlbum/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//删除点评
admin.delReviewAll = function(action) {
    var ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (ids == '') {
        ui.error("请选择要删除的回复");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('classroom/AdminReview/' + action), {
                ids: ids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};
//提问管理删除
admin.mzdelquest = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择要删除的提问");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminQuestion/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
//处理笔记
admin.mzNoteEdit = function(_id, action) { //,title,type
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    $.post(U('course/AdminNote/' + action), {
        id: id
    }, function(msg) {
        admin.ajaxReload(msg);
    }, 'json');
};
//删除笔记
admin.delNoteEdit = function(_id, action) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    if (id == '') {
        ui.error("请选择要删除的笔记");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('course/AdminNote/' + action), {
                ids: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
/**
 * 删除试题
 * @Author MartinSun<syh@sunyonghong.com>
 * @Date   2017-10-17
 * @param  {[type]} question_id [description]
 * @return {[type]} [description]
 */
admin.deleteQuestion = function(ids) {
    // ids = admin.getChecked();
    ids = ("undefined" == typeof(ids) || ids == '') ? admin.getChecked() : ids;
    if (!ids) {
        ui.error('请选择需要删除的试题');
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U("exams/AdminQuestion/deleteQuestion"), {
                question_id: ids
            }, function(res) {
                res = JSON.parse(res);
                if (res.status == 1) {
                    ui.success(res.data.info);
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    ui.error(res.message);
                    return false;
                }
            });
        }
    });
}
/* 开始 弹出框选择课程 */
/**
 * 选择更多课程
 * @Author   亓官雨树<lucky.max@foxmail.com>
 * @DateTime 2019-04-02
 */
admin.chooseMoreCourse = function(id) {
    var cid = $("#package_levelhidden").val();
    if(!cid || cid == 0){
        ui.error('请先选择分类');
        return false;
    }

    if(document.getElementById("form_mhm_id")){
        var sid = $("#form_mhm_id").val();
        if(!sid || sid == 0 || id != sid){
            ui.error('请先选择机构');
            return false;
        }
    }
    
    var max = ui.box.load(U('course/AdminAlbum/chooseMoreCourse') + '&id=' + id + '&cid=' + cid);
}
/* 关闭弹窗 */
admin.closeMAX = function() {
    ui.box.close()
}
/* 添加已选择的课程（移动到确定框） */
admin.addCourse = function() {
    //添加
    var num = $("#LstB0").val();
    if (num) {
        $("#LstBVisbile0 option").each(function(index, e) {
            if (num.indexOf(e.value) > -1) {
                num.splice(num.indexOf(e.value), 1)
            }
        })
        for (var i = 0; i < num.length; i++) {
            $("#LstBVisbile0").append("<option value=" + num[i] + ">" + $("option[value='"+num[i]+"']").text() + "</option>");
        }
    }
}
/* 取消已选择的课程（移除确定框课程） */
admin.delCourse = function() {
    //删除
    var num = $("#LstBVisbile0").val();
    if (num) {
        $("#LstBVisbile0 option").each(function(index, e) {
            if (num.indexOf($(e).val()) > -1) {
                e.remove()
            }
        })
    }
}
/* 确认选择课程 */
admin.doChoose = function(mhm_id) {
    var ids = '';
    var html = '';
    var videos = [];
    // 已选择的课程
    $("input[name='video[]']").each(function() {
        videos.push($(this).val());
    });
    // 搜索后选择的课程
    $("#LstBVisbile0 option").each(function(i, e) {
        ids += $(this).val() + ',';
    });
    $.ajax({
        type: 'POST',
        url: U('course/AdminAlbum/getVideoList'),
        data: {
            ids: ids,
            mhm_id: mhm_id
        },
        dataType: "json",
        cache: false,
        success: function(data) {
            if (typeof data != 'object') {
                var data = eval('(' + data + ')');
            }
            if (data) {
                $(".course_checkbox:last").remove();
                $.each(data, function(i, n) {
                    if ($.inArray(n.id, videos) == -1) {
                        html += '<div class="course_checkbox"><input type="checkbox" name="video[]" value="' + n.id + '" checked />' + n.video_title + '</div>';
                    }
                });
                html += '<div class="course_checkbox"><a href="javascript:void(0);" class="btn_a" onclick="admin.chooseMoreCourse(' + mhm_id + ');"><span>更多课程</span></a></div>';
            }
            $("#albumlist").append(html);
        }
    });
    ui.box.close();
}
/* 结束 弹出框选择课程 */
/* 开始 checkbox框选择课程 */
/* 结束 checkbox框选择课程 */
admin.disableMount = function(vid, type) {
    var vids = vid ? [vid] : admin.getChecked();
    if (!vids || vids.length == 0) {
        ui.error('请选择要操作的课程');
        return false;
    }
    var type = type || 'Video';
    ui.confirm("确定要禁用分销吗？", {
        yes: function() {
            $.post(U('course/Admin' + type + 'Mount/disableMount'), {
                vids: vids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
admin.enableMount = function(vid, type) {
    var vids = vid ? [vid] : admin.getChecked();
    if (!vids || vids.length == 0) {
        ui.error('请选择要操作的课程');
        return false;
    }
    var type = type || 'Video';
    ui.confirm("确定允许分销吗？", {
        yes: function() {
            $.post(U('course/Admin' + type + 'Mount/enableMount'), {
                vids: vids
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}
admin.deleteSubject = function(vid, zy_video_section_id) {
    ui.confirm("将同时删除课时，确定删除吗？", {
        yes: function() {
            $.post(U('course/AdminClasses/deleteSubject'), {
                vid: vid,
                zy_video_section_id: zy_video_section_id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
}

//移除课程学员 type:课程类型 id:课程id
admin.delCourseUser = function(type , id){
    var id = ("undefined" == typeof(id) || id == '') ? admin.getChecked() : id;
    if( id=='' ){
        ui.error('请选择你要移除的学员');
        return false;
    }
    ui.confirm('确定要移除该学员？', {
        yes: function () {
            $.post( U('course/AdminCourseOrder/delCourseUser'),{id:id,type:type},function(msg){
                if(msg.status==0){
                    ui.error(msg.info);
                }else{
                    ui.success(msg.info);
                    window.location.href = window.location.href;
                }
            },'json');
        }
    });
};