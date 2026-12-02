<?php
/**
 * 验证码函数
 */

/**
 * 验证码图片内容
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-04-12
 * @param    string    $id     验证码ID标识
 * @param    array     $config 验证码配置
 * @return   \Eduline\Response
 */
function captcha($id = "", $config = [])
{
    $captcha = new \Eduline\Captcha($config);
    return $captcha->entry($id);
}

/**
 * 获取验证码显示地址
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-04-12
 * @param    string    $id     验证码ID标识
 * @param    array     $config 验证码配置
 * @return   string
 */
function captcha_src($id = "", $config = [])
{
    return U("basic/Captcha/index", ['id' => $id, 'config' => $config]);
}

/**
 * 获取验证码html图片嵌套代码
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-04-12
 * @param    string    $id     验证码ID标识
 * @param    array     $config 验证码配置
 * @return   string
 */
function captcha_img($id = "", $config = [])
{
    return '<img src="' . captcha_src($id, $config) . '" alt="captcha" />';
}

/**
 * 检验验证码是否正确
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-04-12
 * @param    string|integer $value 验证码值
 * @param    string            $id     验证码ID标识
 * @param    array             $config 验证码配置
 * @return   boolean
 */
function captcha_check($value, $id = "", $config = [])
{
    $captcha = new \Eduline\Captcha($config);
    return $captcha->check($value, $id);
}
