<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 云课堂后台配置
 * 分类管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminCourseCategoryAction extends AdministratorAction
{
	/**
	 * 初始化，配置内容标题
	 * @return void
	 */
	public function _initialize()
	{
		// 管理标题项目
		$this->pageTitle['index'] 			= '（点播、直播、班级、套餐、线下课）分类';
		//$this->pageTitle['packageCategory'] = '套餐分类';
		$this->pageTitle['libraryCategory'] = '文库分类';
		$this->pageTitle['teacherCategory'] = '讲师分类';
		$this->pageTitle['schoolCategory']  = '机构分类';

		// 管理分页项目
		if(!OPEN_SCHOOL || (OPEN_SCHOOL && !is_school($this->mid)) ){
			$this->pageTab[] = array('title'=>'（点播、直播、班级、套餐、线下课）分类','tabHash'=>'index','url'=>U('course/AdminCourseCategory/index'));
			//$this->pageTab[] = array('title'=>'套餐分类','tabHash'=>'packageCategory','url'=>U('course/AdminCourseCategory/packageCategory'));
		}
		$this->pageTab[] = array('title'=>'文库分类','tabHash'=>'libraryCategory','url'=>U('course/AdminCourseCategory/libraryCategory'));
		$this->pageTab[] = array('title'=>'讲师分类','tabHash'=>'teacherCategory','url'=>U('course/AdminCourseCategory/teacherCategory'));
		if(OPEN_SCHOOL && !is_school($this->mid)){
			$this->pageTab[] = array('title'=>'机构分类','tabHash'=>'schoolCategory','url'=>U('course/AdminCourseCategory/schoolCategory'));
		}
		parent::_initialize();
	}
	
	//课程(点播、直播、班级、套餐、线下课)分类列表
	public function index(){
		if(!OPEN_SCHOOL || (OPEN_SCHOOL && !is_school($this->mid))){
	        $treeData = model('CategoryTree')->setTable('zy_currency_category')->getNetworkList(0,0,1);
	        $this->displayTree( $treeData, 'zy_currency_category');
		}else{
			// 此处同步$this->pageTab
			$treeData = model('CategoryTree')->setTable('doc_category')->getNetworkList(0,0,1);
	        $this->displayTree( $treeData, 'doc_category', 3);
		}
	}

	//文库分类列表
	public function libraryCategory(){
		$treeData = model('CategoryTree')->setTable('doc_category')->getNetworkList(0,0,1);
		$this->displayTree( $treeData, 'doc_category', 3);
	}

	//讲师分类列表
	public function teacherCategory(){
        $treeData = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList(0,0,1);
        $this->displayTree( $treeData, 'zy_teacher_category', 3);
	}

	//机构分类列表
	public function schoolCategory(){
		$treeData = model('CategoryTree')->setTable('school_category')->getNetworkList(0,0,1);
		$this->displayTree( $treeData, 'school_category', 3);
	}

}