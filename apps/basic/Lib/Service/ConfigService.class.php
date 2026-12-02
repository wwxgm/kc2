<?php
namespace App\basic\Lib\Service;

use Eduline\Service;

/**
 * api接口-系统配置
 */
class configService extends Service
{

    /**
     * 初始化检测方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    protected function _initialize()
    {
        // 加密算法验证
        $ctime = hexdec($this->hextime);
        // 收到请求的时间不能大于60s
        if (time() - 60 > $ctime) {
            $this->exitResponse(['error_code' => 401], 0, '口令已经失效', 401);
        }
        // 转为小写
        $_token = strtolower(md5($ctime . $this->hextime));
        if (strtolower($this->token != $_token)) {
            $this->exitResponse(['error_code' => 401], 0, '口令非法', 401);
        }
    }

    /**
     * 获取API下载地址
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @param    boolean                        $init [description]
     * @return   [type]                               [description]
     */
    public function getAppVersion($init = false)
    {
        $down_url_android = model('Xdata')->getconfig('download_url', 'appConfig');
        $down_url_ios     = model('Xdata')->getconfig('download_url_ios', 'appConfig');
        if ($down_url_android) {
            preg_match('/version=([^&]+)/', $down_url_android, $data);
            $version           = $data[1] ?: '';
            $return['android'] = [
                'down_url' => $down_url_android,
                'version'  => $version,
            ];
        }

        if ($down_url_ios) {
            preg_match('/version=([^&]+)/', $down_url_ios, $data);
            $version       = $data[1] ?: '';
            $return['ios'] = [
                'down_url' => $down_url_ios,
                'version'  => $version,
            ];
        }
        return $init ? $return : $this->parseToData($return, 1, '获取成功', 200);
    }

    /**
     * 支付开关配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function paySwitch()
    {
        $payConfig     = model('Xdata')->get("admin_Config:payConfig");
        $config['pay'] = $payConfig['pay'];

        return $this->parseToData($config, 1, '获取成功', 200);
    }

    /**
     * 获取人脸识别应用场景
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-13
     * @return   [type]                         [description]
     */
    public function getFaceScene()
    {
        $baiduaiface = model("Xdata")->get("admin_Config:baiduaiface");
        if (!$baiduaiface || $baiduaiface['is_open'] != 1) {
            return $this->parseToData(['is_open' => 0, 'open_scene' => []], 1, '获取成功', 200);
        }
        $config = model('Xdata')->get('admin_Config:facescene') ?: [];
        if ($config) {
            if (isset($config['login_force_verify']) && $config['login_force_verify'] == 1) {
                $config['scene'][] = 'login_force_verify';
            }

            $config = $config['scene'];
        }

        return $this->parseToData(['is_open' => 1, 'open_scene' => array_values($config)], 1, '获取成功', 200);
    }

    /**
     * 获取人脸识别是否开启
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-01-08
     * @return   [type]                         [description]
     */
    public function getFaceStatus()
    {
        $baiduaiface = model("Xdata")->get("admin_Config:baiduaiface");
        if (!$baiduaiface || $baiduaiface['is_open'] != 1) {
            return $this->parseToData(['is_open' => 0], 1, '获取成功', 200);
        }

        return $this->parseToData(['is_open' => 1], 1, '获取成功', 200);
    }

    /**
     * 获取视频加密key
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-03-01
     * @return   [type]                         [description]
     */
    /**
    public function getVideoKey()
    {
        $key = C('QINIU_TS_KEY');
        if (!$key) {
            // 写入默认的加密key
            $config                 = include CONF_PATH . '/config.inc.php';
            $config['QINIU_TS_KEY'] = $key = 'eduline201701010';
            file_put_contents(CONF_PATH . '/config.inc.php', ("<?php \r\n return " . var_export($config, true) . "; \r\n ?>"));
        }

        return $this->parseToData(['video_key' => $key], 1, '获取成功', 200);
    }
    **/

    /**
     * 获取数据加密key
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-17
     * @param    boolean                        $init [description]
     * @return   [type]                               [description]
     */
    public function getMcryptKey($init = false)
    {
        $key        = C('SECURE_CODE');
        $key_length = strlen($key);
        if ($key_length < 16) {
            $key = str_pad($key, 16, "0", STR_PAD_LEFT);
        } elseif ($key_length > 16) {
            $key = substr($key, 0, 16);
        }

        return $init ? ['mcrypt_key' => $key] : $this->parseToData(['mcrypt_key' => $key], 1, '获取成功', 200);
    }

    /**
     * 应用初始化
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-17
     * @return   [type]                         [description]
     */
    public function initApp()
    {
        $responseData = [
            'appVersion' => $this->getAppVersion(true),
            'mcryptKey'  => $this->getMcryptKey(true),
        ];

        return $this->parseToData($responseData,1,'获取成功',200);
    }

    /**
     * 营销数据开关
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-01-08
     * @return   [type]                         [description]
     */
    public function getMarketStatus()
    {
        $marketConf = model("Xdata")->get("admin_Config:marketConfig");
        if ($marketConf && $marketConf['order_switch'] == 1) {
            return $this->parseToData(['order_switch' => 1], 1, '获取成功', 200);
        }

        return $this->parseToData(['order_switch' => 0], 1, '获取成功', 200);
    }


    /**
     * 免费课程是否需要登录开关配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function freeCourseLoginSwitch()
    {
        $login_config = model('Xdata')->get('admin_Config:sysConfig')['free_course_opt'];

        return $this->parseToData(['free_course_opt'=>$login_config], 1, '获取成功', 200);
    }

    /**
     * 获取地区
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function getArea()
    {
        $area_mod  = model('CategoryTree')->setTable('area');
        $data      = [];
        if(!isset($this->data['area_id']) || $this->area_id == -1){
            $list      = $area_mod->getAllCategory(array('pid' => 0), 0);
            $aliasList = M('area')->where('(title like "%市辖区%" or title like "县%" or title LIKE "区%" or title LIKE "市%") AND (area_id % 100 = 0)')->field('area_id,pid')->select();
            $aliasList = array_column($aliasList, 'pid', 'area_id');
            
            foreach ($list as $v) {
                $v['area_id'] = $v['id'];
                $where        = in_array($v['id'], $aliasList) ? array('area_id' => $v['id']) : array('pid' => $v['id']);
                $v['letter']  = getFirstLetter($v['title']);
                $child        = $area_mod->getAllCategory($where);
                foreach ($child as $k => $c) {
                    $v['child'][] = [
                        'area_id' => $c['id'],
                        'title'   => $c['title'],
                        'letter'  => getFirstLetter($c['title']),
                    ];
                }
                unset($v['pid'], $v['id']);
                array_push($data, $v);
            }
        }else{
            $list      = $area_mod->getAllCategory(array('pid' => $this->area_id), 0);
            foreach ($list as $v) {
                $v['area_id'] = $v['id'];
                $v['letter']  = getFirstLetter($v['title']);
                unset($v['pid'], $v['id']);
                array_push($data, $v);
            }
        }
        unset($list);
        
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * app首页配置
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2019-09-25
     * @return   [type]                         [description]
     */
    public function getIndexConfig()
    {
        $config = model("Xdata")->get("admin_Config:appIndexConfig")['show_type'];

        return $this->parseToData(['show_config'=>$config ?: '0'], 1, '获取成功', 200);
    }

}
