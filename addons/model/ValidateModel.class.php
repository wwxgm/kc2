<?php

namespace Model;

/**
 * 数据验证模型
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-07-20
 */
class ValidateModel
{
    /**
     * 静态调用
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-20
     * @param    [type]                         $method [description]
     * @param    [type]                         $args   [description]
     * @return   [type]                                 [description]
     */
    public static function __callStatic($method, $args)
    {
        if (strtolower(substr($method, 0, 2)) == 'is') {
            preg_match('/is(.*)/i', $method, $match);
            $type = parse_name($match[1]);
            return self::is($type, $args[0]);
        } elseif (strtolower(substr($method, 0, 3)) == 'get') {
            preg_match('/get(.*)/i', $method, $match);
            $type = parse_name($match[1]);
            return self::getRegExp($type);
        } else {
            return new self();
            // preg_match('/get(.*)/i', $method, $match);
            //    $function = parse_name($match[1]);
            // if (is_callable('self::' . $function)) {
            //        return self::$function($args[0]);
            //    }
        }
    }

    /**
     * 验证入口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-20
     * @param    [type]                         $phone [description]
     * @return   [type]                                [description]
     */
    public static function is($type, $value)
    {
        $type = lcfirst($type);
        switch ($type) {
            case 'phone':
                // 获取手机正则
                $result = self::regex($value, self::get('phone'));
                break;
            case 'require':
                // 必须
                $result = !empty($value) || '0' == $value;
                break;
            case 'accepted':
                // 接受
                $result = in_array($value, ['1', 'on', 'yes']);
                break;
            case 'date':
                // 是否是一个有效日期
                $result = false !== strtotime($value);
                break;
            case 'alpha':
                // 只允许字母
                $result = self::regex($value, self::get('alpha'));
                break;
            case 'alphaNum':
                // 只允许字母和数字
                $result = self::regex($value, self::get('alphaNum'));
                break;
            case 'alphaDash':
                // 只允许字母、数字和下划线 破折号
                $result = self::regex($value, self::get('alphaDash'));
                break;
            case 'chs':
                // 只允许汉字
                $result = self::regex($value, self::get('chs'));
                break;
            case 'chsAlpha':
                // 只允许汉字、字母
                $result = self::regex($value, self::get('chsAlpha'));
                break;
            case 'chsAlphaNum':
                // 只允许汉字、字母和数字
                $result = self::regex($value, self::get('chsAlphaNum'));
                break;
            case 'chsDash':
                // 只允许汉字、字母、数字和下划线_及破折号-
                $result = self::regex($value, self::get('chsDash'));
                break;
            case 'activeUrl':
                // 是否为有效的网址
                $result = checkdnsrr($value);
                break;
            case 'ip':
                // 是否为IP地址
                $result = self::filter($value, [FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_IPV6]);
                break;
            case 'url':
                // 是否为一个URL地址
                $result = self::filter($value, FILTER_VALIDATE_URL);
                break;
            case 'float':
                // 是否为float
                $result = self::filter($value, FILTER_VALIDATE_FLOAT);
                break;
            case 'number':
                $result = is_numeric($value);
                break;
            case 'integer':
                // 是否为整型
                $result = self::filter($value, FILTER_VALIDATE_INT);
                break;
            case 'email':
                // 是否为邮箱地址
                $result = self::filter($value, FILTER_VALIDATE_EMAIL);
                break;
            case 'boolean':
                // 是否为布尔值
                $result = in_array($value, [true, false, 0, 1, '0', '1'], true);
                break;
            case 'array':
                // 是否为数组
                $result = is_array($value);
                break;
            default:
                $result = true;
                break;
        }

        return $result;
    }

    /**
     * 简化获取正则表达式
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-20
     * @param    [type]                         $type [description]
     * @return   [type]                               [description]
     */
    public static function get($type)
    {
        return self::getRegExp($type);
    }

    /**
     * 获取正则表达式
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-20
     * @param    [type]                         $type [description]
     * @return   [type]                               [description]
     */
    public static function getRegExp($type)
    {
        $type = lcfirst($type);
        switch ($type) {
            case 'phone':
                // 获取手机正则
                $config = model('Xdata')->get('admin_Config:sysConfig');
                if (!$config || !$config['phone']) {
                    $result = '/^1[3|4|5|6|7|8|9][0-9]\d{8}$/';
                } else {
                    $result = $config['phone'];
                }
                break;
            case 'alpha':
                // 只允许字母
                $result = '/^[A-Za-z]+$/';
                break;
            case 'alphaNum':
                // 只允许字母和数字
                $result = '/^[A-Za-z0-9]+$/';
                break;
            case 'alphaDash':
                // 只允许字母、数字和下划线 破折号
                $result = '/^[A-Za-z0-9\-\_]+$/';
                break;
            case 'chs':
                // 只允许汉字
                $result = '/^[\x{4e00}-\x{9fa5}]+$/u';
                break;
            case 'chsAlpha':
                // 只允许汉字、字母
                $result = '/^[\x{4e00}-\x{9fa5}a-zA-Z]+$/u';
                break;
            case 'chsAlphaNum':
                // 只允许汉字、字母和数字
                $result = '/^[\x{4e00}-\x{9fa5}a-zA-Z0-9]+$/u';
                break;
            case 'chsDash':
                // 只允许汉字、字母、数字和下划线_及破折号-
                $result = '/^[\x{4e00}-\x{9fa5}a-zA-Z0-9\_\-]+$/u';
                break;
            case 'activeUrl':
                // 是否为有效的网址
                $result = checkdnsrr($value);
                break;
            case 'ip':
                // 是否为IP地址
                $result = '/^((?:(?:25[0-5]|2[0-4]\d|((1\d{2})|([1-9]?\d)))\.){3}(?:25[0-5]|2[0-4]\d|((1\d{2})|([1 -9]?\d))))$/';
                break;
            case 'url':
                // 是否为一个URL地址
                $result = '/\b(?:(?:https?|ftp):\/\/|www\.)[-a-z0-9+&@#\/%?=~_|!:,.;]*[-a-z0-9+&@#\/%=~_|]/i';
                break;
            case 'number':
                $result = '/\d+/';
                break;
            case 'email':
                // 是否为邮箱地址
                $result = '/([\w\-\.]+\@[\w\-\.]+\.[\w\-\.]+)/'; // /^\w+((-\w+)|(\.\w+))*\@[A-Za-z0-9]+((\.|-)[A-Za-z0-9]+)*\.[A-Za-z0-9]+$/
                break;
        }

        return $result;
    }

    /**
     * 正则方式验证
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-20
     * @param    string                         $value [description]
     */
    public static function regex($value, $rule)
    {
        return 1 === preg_match($rule, (string) $value);
    }

    /**
     * 使用filter_var方式验证
     * @access protected
     * @param mixed     $value  字段值
     * @param mixed     $rule  验证规则
     * @return bool
     */
    public static function filter($value, $rule)
    {
        if (is_string($rule) && strpos($rule, ',')) {
            list($rule, $param) = explode(',', $rule);
        } elseif (is_array($rule)) {
            $param = isset($rule[1]) ? $rule[1] : null;
            $rule  = $rule[0];
        } else {
            $param = null;
        }
        return false !== filter_var($value, is_int($rule) ? $rule : filter_id($rule), $param);
    }

}
