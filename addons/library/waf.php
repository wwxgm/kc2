<?php
/*通用漏洞防护补丁v2.0
更新时间：2019-01-17
功能说明：防护XSS,SQL,代码执行，文件包含等多种高危漏洞
 */

$url_arr = array(
    'xss' => "\\=\\+\\/v(?:8|9|\\+|\\/)|\\%0acontent\\-(?:id|location|type|transfer\\-encoding)",
);

$args_arr = array(
    'xss'            => "[\\'\\\"\\;\\*\\<\\>].*\\bon[a-zA-Z]{3,15}[\\s\\r\\n\\v\\f]*\\=|\\b(?:expression)\\(|\\<script[\\s\\\\\\/]|\\<\\!\\[cdata\\[|\\b(?:eval|alert|prompt|msgbox)\\s*\\(|url\\((?:\\#|data|javascript)",

    'sql'            => "[^\\{\\s]{1}(\\s|\\b)+(?:select\\b|update\\b|insert(?:(\\/\\*.*?\\*\\/)|(\\s)|(\\+))+into\\b).+?(?:from\\b|set\\b)|[^\\{\\s]{1}(\\s|\\b)+(?:create|delete|drop|truncate|rename|desc)(?:(\\/\\*.*?\\*\\/)|(\\s)|(\\+))+(?:table\\b|from\\b|database\\b)|into(?:(\\/\\*.*?\\*\\/)|\\s|\\+)+(?:dump|out)file\\b|\\bsleep\\([\\s]*[\\d]+[\\s]*\\)|benchmark\\(([^\\,]*)\\,([^\\,]*)\\)|(?:declare|set|select)\\b.*@|union\\b.*(?:select|all)\\b|(?:select|update|insert|create|delete|drop|grant|truncate|rename|exec|desc|from|table|database|set|where)\\b.*(charset|ascii|bin|char|uncompress|concat|concat_ws|conv|export_set|hex|instr|left|load_file|locate|mid|sub|substring|oct|reverse|right|unhex)\\(|(?:master\\.\\.sysdatabases|msysaccessobjects|msysqueries|sysmodules|mysql\\.db|sys\\.database_name|information_schema\\.|sysobjects|sp_makewebtask|xp_cmdshell|sp_oamethod|sp_addextendedproc|sp_oacreate|xp_regread|sys\\.dbms_export_extension)",

    'other'          => "\\.\\.[\\\\\\/].*\\%00([^0-9a-fA-F]|$)|%00[\\'\\\"\\.]",
    'notes'          => "\*{1,}\/",
    'exec_commond'   => "(\\s|\\S)*(exec(\\s|\\+)+(s|x)p\\w+)(\\s|\\S)*",
    'simple_xSS'     => "(\\s|\\S)*((%3C)|<)((%2F)|\/)*[a-z0-9%]+((%3E)|>)(\\s|\\S)*",
    'eval_xSS'       => "(\\s|\\S)*((%65)|e)(\\s)*((%76)|v)(\\s)*((%61)|a)(\\s)*((%6C)|l)(\\s|\\S)*",
    'image_xSS'      => "(\\s|\\S)*((%3C)|<)((%69)|i|I|(%49))((%6D)|m|M|(%4D))((%67)|g|G|(%47))[^\\n]+((%3E)|>)(\\s|\\S)*",
    // 'script_xSS'     => "(\\s|\\S)*((%73)|s)(\\s)*((%63)|c)(\\s)*((%72)|r)(\\s)*((%69)|i)(\\s)*((%70)|p)(\\s)*((%74)|t)(\\s|\\S)*",
    // 'sql_injection​' => "( \\s|\\S)*((%27)|(')|(%3D)|(=)|(/)|(%2F)|(\")|((%22)|(-|%2D){2})|(%23)|(%3B)|(;))+(\\s|\\S)*",
    'xss2'           => "(.*\\s*)((<\\s*script\\s*)|(<\\s*embed\\s*)|(<\\s*style\\s*)|(<\\s*img\\s*)|(<\\s*image\\s*)|(<\\s*frame\\s*)|(<\\s*object\\s*)|(<\\s*iframe\\s*)|(<\\s*a\\s*)|(<\\s*frameset\\s*)|(<\\s*meta\\s*)|(<\\s*xml\\s*)|(<\\s*applet\\s*)|(\\s*onmouse\\s*)|(<\\s*link\\s*)|(\\s*onload\\s*)|(\\s*onblur\\s*)|(\\s*onchange\\s*)|(\\s*onclick\\s*)|(\\s*ondblclick\\s*)|(\\s*onfocus\\s*)|(\\s*onkey\\s*)|(\\s*onselect\\s*)|(\\s*alert\\s*\\())(.*\\s*)",

);

$query_string = empty($_SERVER["QUERY_STRING"]) ? array() : array($_SERVER["QUERY_STRING"]);
check_data($query_string, $url_arr);
check_data($_GET, $args_arr);
$referer = !isset($_SERVER['HTTP_REFERER']) ? null : $_SERVER['HTTP_REFERER'];
if($referer && false === filter_var($referer,FILTER_VALIDATE_URL)){
    $_SERVER['HTTP_REFERER'] = SITE_URL;
}

if ($_POST) {
    check_data($_POST, $args_arr);

}
$cookie = $_COOKIE;
unset($cookie['EDUV4_ONLY_LOGIN_KEY']);
check_data($cookie, $args_arr);
// function W_log($log)
// {
//     $logpath = $_SERVER["DOCUMENT_ROOT"] . "/log.txt";
//     $log_f   = fopen($logpath, "a+");
//     fputs($log_f, $log . "\r\n");
//     fclose($log_f);
// }
function check_data($arr, $v)
{
    foreach ($arr as $key => $value) {
        if (!is_array($key)) {
            check($key, $v);
        } else {
            check_data($key, $v);
        }

        if (!is_array($value)) {
            check($value, $v);
        } else {
            check_data($value, $v);
        }
    }
}
function check($str, $v)
{
    if (!$str) {
        return true;
    }
    foreach ($v as $key => $value) {
        if (preg_match("/" . $value . "/is", $str) == 1 || preg_match("/" . $value . "/is", urlencode($str)) == 1) {
            //W_log("<br>IP: ".$_SERVER["REMOTE_ADDR"]."<br>时间: ".strftime("%Y-%m-%d %H:%M:%S")."<br>页面:".$_SERVER["PHP_SELF"]."<br>提交方式: ".$_SERVER["REQUEST_METHOD"]."<br>提交数据: ".$str);
            print "提交带有不合法参数,系统已终止本次请求";
            exit();
        }
    }
}
