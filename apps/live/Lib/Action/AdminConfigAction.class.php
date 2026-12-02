<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台直播管理
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminConfigAction extends AdministratorAction
{
    protected $third_open      = array(); 
    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->third_open  = model('Xdata')->get('admin_Config:thirdOpen');
        $this->pageTitle['baseConfig']    = '基础配置';
        $this->pageTitle['ccConfig']      = 'Eduline大班课配置';
        $this->pageTitle['cc_xbkConfig']  = 'Eduline小班课配置';

        $this->pageTab[] = array('title' => '基础配置', 'tabHash' => 'baseConfig', 'url' => U('live/AdminConfig/baseConfig'));
        $this->pageTab[] = array('title' => 'Eduline配置(大班课+小班课)', 'tabHash' => 'ccConfig', 'url' => U('live/AdminConfig/ccConfig'));
        if( $this->third_open['is_open'] == 1) {
            $this->pageTitle['zshdConfig']    = '展示互动(training)配置';
            $this->pageTitle['tkConfig']      = '拓课云配置';
            $this->pageTitle['whConfig']      = '微吼配置';
            $this->pageTitle['eeo_xbkConfig'] = 'classin配置';

            $this->pageTab[] = array('title' => '展视互动(training)配置', 'tabHash' => 'zshdConfig', 'url' => U('live/AdminConfig/zshdConfig'));
            $this->pageTab[] = array('title' => '展视互动(webcast)配置', 'tabHash' => 'zshdWebcastConfig', 'url' => U('live/AdminConfig/zshdWebcastConfig'));
            $this->pageTab[] = array('title' => '拓课配置', 'tabHash' => 'tkConfig', 'url' => U('live/AdminConfig/tkConfig'));
            $this->pageTab[] = array('title' => '微吼配置', 'tabHash' => 'whConfig', 'url' => U('live/AdminConfig/whConfig'));
            $this->pageTab[] = array('title' => 'eeo配置', 'tabHash' => 'eeo_xbkConfig', 'url' => U('live/AdminConfig/eeo_xbkConfig'));
            $this->pageTab[] = array('title' => '百家云配置(大班课+小班课)', 'tabHash' => 'bjyConfig', 'url' => U('live/AdminConfig/bjyConfig'));
        }
        parent::_initialize();
    }

    //直播配置
    public function baseConfig()
    {
        $_REQUEST['tabHash'] = 'baseConfig';
        $this->pageKeyList   = array(
            'live_opt',
            'is_notify_open',
            'notify_time',
        );
        if( $this->third_open['is_open'] == 1) {
            $this->opt['live_opt'] = array(
                '4' => 'Eduline大班课配置',
                '6' => 'Eduline小班课配置',
                '1' => '展视互动(training)',
                '9' => '展示互动(webcast)',
                '8' => '拓课配置',
                '5' => '微吼直播',
                '7' => 'eeo配置',
                '10' => '百家云大班课配置',
                '11' => '百家云小班课配置',
            );
        } else {
            $this->opt['live_opt'] = array(
                '4' => 'Eduline大班课配置',
                '6' => 'Eduline小班课配置',
                
            );
        }
        
        $this->opt['is_notify_open'] = array(
            '0' => '否',
            '1' => '是',
        );
        $this->displayConfig();
    }

    //展视互动配置
    public function zshdConfig()
    {
        $_REQUEST['tabHash'] = 'zshdConfig';
        $this->pageKeyList   = array(
            'api_key',
            'api_pwd',
            'api_url',
        );
        $this->displayConfig();
    }

    //CCLive配置
    public function ccConfig()
    {
        $_REQUEST['tabHash'] = 'ccConfig';
        $this->pageKeyList   = array(
            'user_id',
            'api_key',
            'api_url',
            'xbk_api_url',
            'xbk_max_users',
        );
        //$this->onsubmit = 'admin.checkCcConfig()';
        $this->displayConfig();
    }

    //微吼配置
    public function whConfig()
    {
        $_REQUEST['tabHash'] = 'whConfig';
        $this->pageKeyList   = array(
            'api_key',
            'secretKey',
            'appSecretKey',
            'api_url',
        );
        $this->displayConfig();
    }

    //拓课配置
    public function eeo_xbkConfig()
    {
        $_REQUEST['tabHash'] = 'eeo_xbkConfig';
        $this->pageKeyList   = array(
            'api_key',
            'api_secret',
            'api_url',
        );
        $this->displayConfig();
    }

    //拓课云配置
    public function tkConfig()
    {
        $_REQUEST['tabHash'] = 'tkConfig';
        $this->pageKeyList   = array(
            'api_key',
            'api_domain',
            'api_url',
        );
        $this->displayConfig();
    }
    // 展示互动 webcast直播配置
    public function zshdWebcastConfig()
    {
        $this->pageTitle['zshdWebcastConfig'] = '展示互动(webcast)配置';
        $_REQUEST['tabHash']                  = 'zshdWebcastConfig';
        $this->pageKeyList                    = array(
            'api_key',
            'api_pwd',
            'api_url',
        );
        $this->displayConfig();
    }

    //百家云配置
    public function bjyConfig()
    {
        $_REQUEST['tabHash'] = 'bjyConfig';
        $this->pageKeyList   = array(
            'partner_id',
            'partner_key',
            'api_url',
            'xbk_max_users',
        );
        $this->onsubmit = 'admin.checkBjyConfig()';
        $this->displayConfig();
    }

}
