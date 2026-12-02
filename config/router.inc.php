<?php
return array(
	/**
	 * 路由的key必须写全称. 比如: 使用'wap/Index/index', 而非'wap'.
	 */
	'router' => array(
		//一级导航
		'classroom/Index/index'		    => 	SITE_URL.'/',//首页
		'admin/Index/index'				=> 	SITE_URL.'/admin1986.html',//后台首页
		'admin/Public/login'			=> 	SITE_URL.'/admin1986/login.html',//后台首页
        'course/Album/index'            =>  SITE_URL.'/album.html',//班级
        'course/Video/index'            =>  SITE_URL.'/course.html',//课程
        'course/Video/qt'            =>  SITE_URL.'/q.html',
        'live/Index/index'              =>  SITE_URL.'/live.html',//直播
        'school/Index/index'            =>  SITE_URL.'/school.html',//机构
        'classroom/Teacher/index'       =>  SITE_URL.'/teacher.html',//讲师
        'mall/Goods/index'   		    =>  SITE_URL.'/mall.html',//积分商城
        'wenda/Index/index'             =>  SITE_URL.'/question.html',//问答
        'exams/Index/index'             =>  SITE_URL.'/exam.html',//考试
        'group/Index/index'             =>  SITE_URL.'/group.html',//小组
        'news/Topic/index'              =>  SITE_URL.'/news.html',//资讯
        'classroom/Library/index'       =>  SITE_URL.'/library.html',//文库
        'course/LineClass/index'        =>  SITE_URL.'/lineclass.html',//线下课
        'classroom/Vip/index' 		    =>  SITE_URL.'/vip.html',//vip
        'classroom/CardReceipt/index'   =>  SITE_URL.'/card_receipt/[tab].html',//卡券领取页

        //登录/注册
        'basic/Passport/login'          =>  SITE_URL.'/login.html',
        'basic/Passport/reg'            =>  SITE_URL.'/register.html',
        'home/Repwd/index'   	        =>  SITE_URL.'/repwd.html',

        //课程详情
        'course/Video/view'             =>  SITE_URL.'/course/[id].html',
        'course/Classes/view'           =>  SITE_URL.'/classes/[id].html',
        'course/Video/watch'            =>  SITE_URL.'/course/watch/[id]_[s_id].html',
        'course/PayVideo/coupon'        =>  SITE_URL.'/course/coupon/[id].html',

        //直播详情
        'live/Index/view'               =>  SITE_URL.'/live/[id].html',
        'live/Index/watch'              =>  SITE_URL.'/live/watch/[id].html',
        'live/Index/live_teacher'       =>  SITE_URL.'/live/teacher/[id].html',
        'live/Index/getLivePlayback'    =>  SITE_URL.'/live/playback/[id]_[type]_[ac].html',

        //线下课详情
        'course/LineClass/view' 	    =>  SITE_URL.'/lineclass/[id].html',

        //考试详情
        'exam/Index/exam'               =>  SITE_URL.'/exams/[id].html',
        'exam/UserExam/exam_info'       =>  SITE_URL.'/exams/report/[exam_id]/[paper_id].html',

        //机构详情
        'school/User/index'  		    =>  SITE_URL.'/school/set_info.html',
        'school/User/setInfo'  		    =>  SITE_URL.'/school/authentication.html',
        'school/User/mount'  		    =>  SITE_URL.'/school/mount.html',
        'school/User/domainName'  	    =>  SITE_URL.'/school/domain_name.html',
        'school/User/finance'  	        =>  SITE_URL.'/school/finance.html',
        'school/User/advertising'  	    =>  SITE_URL.'/school/advertising.html',

        //讲师详情
        'classroom/Teacher/view'        =>  SITE_URL.'/teacher/[id].html',
        'classroom/Teacher/about'       =>  SITE_URL.'/teacher/index/[id].html',
        'classroom/Teacher/course'      =>  SITE_URL.'/teacher/[type]/[id].html',
        'classroom/Teacher/review'      =>  SITE_URL.'/teacher/review/[id].html',
        'classroom/Teacher/follow'      =>  SITE_URL.'/teacher/follow/[id].html',

        //积分商城
        'mall/Goods/view'               =>  SITE_URL.'/mall/[id].html',

        //资讯详情
        'news/Topic/view'               =>  SITE_URL.'/news/[id].html',

        //问答详情
        'wenda/Index/detail'  		    =>  SITE_URL.'/question/[id].html',
        'wenda/Index/index$'  		    =>  SITE_URL.'/question/type/[wdtype].html',
        'wenda/Index/classifywd'        =>  SITE_URL.'/question/[type]/[tpid]/[wdtype].html',
        'wenda/Index/addWenda'  	    =>  SITE_URL.'/question/add.html',

        //管理中心
        'home/User/index'               => SITE_URL.'/my/index.html',
        'home/User/setInfo'             => SITE_URL.'/my/set_up/[tab].html',
        'home/User/authTeacher'         => SITE_URL.'/my/certified_teacher.html',
        'home/Home/course'              => SITE_URL.'/my/course.html',
        'home/Home/live'                => SITE_URL.'/my/live.html',
        'home/Home/album'               => SITE_URL.'/my/album.html',
        'home/Home/classes'             => SITE_URL.'/my/classes.html',
        'home/Home/share'               => SITE_URL.'/my/share.html',
        'home/Home/group'               => SITE_URL.'/my/group.html',
        'home/Home/courseLine'          => SITE_URL.'/my/lineclass.html',
        'home/Home/wenda'               => SITE_URL.'/my/question.html',
        'home/Home/wenti'               => SITE_URL.'/my/put_question.html',
        'home/Home/review'              => SITE_URL.'/my/comment.html',
        'home/Home/note'                => SITE_URL.'/my/note.html',
        'home/Home/follow'              => SITE_URL.'/my/follow.html',
        'home/Home/collect'             => SITE_URL.'/my/collect.html',
        'home/Home/learn'               => SITE_URL.'/my/learn.html',
        'home/Home/teacher_course'      => SITE_URL.'/my/arrange_course.html',
        'home/User/teacherVideo'        => SITE_URL.'/my/upload.html',
        'home/User/uploadVideo'         => SITE_URL.'/my/upload_course.html',
        'home/User/recharge'            => SITE_URL.'/my/recharge.html',
        'home/User/account'             => SITE_URL.'/my/account.html',
        'home/User/credit'    	        => SITE_URL.'/my/credit.html',
        'home/User/spilt'    	        => SITE_URL.'/my/spilt.html',
        'home/User/card'                => SITE_URL.'/my/bank_card.html',
        'home/User/alipay'              => SITE_URL.'/my/alipay.html',
        'home/User/videoCoupon'         => SITE_URL.'/my/card_coupons.html',
        'home/User/discount'            => SITE_URL.'/my/discount.html',
        'home/User/vipCard'             => SITE_URL.'/my/vip_card.html',
        'home/User/rechargeCard'        => SITE_URL.'/my/recharge_card.html',
        'home/User/courseCard'          => SITE_URL.'/my/course_card.html',
        'home/User/exchangeCard'        => SITE_URL.'/my/recardco.html',
        'home/Home/order'               => SITE_URL.'/my/order.html',
        'home/User/address'             => SITE_URL.'/my/address.html',
        'home/Home/exams'    	        => SITE_URL.'/my/exams.html',
        'home/User/teacherDeatil' 	    => SITE_URL.'/my/teacher_info.html',
        'home/User/updateArticle' 	    => SITE_URL.'/my/upload_articles.html',
        'home/User/checkDeatil'	        => SITE_URL.'/my/article_info/[id].html',
        'home/User/updateDetails'	    => SITE_URL.'/my/upload_experience.html',

        //个人首页
        'home/UserShow/index'           => SITE_URL.'/user/index/[uid].html',
        'home/UserShow/course'          => SITE_URL.'/user/course/[uid].html',
        'home/UserShow/live'            => SITE_URL.'/user/live/[uid].html',
        'home/UserShow/group'           => SITE_URL.'/user/group/[uid].html',
        'home/UserShow/question'        => SITE_URL.'/user/question/[uid].html',
        'home/UserShow/wenda'           => SITE_URL.'/user/wenda/[uid].html',
        'home/UserShow/note'            => SITE_URL.'/user/note/[uid].html',
        'home/UserShow/fans'            => SITE_URL.'/user/fans/[uid].html',
        'home/UserShow/follow'          => SITE_URL.'/user/follow/[uid].html',

        //消息
        'basic/Message/index'           => SITE_URL.'/message/index.html',
        'basic/Message/comment'         => SITE_URL.'/message/comment.html',
        'basic/Message/notify'          => SITE_URL.'/message/notify.html',
        'basic/Message/detail'          => SITE_URL.'/message/reply/[id]_[type].html',

        //单页
        'basic/Single/info'             => SITE_URL.'/single/[id].html',
        'basic/Single/indie'            => SITE_URL.'/indie/[ie].html',

        //app下载
        'home/Index/appdownload'        => SITE_URL.'/appdownload.html',

        //第三方登录
        'basic/Widget/displayAddons'    => SITE_URL.'/login_callback/[type]/[addon]/[hook].html',

        //结算页-（点、直、班级、线下）
        'course/PayVideo/index'         => SITE_URL.'/pay/[vst].html',

        //3g版发现
        'classroom/Index/find' 		    => SITE_URL.'/find.html',

        //结算页-购买商品
        'mall/Goods/pay'                => SITE_URL.'/pay/mall_[vst].html',

        //cc视频上传
        'basic/Public/ccUpload'         => SITE_URL.'/cc/upload.html',
        'basic/Public/notify'           => SITE_URL.'/cc/notify.html',

        //结算页-购买考试
        'exams/Index/pay'               => SITE_URL.'/pay/exams_[vst].html',

    )
);