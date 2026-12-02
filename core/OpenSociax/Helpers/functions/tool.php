<?php
/**工具类函数*/

/**
 * 过滤非法html标签
 * @param $text
 * @return string 没有html标签的string
 */
function t($text)
{
    //过滤标签
    $text = nl2br($text);
    $text = strip_tags(stripslashes(htmlspecialchars_decode($text)), ""); //real_strip_tags($text);
    $text = addslashes($text);
    return trim($text);
    // return addslashes($text);
}

/**
 * h函数用于过滤不安全的html标签，输出安全的html
 * @param string $text 待过滤的字符串
 * @param string $type 保留的标签格式
 * @return string 处理后内容
 */
function h($text, $type = 'html')
{
    // 无标签格式
    $text_tags = '';
    //只保留链接
    $link_tags = '<a>';
    //只保留图片
    $image_tags = '<img>';
    //只存在字体样式
    $font_tags = '<i><b><u><s><em><strong><font><big><small><sup><sub><bdo><h1><h2><h3><h4><h5><h6>';
    //标题摘要基本格式
    $base_tags = $font_tags . '<p><br><hr><a><img><map><area><pre><code><q><blockquote><acronym><cite><ins><del><center><strike>';
    //兼容Form格式
    $form_tags = $base_tags . '<form><input><textarea><button><select><optgroup><option><label><fieldset><legend>';
    //内容等允许HTML的格式
    $html_tags = $base_tags . '<audio><video><meta><ul><ol><li><dl><dd><dt><table><caption><td><th><tr><thead><tbody><tfoot><col><colgroup><div><span><object><embed><param>';
    //专题等全HTML格式
    $all_tags = $form_tags . $html_tags . '<!DOCTYPE><html><head><title><body><base><basefont><script><noscript><applet><object><param><style><frame><frameset><noframes><iframe>';
    //过滤标签
    $text = real_strip_tags($text, ${$type . '_tags'});
    // 过滤攻击代码
    if ($type != 'all') {
        // 过滤危险的属性，如：过滤on事件lang js
        while (preg_match('/(<[^><]+)(ondblclick|onclick|onload|onerror|unload|onmouseover|onmouseup|onmouseout|onmousedown|onkeydown|onkeypress|onkeyup|onblur|onchange|onfocus|action|background|codebase|dynsrc|lowsrc)([^><]*)/i', $text, $mat)) {
            $text = str_ireplace($mat[0], $mat[1] . $mat[3], $text);
        }
        while (preg_match('/(<[^><]+)(window\.|javascript:|js:|about:|file:|document\.|vbs:|cookie)([^><]*)/i', $text, $mat)) {
            $text = str_ireplace($mat[0], $mat[1] . $mat[3], $text);
        }
    }

    return $text;
}

function real_strip_tags($str, $allowable_tags = "")
{
    $str = html_entity_decode($str, ENT_QUOTES, 'UTF-8');
    return strip_tags($str, $allowable_tags);
}

/**
 * 取一个二维数组中的每个数组的固定的键知道的值来形成一个新的一维数组
 * @param $pArray 一个二维数组
 * @param $pKey 数组的键的名称
 * @return 返回新的一维数组
 */
function getSubByKey($pArray, $pKey = "", $pCondition = "")
{
    $result = array();
    if (is_array($pArray)) {
        foreach ($pArray as $temp_array) {
            if (is_object($temp_array)) {
                $temp_array = (array) $temp_array;
            }
            if (("" != $pCondition && $temp_array[$pCondition[0]] == $pCondition[1]) || "" == $pCondition) {
                $result[] = ("" == $pKey) ? $temp_array : isset($temp_array[$pKey]) ? $temp_array[$pKey] : "";
            }
        }
        return $result;
    } else {
        return false;
    }
}

/**
 * 获取客户端IP地址
 * 在本地测试可能取到的是127.0.0.1 所以可能有小报错,请关闭报错即可!
 */
function get_client_ip($type = 0)
{
    $type      = $type ? 1 : 0;
    static $ip = null;
    if ($ip !== null) {
        return $ip[$type];
    }

    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $pos = array_search('unknown', $arr);
        if (false !== $pos) {
            unset($arr[$pos]);
        }

        $ip = trim($arr[0]);
    } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    // IP地址合法验证
    $long = sprintf("%u", ip2long($ip));
    $ip   = $long ? array($ip, $long) : array('127.0.0.1', 0);
    return $ip[$type];
}

//获得访客真实ip
function getIp()
{
    if (!empty($_SERVER['REMOTE_ADDR']) && !preg_match("/^(10|172\.16|192\.168)\./i", $_SERVER['REMOTE_ADDR'])) {
        return $_SERVER['REMOTE_ADDR'];
    }
    if (!empty($_SERVER["HTTP_CLIENT_IP"])) {
        $ip = $_SERVER["HTTP_CLIENT_IP"];
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        //获取代理ip
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    if ($ip) {
        $ips = array_unshift($ips, $ip);
    }

    $count = count($ips);
    for ($i = 0; $i < $count; $i++) {
        if (!preg_match("/^(10|172\.16|192\.168)\./i", $ips[$i])) {
            //排除局域网ip
            $ip = $ips[$i];
            break;
        }
    }
    return $ip;
}

/**
 * 获取用户浏览器型号。新加浏览器，修改代码，增加特征字符串.把IE加到12.0 可以使用5-10年了.
 */
function getBrowser()
{
    $br = $_SERVER['HTTP_USER_AGENT'];
    if (!empty($br)) {
        if (strpos($br, 'Maxthon')) {
            $browser = 'Maxthon';
        } elseif (strpos($br, 'MSIE 12.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 11.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 10.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 9.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 8.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 7.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'MSIE 6.0')) {
            $browser = 'Internet Explorer';
        } elseif (strpos($br, 'NetCaptor')) {
            $browser = 'NetCaptor';
        } elseif (strpos($br, 'Netscape')) {
            $browser = 'Netscape';
        } elseif (strpos($br, 'Lynx')) {
            $browser = 'Lynx';
        } elseif (strpos($br, 'OPR')) {
            $browser = 'Opera';
        } elseif (strpos($br, 'Chrome')) {
            $browser = 'Google Chrome';
        } elseif (strpos($br, 'Firefox')) {
            $browser = 'Mozilla Firefox';
        } elseif (strpos($br, 'Safari')) {
            $browser = 'Safari';
        } elseif (strpos($br, 'iphone') || strpos($br, 'ipod')) {
            $browser = 'iphone';
        } elseif (strpos($br, 'ipad')) {
            $browser = 'iphone';
        } elseif (strpos($br, 'android')) {
            $browser = 'android';
        } else {
            $browser = 'other';
        }
        return $browser;
    } else {
        return false;
    }
}

//获得访客浏览器版本型号
function getBrowserVer()
{
    if (empty($_SERVER['HTTP_USER_AGENT'])) {
        //当浏览器没有发送访问者的信息的时候
        return 'other';
    }
    $agent = $_SERVER['HTTP_USER_AGENT'];
    if (preg_match('/MSIE\s(\d+)\..*/i', $agent, $regs)) {
        return explode(' ', explode(';', $regs[0])[0])[1];
    } elseif (preg_match('/FireFox\/(\d+)\..*/i', $agent, $regs)) {
        return explode('/', $regs[0])[1];
    } elseif (preg_match('/OPR[\s|\/](\d+)\..*/i', $agent, $regs)) {
        return explode('/', $regs[0])[1];
    } elseif (preg_match('/Chrome\/(\d+)\..*/i', $agent, $regs)) {
        return explode('/', explode(' ', $regs[0])[0])[1];
    } elseif ((strpos($agent, 'Chrome') == false) && preg_match($agent, $regs)) {
        return explode('/', $regs[0])[1];
    } elseif (preg_match('/AppleWebKit\/(\d+)\..*/i', $agent, $regs)) {
        return explode(' ', explode('/', $regs[0])[1])[0];
    } else {
        return 'unknow';
    }

}

//获得访客浏览器语言
function getBrowserLang()
{
    if (!empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
        $lang = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        $lang = substr($lang, 0, 5);
        if (preg_match("/zh-cn/i", $lang)) {
            $lang = "简体中文";
        } elseif (preg_match("/zh/i", $lang)) {
            $lang = "繁体中文";
        } else {
            $lang = "English";
        }
        return $lang;
    } else {
        return false;
    }
}

//获取访客操作系统  升级版
function getOs()
{
    $Agent = $_SERVER['HTTP_USER_AGENT'];

    if (!empty($Agent)) {
        if (@eregi('win', $Agent) && strpos($Agent, '95')) {
            $os = 'Windows 95';
        } elseif (@eregi('win 9x', $Agent) && strpos($Agent, '4.90')) {
            $os = 'Windows ME';
        } elseif (@eregi('win', $Agent) && @eregi('98', $Agent)) {
            $os = 'Windows 98';
        } elseif (@eregi('win', $Agent) && @eregi('nt 5.0', $Agent)) {
            $os = 'Windows 2000';
        } elseif (@eregi('win', $Agent) && @eregi('nt 6.0', $Agent)) {
            $os = 'Windows Vista';
        } elseif (@eregi('win', $Agent) && @eregi('nt 10', $Agent)) {
            $os = 'Windows 10';
        } elseif (@eregi('win', $Agent) && @eregi('nt 8', $Agent)) {
            $os = 'Windows 8';
        } elseif (@eregi('win', $Agent) && @eregi('nt 6', $Agent)) {
            $os = 'Windows 7';
        } elseif (@eregi('win', $Agent) && @eregi('nt 5', $Agent)) {
            $os = 'Windows XP';
        } elseif (@eregi('win', $Agent) && @eregi('nt', $Agent)) {
            $os = 'Windows NT';
        } elseif (@eregi('win', $Agent) && ereg('32', $Agent)) {
            $os = 'Windows 32';
        } elseif (@eregi('Linux; Android', $Agent)) {
            $os = 'Android';
        } elseif (@eregi('Macintosh;', $Agent)) {
            $os = 'Mac OS';
        } elseif (@eregi('iPhone;', $Agent) && @eregi('Mac OS', $Agent)) {
            $os = 'iPhone OS';
        } elseif (@eregi('iPad;', $Agent) && @eregi('Mac OS', $Agent)) {
            $os = 'iPad OS';
        } elseif (@eregi('linux', $Agent)) {
            $os = 'Linux';
        } elseif (@eregi('unix', $Agent)) {
            $os = 'Unix';
        } else if (@eregi('sun', $Agent) && @eregi('os', $Agent)) {
            $os = 'SunOS';
        } elseif (@eregi('ibm', $Agent) && @eregi('os', $Agent)) {
            $os = 'IBM OS/2';
        } elseif (@eregi('Mac', $Agent) && @eregi('PC', $Agent)) {
            $os = 'Macintosh';
        } elseif (@eregi('PowerPC', $Agent)) {
            $os = 'PowerPC';
        } elseif (@eregi('AIX', $Agent)) {
            $os = 'AIX';
        } elseif (@eregi('HPUX', $Agent)) {
            $os = 'HPUX';
        } elseif (@eregi('NetBSD', $Agent)) {
            $os = 'NetBSD';
        } elseif (@eregi('BSD', $Agent)) {
            $os = 'BSD';
        } elseif (ereg('OSF1', $Agent)) {
            $os = 'OSF1';
        } elseif (ereg('IRIX', $Agent)) {
            $os = 'IRIX';
        } elseif (@eregi('FreeBSD', $Agent)) {
            $os = 'FreeBSD';
        } elseif ($Agent == '') {
            $os = 'other';
        } else {
            $os = '未知';
        }
    } else {
        $os = false;
    }
    return $os;
}

/*
 * 根据ip获得访客所在地地名 暂时精度不准 定位到省  采用马云粑粑的版本即可
 * @param string $ip 填写ip地址 不填则使用本类方法 默认空
 * @param string $type 返回类型 string 为字符 array 为数组 默认为string
 * @param int $n 返回字符长度 1为 市(区) 2为 省级 市(区) 3为 国家 省级 市(区) 默认为3
 */
function getRegion($ip = '')
{
    return '';
    // if (empty($ip)) {
    //     $ip = getIp();
    // }
    // $res = json_decode(file_get_contents('http://ip.taobao.com/service/getIpInfo.php?ip=' . $ip), true);
    // if ($res['code'] == 0) {
    //     return $res['data']['country'] . " " . $res['data']['region'] . " " . $res['data']['city'];
    // } else {
    //     return false;
    // }
}

//加密函数
function jiami($txt)
{
    $key = C('SECURE_CODE');

    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-=_";
    $nh    = rand(0, 64);
    $ch    = $chars[$nh];
    $mdKey = md5($key . $ch);
    $mdKey = substr($mdKey, $nh % 8, $nh % 8 + 7);
    $txt   = base64_encode($txt);
    $tmp   = '';
    $i     = 0;
    $j     = 0;
    $k     = 0;
    for ($i = 0; $i < strlen($txt); $i++) {
        $k = $k == strlen($mdKey) ? 0 : $k;
        $j = ($nh + strpos($chars, $txt[$i]) + ord($mdKey[$k++])) % 64;
        $tmp .= $chars[$j];
    }
    return $ch . $tmp;
}

//解密函数
function jiemi($txt)
{
    $key = C('SECURE_CODE');

    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-=_";
    $ch    = $txt[0];
    $nh    = strpos($chars, $ch);
    $mdKey = md5($key . $ch);
    $mdKey = substr($mdKey, $nh % 8, $nh % 8 + 7);
    $txt   = substr($txt, 1);
    $tmp   = '';
    $i     = 0;
    $j     = 0;
    $k     = 0;
    for ($i = 0; $i < strlen($txt); $i++) {
        $k = $k == strlen($mdKey) ? 0 : $k;
        $j = strpos($chars, $txt[$i]) - $nh - ord($mdKey[$k++]);
        while ($j < 0) {
            $j += 64;
        }

        $tmp .= $chars[$j];
    }
    return base64_decode($tmp);
}

/**
 * 针对后台
 * 通过参数对链接进行跳转
 * @param integer $link 链接地址（跳转地址）
 * @param boolean $target 是否新开窗口
 * @param string $color a链接颜色
 * @param string $style a链接颜色
 * @param string $bak_text 未查到$text时所用的备用名称
 * @param string $text 文本
 * @return string 解析空间地址HTML
 *
 */
function getQuickLink($link, $text, $bak_text,$color = '#3b5999', $style)
{
    if (!$text) {
        $color = '#FF0000';
        $text  = $bak_text;
        $a_link = "<a href='javascript:;' style='color:{$color}; {$style}' target='_blank'>{$text}</a>";
    } else {
        $a_link = "<a href='{$link}' style='color:{$color}; {$style}' target='_blank'>{$text}</a>";
    }
    return $a_link;
}

/**
 * 获取字符串的长度
 *
 * 计算时, 汉字或全角字符占1个长度, 英文字符占0.5个长度
 *
 * @param string $str
 * @param boolean $filter 是否过滤html标签
 * @return int 字符串的长度
 */
function get_str_length($str, $filter = false)
{
    if ($filter) {
        $str = html_entity_decode($str, ENT_QUOTES, 'UTF-8');
        $str = strip_tags($str);
    }
    return (strlen($str) + mb_strlen($str, 'UTF8')) / 4;
}

// 获取字串首字母
function getFirstLetter($s0)
{
    $firstchar_ord = ord(strtoupper($s0{0}));
    if ($firstchar_ord >= 65 and $firstchar_ord <= 91) {
        return strtoupper($s0{0});
    }

    if ($firstchar_ord >= 48 and $firstchar_ord <= 57) {
        return '#';
    }

    $s   = iconv("UTF-8", "gb2312", $s0);
    $asc = ord($s{0}) * 256 + ord($s{1}) - 65536;
    if ($asc >= -20319 and $asc <= -20284) {
        return "A";
    }

    if ($asc >= -20283 and $asc <= -19776) {
        return "B";
    }

    if ($asc >= -19775 and $asc <= -19219) {
        return "C";
    }

    if ($asc >= -19218 and $asc <= -18711) {
        return "D";
    }

    if ($asc >= -18710 and $asc <= -18527) {
        return "E";
    }

    if ($asc >= -18526 and $asc <= -18240) {
        return "F";
    }

    if ($asc >= -18239 and $asc <= -17923) {
        return "G";
    }

    if ($asc >= -17922 and $asc <= -17418) {
        return "H";
    }

    if ($asc >= -17417 and $asc <= -16475) {
        return "J";
    }

    if ($asc >= -16474 and $asc <= -16213) {
        return "K";
    }

    if ($asc >= -16212 and $asc <= -15641) {
        return "L";
    }

    if ($asc >= -15640 and $asc <= -15166) {
        return "M";
    }

    if ($asc >= -15165 and $asc <= -14923) {
        return "N";
    }

    if ($asc >= -14922 and $asc <= -14915) {
        return "O";
    }

    if ($asc >= -14914 and $asc <= -14631) {
        return "P";
    }

    if ($asc >= -14630 and $asc <= -14150) {
        return "Q";
    }

    if ($asc >= -14149 and $asc <= -14091) {
        return "R";
    }

    if ($asc >= -14090 and $asc <= -13319) {
        return "S";
    }

    if ($asc >= -13318 and $asc <= -12839) {
        return "T";
    }

    if ($asc >= -12838 and $asc <= -12557) {
        return "W";
    }

    if ($asc >= -12556 and $asc <= -11848) {
        return "X";
    }

    if ($asc >= -11847 and $asc <= -11056) {
        return "Y";
    }

    if ($asc >= -11055 and $asc <= -10247) {
        return "Z";
    }

    return '#';
}

/**
 * +----------------------------------------------------------
 * 字符串截取，支持中文和其它编码
 * +----------------------------------------------------------
 * @static
 * @access public
 * +----------------------------------------------------------
 * @param string $str 需要转换的字符串
 * @param string $length 截取长度
 * @param string $charset 编码格式
 * @param string $suffix 截断显示字符
 * +----------------------------------------------------------
 * @return string
+----------------------------------------------------------
 */
function mStr($str, $length, $charset = "utf-8", $suffix = true)
{
    return msubstr($str, 0, $length, $charset, $suffix);
}

/**
 * +----------------------------------------------------------
 * 字符串截取，支持中文和其它编码
 * +----------------------------------------------------------
 * @static
 * @access public
 * +----------------------------------------------------------
 * @param string $str 需要转换的字符串
 * @param string $start 开始位置
 * @param string $length 截取长度0
 * @param string $charset 编码格式
 * @param string $suffix 截断显示字符
 * +----------------------------------------------------------
 * @return string
+----------------------------------------------------------
 */
function msubstr($str, $start = 0, $length, $charset = "utf-8", $suffix = true)
{
    if (function_exists("mb_substr")) {
        $slice = mb_substr($str, $start, $length, $charset);
    } elseif (function_exists('iconv_substr')) {
        $slice = iconv_substr($str, $start, $length, $charset);
    } else {
        $re['utf-8']  = "/[\x01-\x7f]|[\xc2-\xdf][\x80-\xbf]|[\xe0-\xef][\x80-\xbf]{2}|[\xf0-\xff][\x80-\xbf]{3}/";
        $re['gb2312'] = "/[\x01-\x7f]|[\xb0-\xf7][\xa0-\xfe]/";
        $re['gbk']    = "/[\x01-\x7f]|[\x81-\xfe][\x40-\xfe]/";
        $re['big5']   = "/[\x01-\x7f]|[\x81-\xfe]([\x40-\x7e]|\xa1-\xfe])/";
        preg_match_all($re[$charset], $str, $match);
        $slice = join("", array_slice($match[0], $start, $length));
    }
    if ($suffix && $str != $slice) {
        return $slice . "...";
    }

    return $slice;
}

/**
 * 友好的时间显示
 *
 * @param int $sTime 待显示的时间
 * @param string $type 类型. normal | mohu | full | ymd | other
 * @param string $alt 已失效
 * @return string
 */
function friendlyDate($sTime, $type = 'normal', $alt = 'false')
{
    if (!$sTime) {
        return '';
    }

    //sTime=源时间，cTime=当前时间，dTime=时间差
    $cTime = time();
    $dTime = $cTime - $sTime;
    $dDay  = intval(date("z", $cTime)) - intval(date("z", $sTime));
    //$dDay     =   intval($dTime/3600/24);
    $dYear = intval(date("Y", $cTime)) - intval(date("Y", $sTime));
    //normal：n秒前，n分钟前，n小时前，日期
    if ($type == 'normal') {
        if ($dTime < 60) {
            if ($dTime < 10) {
                return '刚刚'; //by yangjs
            } else {
                return intval(floor($dTime / 10) * 10) . "秒前";
            }
        } elseif ($dTime < 3600) {
            return intval($dTime / 60) . "分钟前";
            //今天的数据.年份相同.日期相同.
        } elseif ($dYear == 0 && $dDay == 0) {
            //return intval($dTime/3600)."小时前";
            return '今天' . date('H:i', $sTime);
        } elseif ($dYear == 0) {
            return date("m月d日 H:i", $sTime);
        } else {
            return date("Y-m-d H:i", $sTime);
        }
    } elseif ($type == 'mohu') {
        if ($dTime < 60) {
            return $dTime . "秒前";
        } elseif ($dTime < 3600) {
            return intval($dTime / 60) . "分钟前";
        } elseif ($dTime >= 3600 && $dDay == 0) {
            return intval($dTime / 3600) . "小时前";
        } elseif ($dDay > 0 && $dDay <= 7) {
            return intval($dDay) . "天前";
        } elseif ($dDay > 7 && $dDay <= 30) {
            return intval($dDay / 7) . '周前';
        } elseif ($dDay > 30) {
            return intval($dDay / 30) . '个月前';
        }
        //full: Y-m-d , H:i:s
    } elseif ($type == 'full') {
        return date("Y-m-d , H:i:s", $sTime);
    } elseif ($type == 'ymd') {
        return date("Y-m-d", $sTime);
    } else {
        if ($dTime < 60) {
            return $dTime . "秒前";
        } elseif ($dTime < 3600) {
            return intval($dTime / 60) . "分钟前";
        } elseif ($dTime >= 3600 && $dDay == 0) {
            return intval($dTime / 3600) . "小时前";
        } elseif ($dYear == 0) {
            return date("Y-m-d H:i:s", $sTime);
        } else {
            return date("Y-m-d H:i:s", $sTime);
        }
    }
}

/**
 * 检查是否是以手机浏览器进入(IN_MOBILE)
 * iPad上浏览pc的内容尺寸较小，默认也为3g版
 *old
 */
function isMobile()
{
    $mobile                    = array();
    static $mobilebrowser_list = 'Mobile|iPhone|iPad|Android|WAP|NetFront|JAVA|OperasMini|UCWEB|WindowssCE|Symbian|Series|webOS|SonyEricsson|Sony|BlackBerry|Cellphone|dopod|Nokia|samsung|PalmSource|Xphone|Xda|Smartphone|PIEPlus|MEIZU|MIDP|CLDC';
    //note 获取手机浏览器
    if (preg_match("/$mobilebrowser_list/i", $_SERVER['HTTP_USER_AGENT'], $mobile)) {
        return true;
    } else {
        if (preg_match('/(mozilla|chrome|safari|opera|m3gate|winwap|openwave)/i', $_SERVER['HTTP_USER_AGENT'])) {
            return false;
        } else {
            if ($_GET['mobile'] === 'yes') {
                return true;
            } else {
                return false;
            }
        }
    }
}

/**
 * @return 是否为移动端
 * new
 */
function is_mobile()
{
    $agent      = strtolower($_SERVER['HTTP_USER_AGENT']);
    $is_pc      = (strpos($agent, 'windows nt')) ? true : false;
    $is_mac     = (strpos($agent, 'mac os')) ? true : false;
    $is_iphone  = (strpos($agent, 'iphone')) ? true : false;
    $is_android = (strpos($agent, 'android')) ? true : false;
    $is_ipad    = (strpos($agent, 'ipad')) ? true : false;

    if ($is_pc) {
        return false;
    }

    if ($is_mac) {
        return false;
    }

    if ($is_iphone) {
        return true;
    }

    if ($is_android) {
        return true;
    }

    if ($is_ipad) {
        return true;
    }
}

function isiPhone()
{
    return strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false;
}

function isiPad()
{
    return strpos($_SERVER['HTTP_USER_AGENT'], 'iPad') !== false;
}

function isiOS()
{
    return isiPhone() || isiPad();
}

function isAndroid()
{
    return strpos($_SERVER['HTTP_USER_AGENT'], 'Android') !== false;
}

//获取当前访问者的客户端类型
function getVisitorClient()
{
    //客户端类型，0：网站；1：手机版；2：Android；3：iPhone；3：iPad；3：win.Phone
    return isMobile() ? 1 : 0;
}

/**计算时间差  分别返回 秒 分 小时 天
 * @param $time要计算的时间差
 * @return bool|string
 */
function getDateDiffer($time)
{
    $startdate = intval($time); //当前时间
    $enddate   = time(); //结束时间
    $rtime     = intval($enddate - $startdate); //计算出秒
    $date      = intval($rtime / 86400); //计算天
    $hour      = intval($rtime / 3600); //计算小时
    $minute    = intval($rtime / 60); //计算有多少分钟
    $second    = $rtime; //计算有多少秒
    $restime   = $time;
    if ($second < 60) {
        $restime = $second . "秒前";
    } else if ($minute < 60) {
        $restime = $minute . "分钟前";
    } else if ($hour < 24) {
        $restime = $hour . "小时前";
    } else if ($date < 7) {
        $restime = $date . "天前";
    } else {
        $restime = date('Y-m-d H:i', $restime);
    }
    return $restime;
}

//解析数据成网页端显示格式
function parse_html($html)
{
    $html = htmlspecialchars_decode($html);
//    //以下三个过滤是旧版兼容方法-可屏蔽
    //    $html = preg_replace("/img{data=([^}]*)}/", " ", $html);
    //    $html = preg_replace("/topic{data=([^}]*)}/", '<a href="$1" topic="true">#$1#</a>', $html);
    //    $html = preg_replace_callback("/@{uid=([^}]*)}/", "_parse_at_by_uid", $html);
    //链接替换
    $html = str_replace('[SITE_URL]', SITE_URL, $html);
    //外网链接地址处理
    //$html = preg_replace_callback('/((?:https?|ftp):\/\/(?:www\.)?(?:[a-zA-Z0-9][a-zA-Z0-9\-]*\.)?[a-zA-Z0-9][a-zA-Z0-9\-]*(?:\.[a-zA-Z0-9]+)+(?:\:[0-9]*)?(?:\/[^\x{2e80}-\x{9fff}\s<\'\"“”‘’,，。]*)?)/u', '_parse_url', $html);
    //表情处理
    $html = preg_replace_callback("/(\[.+?\])/is", _parse_expression, $html);
    //话题处理
    $html = str_replace("＃", "#", $html);
    $html = preg_replace_callback("/#([^#]*[^#^\s][^#]*)#/is", _parse_theme, $html);
    //@提到某人处理
    $html = preg_replace_callback("/@([\w\x{2e80}-\x{9fff}\-]+)/u", "_parse_at_by_uname", $html);

    return $html;
}

/**
 * 将秒转换为时分秒
 * @param $seconds 要转换的参数（秒）
 * @return $seconds 标准时间格式（00:00:00）
 */
function secondsToHour($seconds, $type)
{
    if ($type) {
        $leftsecond = intval($seconds);
        $day1       = sprintf("%02d", floor($leftsecond / (60 * 60 * 24)));
        $hour       = sprintf("%02d", floor(($leftsecond - $day1 * 24 * 60 * 60) / 3600));
        $minute     = sprintf("%02d", floor(($leftsecond - $day1 * 24 * 60 * 60 - $hour * 3600) / 60));
        $second     = sprintf("%02d", floor($leftsecond - $day1 * 24 * 60 * 60 - $hour * 3600 - $minute * 60));
        if ($day1 != '00') {
            return "{$day1}天{$hour}时{$minute}分{$second}秒";
        } else {
            return "{$hour}时{$minute}分{$second}秒";
        }

        // if ($day1) {
        //     return "{$day1}天{$hour}时{$minute}分{$second}秒";
        // } elseif ($hour) {
        //     return "{$hour}时{$minute}分{$second}秒";
        // } elseif ($minute) {
        //     return "{$minute}分{$second}秒";
        // } else {
        //     return "{$second}秒";
        // }

    }
    if (intval($seconds) < 60) {
        $tt = "00:00:" . sprintf("%02d", intval($seconds % 60));
    }

    if (intval($seconds) >= 60) {
        $h = sprintf("%02d", intval($seconds / 60));
        $s = sprintf("%02d", intval($seconds % 60));
        if ($s == 60) {
            $s = sprintf("%02d", 0);
            ++$h;
        }
        $t = "00";
        if ($h == 60) {
            $h = sprintf("%02d", 0);
            ++$t;
        }
        if ($t) {
            $t = sprintf("%02d", $t);
        }
        $tt = $t . ":" . $h . ":" . $s;
    }
    if (intval($seconds) >= 60 * 60) {
        $t = sprintf("%02d", intval($seconds / 3600));
        $h = sprintf("%02d", intval($seconds / 60) - $t * 60);
        $s = sprintf("%02d", intval($seconds % 60));
        if ($s == 60) {
            $s = sprintf("%02d", 0);
            ++$h;
        }
        if ($h == 60) {
            $h = sprintf("%02d", 0);
            ++$t;
        }
        if ($t) {
            $t = sprintf("%02d", $t);
        }
        $tt = $t . ":" . $h . ":" . $s;
    }
    return $seconds > 0 ? $tt : '00:00:00';

    if ($type) {
        $seconds_str = array_filter(explode(':', $tt));
        $seconds_str = "$seconds_str[0]小时$seconds_str[1]分$seconds_str[2]秒";
        return $seconds > 0 ? $seconds_str : '00小时00分00秒';
    } else {
        return $seconds > 0 ? $tt : '00:00:00';
    }
}

/**
 * 邮箱、手机账号、名字中间字符串以*隐藏
 * @param $str
 * @param int $name_type 默认为1 中文时：0 只保留字符串首尾字符，隐藏中间用*代替，1只保留姓
 * @param int $num
 * @return mixed|string 替换后的字符串
 */
function hideStar($str, $name_type = 1, $num = 0)
{
    if (preg_match("/^[a-z0-9]+([._\\-]*[a-z0-9])*@([a-z0-9]+[-a-z0-9]*[a-z0-9]+.){1,63}[a-z0-9]+$/", $str)) {
        $email_array = explode("@", $str);
        $email_array[0] = $email_array[0].'@';
        $prevfix     = (strlen($email_array[0]) < 3) ? $email_array[0] : substr($email_array[0], 0, 3); //邮箱前缀
        $str         = preg_replace('/([\d\.\w+_-]{0,})@/', '***', $email_array[0]);

        $rs          = $prevfix .$str.'@'.$email_array[1];
    } elseif (preg_match(\Model\ValidateModel::get('phone'), $str)) {
//手机
        $rs = preg_replace('/(1[345789]{1}[0-9])[0-9]{4}([0-9]{4})/', '$1****$2', $str);
    } elseif (preg_match('/([\d]{4})([\d]{4})([\d]{4})([\d]{4})([\d]{0,})?/', $str)) {
//银行卡
        $prefix = substr($str, 0, 4);
        $suffix = substr($str, -4, 4);
        $rs     = $prefix . "************" . $suffix;
    } else {
//姓名
        if ($name_type == 1) {
            //只保留姓
            if ($num && mb_strlen($str, 'UTF-8') > $num) {
                return mb_substr($str, 0, 4) . '*';
            }

            if ($num && mb_strlen($str, 'UTF-8') <= $num) {
                return $str;
            }

            $doubleSurname = [
                '欧阳', '太史', '端木', '上官', '司马', '东方', '独孤', '南宫', '万俟', '闻人', '夏侯', '诸葛', '尉迟', '公羊', '赫连',
                '澹台', '皇甫', '宗政', '濮阳', '公冶', '太叔', '申屠', '公孙', '慕容', '仲孙', '钟离', '长孙', '宇文', '司徒', '鲜于',
                '司空', '闾丘', '子车', '亓官', '司寇', '巫马', '公西', '颛孙', '壤驷', '公良', '漆雕', '乐正', '宰父', '谷梁', '拓跋',
                '夹谷', '轩辕', '令狐', '段干', '百里', '呼延', '东郭', '南门', '羊舌', '微生', '公户', '公玉', '公仪', '梁丘', '公仲',
                '公上', '公门', '公山', '公坚', '左丘', '公伯', '西门', '公祖', '第五', '公乘', '贯丘', '公皙', '南荣', '东里', '东宫',
                '仲长', '子书', '子桑', '即墨', '达奚', '褚师', '吴铭',
            ];

            $surname = mb_substr($str, 0, 2, 'UTF-8');
            if (in_array($surname, $doubleSurname)) {
                $rs = mb_substr($str, 0, 2, 'UTF-8') . str_repeat('*', (mb_strlen($str, 'UTF-8') - 2));
            } else {
                $rs = mb_substr($str, 0, 1, 'UTF-8') . str_repeat('*', (mb_strlen($str, 'UTF-8') - 1));
            }
        } else {
//只保留字符串首尾字符，隐藏中间用*代替（两个字符时只显示第一个）
            $strlen            = mb_strlen($str, 'utf-8');
            $firstStr          = mb_substr($str, 0, 1, 'utf-8');
            $lastStr           = mb_substr($str, -1, 1, 'utf-8');
            $strlen == 2 ? $rs = $firstStr . str_repeat('*', mb_strlen($str, 'utf-8') - 1) : $rs = $firstStr . str_repeat("*", $strlen - 2) . $lastStr;
        }
    }
    return $rs;
}

//根据url读取文本
function getDataByUrl($url, $type = true)
{
    if (is_array($url)) {
        ksort($url);

        $param = '';
        foreach ($url as $key => $value) {
            $param .= $key . '=' . $value . '&';
        }
        $url = trim($param, '&');

        return $url;
    }
    return json_decode(file_get_contents($url), $type);
}

//根据url读取文本post
function getDataByPostUrl($url, $post = null)
{
    $context = array();

    if (is_array($post)) {
        ksort($post);

        $context['http'] = array
            (
            'timeout' => 60,
            'method'  => 'POST',
            'content' => http_build_query($post, '', '&'),
        );
    }

    return json_decode(file_get_contents($url, false, stream_context_create($context)));
}

/**
 * CC直播加密hash
 * 功能：将一个Map按照Key字母升序构成一个QueryString. 并且加入时间混淆的hash串
 * @param queryMap  query内容
 * @param time  加密时候，为当前时间；解密时，为从querystring得到的时间；
 * @param salt   加密salt
 * @return
 */
function createLiveHashedQueryString($queryMap, $time)
{

    ksort($queryMap);

    $param = '';
    foreach ($queryMap as $key => $value) {
        $param .= $key . '=' . $value . '&';
    }
    $param_code = trim($param, '&');

    if (!$time) {
        $time = time();
    }
    $param = $param_code . '&time=' . $time . '&salt=' . model('Xdata')->get('live_AdminConfig:ccConfig')['api_key'];

    $param_arr['hash'] = strtoupper(md5($param));
    $param_arr['str']  = $param_code;

    return $param_arr;
}

/**
 * CC点播加密hash
 * 功能：将一个Map按照Key字母升序构成一个QueryString. 并且加入时间混淆的hash串
 * @param queryMap  query内容
 * @param time  加密时候，为当前时间；解密时，为从querystring得到的时间；
 * @param salt   加密salt
 * @return
 */
function createVideoHashedQueryString($queryMap, $time)
{

    ksort($queryMap);

    $param = '';
    foreach ($queryMap as $key => $value) {
        $param .= $key . '=' . $value . '&';
    }
    $param_code = trim($param, '&');

    if (!$time) {
        $time = time();
    }

    $param = $param_code . '&time=' . $time . '&salt=' . model('Xdata')->get('classroom_AdminConfig:ccyun')['cc_apikey'];

    $param_arr['hash'] = md5($param);
    $param_arr['str']  = $param_code;

    return $param_arr;
}

/**
 *
 * 正则替换和过滤内容
 *
 * @param  $html
 * @author jason
 */
function preg_html($html)
{
    $p = array("/<[a|A][^>]+(topic=\"true\")+[^>]*+>#([^<]+)#<\/[a|A]>/",
        "/<[a|A][^>]+(data=\")+([^\"]+)\"[^>]*+>[^<]*+<\/[a|A]>/",
        "/<[img|IMG][^>]+(src=\")+([^\"]+)\"[^>]*+>/");
    $t    = array('topic{data=$2}', '$2', 'img{data=$2}');
    $html = preg_replace($p, $t, $html);
    $html = strip_tags($html, "<br/>");
    return $html;
}

/**
 * 返回用于传给第三方支付的订单编号
 * 格式时间+17位随机数
 * @return string 订单编号
 */
function thirdpartyOrderNum()
{
    return date('YmdHis', time()) . mt_rand(1000, 9999) . mt_rand(1000, 9999) . mt_rand(100, 999) . mt_rand(100, 999);
}

/**
 * 标准化整数数字的逗号分隔值
 * @param string|array $list 逗号分隔值列表或一维数组列表
 * @param integer $gt 数字列表中的数字必须大于此数，否则会被过滤，默认为null，不使用过滤功能
 * @param boolean $unique 是否去除列表中重复的数字，默认不去除
 * @param boolean $both 是否在返回结果字符串两端加上分隔符号，注意当列表字符串为空，则不会添加分隔符号
 * @param string $delimiter 分隔符号，默认是半角逗号
 * @return string 返回处理过的数字列表
 *
 * 附：前端容错输入数字列表，理论上，没测试过
 * $list = preg_replace(array('/\s/','/，/','/,+/'),array('',',',','),$string);
 */
function getCsvInt($list, $gt = null, $unique = false, $both = false, $delimiter = ',')
{
    if (is_string($list)) {
        $list = explode($delimiter, trim($list, $delimiter));
    }

    //全部整型化
    foreach ($list as $key => $val) {
        $val = intval($val);
        if (null === $gt) {
            $list[$key] = $val;
        } elseif ($val > $gt) {
            $list[$key] = $val;
        } else {
            unset($list[$key]);
        }
    }

    //唯一值
    if ($unique) {
        $list = array_unique($list);
    }

    $list = implode($delimiter, $list);
    if ($both && $list) {
        $list = "{$delimiter}{$list}{$delimiter}";
    }
    return $list;
}

//替换一二维数组指定值
function replaceValue($array, $value, $replace)
{
    foreach ($array as $key => &$row) {
        if (!is_array($row)) {
            if ($row == $value) {
                $row = $replace;
            }
        } else {
            // replaceValue($row,$value,$replace);
            foreach ($row as $k => &$v) {
                if ($v == $value) {
                    $v = $replace;
                }
            }
        }
    }
    return $array;
}

//返回数组中对应值的上一级健名，一维返回数组
function returnKey($array, $value)
{
    foreach ($array as $key => $row) {
        if (!is_array($row)) {
            if ($row == $value) {
                $r = $key;
                return $array;
            }
        } else {
            foreach ($row as $k => $v) {
                if ($v == $value) {
                    return $key;
                }
            }
        }
    }
    return -1;
}

//获取多维数组指定索引值
function getArrayItems($arr, $field = '')
{
    $vals = (is_array($arr) && isset($arr[$field])) ? [$arr[$field]] : [];
    if (is_array($arr)) {
        foreach ($arr as $_v) {
            if (is_array($_v)) {
                $vals = array_merge($vals, getArrayItems($_v, $field));
            }
        }
    }
    return $vals;
}

// 删除数组指定值
function delValInArray($array, $val)
{
    if (is_array($val)) {
        foreach ($val as $v) {
            unset($array[array_search($v, $array)]);
        }
    } else {
        unset($array[array_search($val, $array)]);
    }
    return $array;
}

/**
 * 反转字符串-支持utf-8
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-07-23
 * @param    string $str 原字符串
 * @return   string 反转后的字符串
 */
function mb_strrev($str)
{
    $r = '';
    for ($i = mb_strlen($str); $i >= 0; $i--) {
        $r .= mb_substr($str, $i, 1);
    }
    return $r;
}

/**
 * 下载远程文件，默认保存在TEMP_PATH下
 * @param  string  $url     网址
 * @param  string  $filename    保存文件名
 * @param  integer $timeout 过期时间
 * @param  bool $repalce 是否覆盖已存在文件
 * @return string 本地文件名
 */
function http_down($url, $filename = "", $timeout = 60)
{
    $path = dirname($filename);
    if (!is_dir($path) && !mkdir($path, 0755, true)) {
        return false;
    }
    $url = str_replace(" ", "%20", $url);
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, 1);
        // curl_setopt($ch, CURLOPT_MAXREDIRS, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $temp = curl_exec($ch);
        if (file_put_contents($filename, $temp) && !curl_error($ch)) {
            curl_close($ch);
            return $filename;
        } else {
            curl_close($ch);
            return false;
        }
    } else {
        $opts = [
            "http" => [
                "method"  => "GET",
                "header"  => "",
                "timeout" => $timeout,
            ],
        ];
        $context = stream_context_create($opts);
        if (@copy($url, $filename, $context)) {
            //$http_response_header
            return $filename;
        } else {
            return false;
        }
    }
}

/**
 * 懒加载图片
 * @Author   亓官雨树<lucky.max@foxmail.com>
 * @DateTime 2019-05-06
 * @param    string $str 原字符串
 * @return   string 替换后的字符串
 */
function loadingImgOfLazyLoad($str)
{
    $preg = "/(src=[\'\"])/";
    return preg_replace($preg, 'class="lazy_load_img" src="' . THEME_PUBLIC_URL . '/images/loading_image.png" data-$1', $str);
}

/**
 * 根据下单时间与数据库ID生成订单号
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2019-06-14
 * @param    string $time 下单时间
 * @param    string|integer $id 下单记录ID
 * @param    string $format 时间解析格式
 * @param    string $prefix 订单前缀
 * @param    integer $pading_count 订单填充位数
 * @return   string 字符串订单号
 */
function getOrderNumberByTime($time, $id, $format = 'YmdHi', $pading_count = 8,$prefix = '')
{
    return $prefix . date($format, $time) . str_pad($id, $pading_count, '0', STR_PAD_LEFT);
}


/**
 * 百家云直播加密hash
 * 功能：将一个Map按照Key字母升序构成一个QueryString. 并且加入时间混淆的hash串
 * @param queryMap  query内容
 * @param time  加密时候，为当前时间；解密时，为从querystring得到的时间；
 * @param salt   加密salt
 * @return
 */
function createBjyLiveHashedQueryString($queryMap)
{

    ksort($queryMap);

    $param = '';
    foreach ($queryMap as $key => $value) {
        $param .= $key . '=' . $value . '&';
    }
    $param_code = trim($param, '&');

    $param = $param_code . '&partner_key=' . model('Xdata')->get('live_AdminConfig:bjyConfig')['partner_key'];

    $param_arr['hash'] = strtolower(md5($param));
    $param_arr['str']  = $param_code;

    return $param_arr;
}