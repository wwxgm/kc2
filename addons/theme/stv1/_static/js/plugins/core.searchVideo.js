/**
 * 查询课程操作Js插件
 * @example
 * 使用demo:<input type="text" name='' value='' onclick="core.searchVideo.init($(this),showVideo)">
 * @author jason <yangjs@yeah.net>	亓官雨树	<lucky.max@foxmail.com> 2019.05.14
 * @version TS3.0
 */
core.searchVideo = {
		/**
		 * 给工厂调用的接口
		 * @param array attrs 配置数组
		 * @return void
		 * @private
		 */
		_init: function(attrs) {
			if(attrs.length == 1) {
				return false;
			}
			if(attrs.length == 6) {
				core.searchVideo.init(attrs[1],attrs[2],attrs[3],attrs[4],attrs[5]);
			} else if(attrs.length == 5) {
				core.searchVideo.init(attrs[1],attrs[2],attrs[3],attrs[4]);
			} else if(attrs.length == 4) {
				core.searchVideo.init(attrs[1],attrs[2],attrs[3]);
			} else if(attrs.length == 3) {
				core.searchVideo.init(attrs[1],attrs[2]);
			} else {
				core.searchVideo.init(attrs[1]);
			}
		},
		/**
		 * 插件初始化
		 * @param object  input 查询对象域
		 * @param integer type 查询类型【1:点播;2:直播;3:班级;】
		 * @param integer max 最大查询人数
		 * @param function callback 回调函数
		 * @param string  typestr 查询类型【点播\直播\班级】
		 * @param integer mhm_id 机构ID
		 * @return void
		 */
		init: function(input, type, max, callback, typestr, mhm_id) {
			this.notvideo 		= '',			// 上次查询的无结果课程
			this.oldvideo 		= '',			// 上次查询的课程名
			this.searchTime 	= 0, 			// 当前搜索记录的次数
			this.input 			= input,		// 查询的对象域
			this.videoserintval = '', 			// 查询课程的轮询
			this.videoList 		= '';			// 课程列表显示对象
			this.max 			= "undefined" == typeof(max) ? 0: max;
			this.typestr 		= "undefined" == typeof(typestr) ? '点播': typestr;
			this.mhm_id 		= "undefined" == typeof(mhm_id) ? 1: mhm_id;
			this.type 			= "undefined" == typeof(type) ? 1: type;
			this.stoploop 		= 0;

			if("undefined" != typeof(callback)) {
				this.callback = callback;
			} else {
				this.callback = '';
			}
			var _this = this;
			// 绑定离开事件
			this.input.blur(function() {
				var hide = function() {
					_this._stopVideo();
					_this._removeVideoList();
				};
				setTimeout(hide, 150);
			});
			// 移除课程列表
			this._removeVideoList();
			// 启动课程查询
			this._startVideo();
		},
		/**
		 * 插入课程数据
		 * @param integer id 课程ID
		 * @param string title 课程名称
		 * @return void
		 */
		insertVideo: function(id, title) {
			if(id == '0') {
				return false;
			}
			var oArgs = M.getEventArgs(this.input[0]);
			if("undefined" == typeof(this.input.prev())) {
				$('<input type="hidden" value="' + oArgs.id + '" name="' + oArgs.name + '" id="search_ids" rel="ids">').insertBefore(this.input);
			} else {
				if(this.input.prev().attr('rel') != 'ids') {
					$('<input type="hidden" value="' + oArgs.id + '" name="' + oArgs.name + '" id="search_ids" rel = "ids">').insertBefore(this.input);
				}
			}
			var idsInput = this.input.prev();
			if(idsInput.prev().attr('rel') != "videolist") {
				$('<ul class="video-list" rel = "videolist" ></ul>').insertBefore(idsInput);
			}
			var dllist = idsInput.prev();
			var ids = idsInput.val();
			var regExp = new RegExp( "^" + id + "$|^" + id + ",|," + id );
			if(ids.match(regExp)) {
				ui.error('此课程已经存在');
				return false;		
			} else {
				var init = 1;
				if(this.max > 0) {
					if(ids != '') {
						var _ids = ids.split(',');
						if(_ids.length >= this.max) {
							ui.error('只能选择'+this.max+'个课程');
							return false;
						}	
						if(_ids.length+1 >= this.max) {
							this.input.blur();
							this.input.hide();
							init = 0;
						}
					} else {
						if(this.max == 1) {
							this.input.blur();
							this.input.hide();
							init = 0;
						}
					}
				}
				var html = '<li><a class="ico-close right" href="javascript:;" onclick ="core.searchVideo.removeVideo('+id+',this)"></a>\
						   <div class="content"><a href="javascript:;">'+title+'</a></div></li>';
				dllist.append(html);	
				if(ids!='' && ids !='0') {
					idsInput.val(ids + "," +id);
				} else {
					idsInput.val(id);
				}
				this.input.val('');
				this.inputReset(1);
				return true;
			}
		}, 
		inputReset:function(init){
			this.oldvideo = '';
			this._stopVideo();
			this._removeVideoList();
			this.stoploop = 0;
			if(init == 1){
				this.init(this.input,this.follow,this.max,this.callback);
			}
		},
		selectVideo:function(){
			var curVideo = this.VideoList.find('.mod-at-list').find('.current');
			if(curVideo.length>0){
				//选人吧
				var id = curVideo.attr('id');
				var title = curVideo.attr('title');
				core.searchVideo.insertVideo(id,title);
			}else{
				return true;
			}
			return true;
		},
		/**
		 * 移除已选中的课程
		 * @param integer id 移除课程ID
		 * @param object obj 事件触发对象
		 * @return void
		 */
		removeVideo: function(id, obj)
		{
			// 获取隐藏表单的值
			var hideInput = null;
			$(obj).parent().parent().parent().find('input').each(function(){
				if($(this).attr('rel') == 'ids'){
					hideInput = $(this);
				}
			});
			// 移除LI
			$(obj).parent().remove();
			// 设置新的表单对象
			if(hideInput == null){
				hideInput = this.input.prev();
			}
			// 获取表单对象值 
			var ids = hideInput.val();
			var arr = ids.split(',');
			var val = new Array();
			for(var i in arr) {
				if(arr[i] != id && arr[i] != '' && "string" == typeof(arr[i])) {
					val.push(arr[i]);
				}
			}
			hideInput.val(val.join(','));
			this.input.show();
			this._removeVideoList();
		},
		_startVideo:function(){
			var _this = this;
			var loopSearchVideo = function(){

				if(_this.stoploop == 1){
					return true;
				}

				var searchVideo = function(searchTime,video){
					$.post(U('widget/SearchVideo/search'),{key:video,type:_this.type,mhm_id:_this.mhm_id},function(msg){
					 	if(searchTime != _this.searchTime){	// 超时了
					 		return false;
					 	}
				 	 	if(msg.status==0 || msg.data == null || msg.data =='' || msg.data.length == 0 ){
				 	 		_this.notvideo = video;
				 	 		_this.VideoList.find('.mod-at-list').html("<div class='mod-at-tips'>没有查找到相关课程</div>");
				 	 		return false;
				 	 	}else{
				 	 		if("function" == typeof(_this.callback)){
				 	 			_this.callback(msg.data);
				 	 			return false;
				 	 		}
				 	 		var data = msg.data;
				 	 		_this.notvideo ='';
				 	 		if(data.length > 0){ //列表
				 	 			var html = '<ul class="at-video-list">';
				 	 			for(var i in data){
				 	 				var current = i==0 ? " class='current'" : '';
				 	 				html +='<li onclick ="core.searchVideo.insertVideo('+data[i].id+',\''+data[i].title+'\')"'
				 	 						+' id ="'+data[i].id+'" title="'+data[i].title+'"'+current+' style="margin:5px;">'
				 	 						+'<div class="content"><a href="javascript:void(0)">'+data[i].title+'</a><span></span></div></li>';
				 	 			}
				 	 			html +='</ul>';
				 	 			_this.VideoList.find('.mod-at-list').html(html);
				 	 			_this.VideoList.find('.mod-at-list').find('li').hover(function(){
									$(this).addClass('hover')	
								},function(){
									$(this).removeClass('hover');
								});
				 	 			//TODO 方向键控制
				 	 			core.plugInit('bindkey',$(_this.VideoList.find('.mod-at-list')),'li','current','core.searchVideo.selectVideo()');
				 	 		}else{	//直接添加
				 	 			core.searchVideo.insertVideo(data.id,data.title);
				 	 			_this._removeVideoList();
				 	 		}
				 	 	}
					},'json'); 
				};

				var video = _this.input.val();

				if(video == ''){  //重建显示下拉框
					_this.oldvideo = '';
					core.searchVideo._createVideolistDiv();
				}else{
					if((_this.notvideo!='' && video.indexOf(_this.notvideo) >= 0) || _this.oldvideo == video){
						//不查找课程了
					}else{
						_this.oldvideo = video;
						_this.searchTime ++;
						core.searchVideo._createVideolistDiv();
						searchVideo(_this.searchTime,video);
					}
				}
			}
			this.videoserintval = setInterval(loopSearchVideo,250);
		},
		_stopVideo:function(){
			this.stoploop = 1;
			if(this.videoserintval != ''){
				//停止轮询查找
				clearInterval(this.videoserintval);
				this.videoserintval='';
			}
			this._removeVideoList();
		},
		_createVideolistDiv:function(){

			if(typeof(this.VideoList)!='string'){
				return false;
			}
			var _this = this;
			var html = "<div class='mod-at-wrap' style='z-index:10000000;position:absolute;' id='message_box'><div class='mod-at'><div class='mod-at-list'>"
        			   +"<div class='mod-at-tips'>请输入查找的"+_this.typestr+"的标题</div>"
            		   +"</div></div></div>";
            this.VideoList = $(html);
            this.VideoList.appendTo('body');
            var _this = this;
           	this._showVideoList();
		},
		_showVideoList:function(){
			var  x = this.input.offset();
			if(this.input[0].style.display == 'none'){
				this.VideoList.css({'left':x.left+'px','top':(x.top+this.input.height()+14)+'px','width':this.input.width()+10+'px','display':'none'});
			}else{
				this.VideoList.css({'left':x.left+'px','top':(x.top+this.input.height()+14)+'px','width':this.input.width()+10+'px','display':'block'});
			}
		},
		_removeVideoList:function(){
			if($('#message_box').length >0 ){
				$('#message_box').remove();
			}

			if(this.videoList.length > 0 && "string" != typeof(this.VideoList)){
				this.VideoList.remove();
			}
			this.VideoList  = '';
		}
	 };