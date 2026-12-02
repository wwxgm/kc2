<?php
$menu = array(
    //后台头部TAB配置
    'admin_channel' => array(
        'index'      => '首页',
        'user'       => '用户',
        'course'     => '课堂',
        'content'    => '运营',
        'finance'    => '财务',
        'statistics' => '统计',
        'mall'       => '商城',
        'school'     => '机构',
        'system'     => '系统',
    ),
    //后台菜单配置
    'admin_menu'    => array(
        'index'      => array(
            '首页' => array(
                '基本信息' => 'admin/Home/statistics',
                '群发消息' => 'admin/Home/message',
                '数据备份' => 'admin/Tool/backup',
                '操作日志' => 'admin/Home/logs',
                '登录日志' => 'admin/LoginRecord/index',
                '在线升级' => 'admin/Upgrade/check',
                '缓存清理' => 'admin/Tool/cleancache',
            ),
        ),
        'system'     => array(
            '系统配置' => array(
                '门户管理'      => 'admin/Config/site',
                '网站SEO管理'   => 'admin/Seo/index',
                '短信接口配置'  => 'admin/Config/sms',
                '微信配置'      => 'admin/Config/weixin',
                '小程序配置'    => 'admin/Config/miniProgram',
                '存储配置'      => 'classroom/AdminConfig/index',
                '直播配置'      => 'live/AdminConfig/baseConfig',
                // '人脸识别'      => 'admin/Config/youtu',
                '人脸识别'      => 'admin/Config/baiduaiface',
                '跑马灯配置'    => 'admin/Config/marquee',
                '通用配置'      => 'admin/Config/sysConfig',
                '客服咨询'      => 'admin/Config/thirdService',
                '个人中心菜单'   => 'admin/Config/userCenterNav',
                '统计配置'       => 'admin/Config/statis',
                '单课时扫码学习' => 'admin/Config/courseQRCode',
                '评论开关管理'   => 'admin/Config/commentSwitch',
                '课程审核开关'   => 'admin/Config/videoVerifySwitch',
                '机构独立app开关' => 'admin/Config/appIndexConfig',
            ),

            '支付管理' => array(
                //'银联配置'        =>  'admin/Config/unionpay',
                '支付宝支付配置' => 'admin/Config/alipay',
                '微信支付配置'  => 'admin/Config/wxpay',
                '通用支付配置'  => 'admin/Config/payConfig',
                '申请退款配置'  => 'admin/Config/refundConfig',
            ),
            '插件管理' => array(
                //'已安装应用列表' => "admin/Apps/index",
                //'未安装应用列表' => "admin/Apps/install",
                '广告位'     => "admin/Addons/admin?pluginid=3",
                '第三方登录' => "admin/Addons/admin?pluginid=4",
            ),
            '接口管理' => array(
                '接口列表' => 'admin/Api/index',
            ),
            '其他配置' => array(
                '注册配置'    => 'admin/Config/register',
                '邮件配置'    => 'admin/Config/email',
                '附件配置'    => 'admin/Config/attach',
                'APP下载地址' => 'admin/Config/appConfig',
                '过滤配置'    => 'admin/Config/audit',
                '地区配置'    => 'admin/Config/area',
                '消息配置'    => 'admin/Config/notify',
                '第三方服务开关'=> 'admin/Config/thirdOpen',
                //'缓存配置'      => 'admin/Home/cacheConfig',
                '权限菜单配置'  => 'admin/Apps/setPermNode',
            ),
        ),
        'statistics' => array(
            "统计管理" => array(
                '访问统计'   => 'admin/Home/visitorCount',
                '用户注册量'  => 'admin/Home/regCount',
                '活跃度统计'  => 'admin/Home/activeCount',
                '课程销售数量' => 'admin/Home/courseSales',
                '课程销售业绩' => 'admin/Home/profit',
                '课程销量对比' => 'admin/Home/orderCount',
                '商品销售数量' => 'admin/Home/goodsCount',
                '商品销售业绩' => 'admin/Home/goodsPrice',
                '新增会员统计'   => 'admin/Home/vipUserCount',
                '学习记录统计' => 'classroom/AdminLearnRecord/index',
            ),
        ),

        'content'    => array(
            '营销卡管理'  => array(
                '线上卡券管理' => 'classroom/AdminOnlineCard/index',
                '实体卡管理'  => 'classroom/AdminEntityCard/index',
                '发放记录'   => 'classroom/AdminUserCard/index',
            ),

            '活动管理'   => array(
                '限时打折' => 'classroom/AdminDiscount/index',
                '秒杀抢购' => 'classroom/AdminSeckill/index',
                '拼团'     => 'classroom/AdminAssemble/index',
                '砍价'     => 'classroom/AdminBargain/index',
            ),
            '会员模式管理' => array(
                '会员等级' => 'classroom/AdminVip/index',
                '会员模式' => 'admin/Config/vipPatternConfig',
            ),
            '积分模式配置' => array(
                '积分规则配置'  => 'mall/AdminGlobalConfig/credit',
                '余额&积分配置' => 'admin/Config/rechargeIntoConfig',
            ),
            '营销配置'   => array(
                '营销数据开关' => 'admin/Config/marketConfig',
                '分成比例配置' => 'admin/Config/divideIntoCourseConfig?tabHash=course',
            ),
            '资讯管理'   => array(
                '资讯管理' => 'news/AdminTopic/index',
            ),
            '内容管理'   => array(
                '单页管理'  => 'admin/Single/index',
                '系统消息'  => 'admin/SystemMessage/index',
                '私信管理'  => 'admin/Content/message',
                '留言管理'  => 'admin/MessageBoard/index',
                '反馈管理'  => 'admin/Suggest/index',
                '验证码管理' => 'admin/Verify/index',
                '附件管理'  => 'admin/Content/attach',
                // '小组管理'        =>    'group/Admin/index',
                //'咨询管理'      =>    'admin/Doubt/index',
                //'公告管理'   => 'admin/Notice/index',
                //'搜索关键字管理' =>  'admin/SearchKeywords/index',
            ),
        ),

        'user'       => array(
            '用户' => array(
                '用户管理'   => 'admin/User/index',
                '用户组管理' => 'admin/UserGroup/index',
                //'部门管理'   => 'admin/UserDepartment/index',
                //'岗位管理'   => 'admin/UserPost/index',
                '讲师管理'   => 'classroom/AdminTeacher/index',
                '讲师等级'   => 'classroom/AdminTeacherVip/index',
                '学时证明'   => 'admin/User/courseCert',
                //'档案管理' => 'admin/User/profileInfo',
            ),
        ),

        'course'     => array(
            '点播课管理' => array(
                '课程管理'   => 'course/AdminVideo/index',
                '课件管理'   => 'course/AdminVideo/videoLib',
                '视频弹题管理' => 'course/AdminVideo/problemQuestionBank',
            ),
            '直播课管理' => array(
                '直播课管理' => 'live/AdminLive/index',
            ),
            '班级课管理' => array(
                '班级课管理' => 'course/AdminClasses/index',
            ),
            '套餐管理'  => array(
                '套餐课程管理' => 'course/AdminAlbum/index',
            ),
            '线下课管理' => array(
                '线下课管理' => 'course/AdminLineClass/index',
            ),
            '考试管理'  => array(
                '分类管理' => 'exams/AdminCategory/subject',
                '考点管理' => 'exams/AdminPoint/index',
                '试题管理' => 'exams/AdminQuestion/index',
                '试卷管理' => 'exams/AdminPaper/index',
                '成绩管理' => 'exams/AdminExamsUser/index',
                '证书管理' => 'exams/AdminExamsCert/index',
            ),
            '内容管理'  => array(
                '问答管理' => 'wenda/AdminWenda/index',
                '笔记管理' => 'course/AdminNote/index',
                '提问管理' => 'course/AdminQuestion/index',
                '点评管理' => 'classroom/AdminReview/index',
                '文库管理' => 'classroom/AdminLibrary/index',
                '分类配置' => 'course/AdminCourseCategory/index',
            ),
        ),

        'finance'    => array(
            '订单与账户'  => array(
                '订单管理' => 'classroom/AdminOrder/index',
                '支付记录' => 'classroom/AdminRecharge/index',
                '提现管理' => 'classroom/AdminWithdraw/index',
                '退款管理' => 'classroom/AdminApplirefund/index',
                '卡号列表' => 'classroom/AdminCard/index',
            ),
            '财务明细管理' => array(
                '余额管理' => 'classroom/AdminLearnc/index',
                '收入管理' => 'classroom/AdminUserSplit/index',
                '分成明细' => 'classroom/AdminSplit/splitVideo',
                '积分管理' => 'mall/AdminGlobal/index',
            ),
        ),

        'mall'       => array(
            '商城管理' => array(
                '商品管理'   => 'mall/AdminGoods/index',
                '订单管理'   => 'mall/AdminGoodsOrder/index',
                //'商品评论管理' => 'mall/AdminGoodsComment/index',
                '收货地址管理' => 'mall/AdminGoodsAddress/index',
                '商品分类配置' => 'mall/AdminGoodsCate/index',
                '物流信息配置' => 'admin/Config/kuaidiConfig',
            ),
        ),
        'school'     => array(
            '课程管理'  => array(
                '点播课管理'  => 'course/AdminVideo/index',
                '课件管理'   => 'course/AdminVideo/videoLib',
                '视频弹题管理' => 'course/AdminVideo/problemQuestionBank',
                '直播课管理'  => 'live/AdminLive/index',
                '班级课管理'  => 'course/AdminClasses/index',
                '套餐管理'   => 'course/AdminAlbum/index',
                '线下课管理'  => 'course/AdminLineClass/index',
            ),
            '用户管理'  => array(
                '用户管理'  => 'admin/User/index',
                '讲师管理'  => 'classroom/AdminTeacher/index',
                '用户组管理' => 'admin/UserGroup/index',
                '学时证明'  => 'admin/User/courseCert',
                //'档案管理' => 'admin/User/profileInfo',
            ),
            '考试管理'  => array(
                '分类管理' => 'exams/AdminCategory/subject',
                '考点管理' => 'exams/AdminPoint/index',
                '试题管理' => 'exams/AdminQuestion/index',
                '试卷管理' => 'exams/AdminPaper/index',
                '成绩管理' => 'exams/AdminExamsUser/index',
                '证书管理' => 'exams/AdminExamsCert/index',
            ),
            // '分销管理' => array(
            //     '点播分销管理'  => 'course/AdminVideoMount/index',
            //     '直播分销管理' => 'live/AdminLiveMount/index',
            //     '班级分销管理'  => 'classroom/AdminAlbumMount/index',
            // ),
            '数据统计'  => array(
                '用户注册量统计' => 'admin/Home/regCount',
                '活跃度统计'   => 'admin/Home/activeCount',
                '课程销售数量'  => 'admin/Home/courseSales',
                '课程销量对比'  => 'admin/Home/orderCount',
                // '会员统计'    => 'admin/Home/vipUserCount',
                '课程销售业绩'  => 'admin/Home/profit',
                '学习记录统计'  => 'classroom/AdminLearnRecord/index',
            ),
            '营销卡管理' => array(
                '线上卡券管理' => 'classroom/AdminOnlineCard/index',
                '实体卡管理'  => 'classroom/AdminEntityCard/index',
                '发放记录'   => 'classroom/AdminUserCard/index',
            ),
            '订单'    => array(
                '订单管理' => 'classroom/AdminOrder/index',
                '分成明细' => 'classroom/AdminSplit/splitVideo',
            ),
            '内容管理'  => array(
                '资讯管理' => 'news/AdminTopic/index',
                '问答管理' => 'wenda/AdminWenda/index',
                '文库管理' => 'classroom/AdminLibrary/index',
                '分类配置' => 'course/AdminCourseCategory/index',
            ),
            '商城管理'  => array(
                '商品管理'   => 'mall/AdminGoods/index',
                '订单管理'   => 'mall/AdminGoodsOrder/index',
                '收货地址管理' => 'mall/AdminGoodsAddress/index',
                '商品分类配置' => 'mall/AdminGoodsCate/index',
            ),
            '我的机构'  => array(
                '机构信息' => 'school/AdminSchool/index',
                '分成比例' => 'school/AdminSchoolDivideIntoConfig/divideIntoCourseConfig',
                '独立域名' => 'school/AdminDomaiName/index',
                '首页配置' => 'school/AdminSchool/footNav',
            ),
        ),
		// 代理机构
        'agent'     => array(
            '课程管理'  => array(
                '点播课管理'  => 'course/AdminVideo/index',
                '直播课管理'  => 'live/AdminLive/index',
                '班级课管理'  => 'course/AdminClasses/index',
                '套餐管理'    => 'course/AdminAlbum/index',
            ),
            '用户管理'  => array(
                '用户管理'  => 'admin/User/index',
            ),
            '数据统计'  => array(
                '用户注册量统计' => 'admin/Home/regCount',
                '课程销售数量'  => 'admin/Home/courseSales',
                '课程销售业绩'  => 'admin/Home/profit',
            ),
            '订单'    => array(
                '订单管理' => 'classroom/AdminOrder/index',
            ),
            '我的机构'  => array(
                '机构信息' => 'school/AdminSchool/index',
                '首页配置' => 'school/AdminSchool/footNav',
            ),
        ),
    ),
);

return $menu;
