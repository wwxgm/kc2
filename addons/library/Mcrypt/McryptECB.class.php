<?php
namespace Library\Mcrypt;

/**
 * Mcrypt_ECB 加密,兼容支持多端
 */
class McryptECB
{
    public static $time;

    /**
     * 加密方法
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-01-17
     * @param    string    $str 待加密字符串
     * @return   string
     */
    public static function encrypt($str, $key = null)
    {
        // 设置加密key
        if ($key === null) {
            $key = C('SECURE_CODE');
        }
        $key_length = strlen($key);
        if ($key_length < 16) {
            $key = str_pad($key, 16, "0", STR_PAD_LEFT);
        } elseif ($key_length > 16) {
            $key = substr($key, 0, 16);
        }
        //加密数据 RIJNDAEL_128
        $str = trim($str);
        // $iv          = mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_RIJNDAEL_128, MCRYPT_MODE_ECB), MCRYPT_RAND);
        self::$time = time();
        // $encrypt_str = mcrypt_encrypt(MCRYPT_RIJNDAEL_128, $key, self::$time . '|' . $str, MCRYPT_MODE_ECB, $iv);
        $str  = self::$time . '|' . $str;
        $size = mcrypt_get_block_size(MCRYPT_RIJNDAEL_128, MCRYPT_MODE_ECB);
        $str  = self::pkcs5_pad($str, $size);
        $td   = mcrypt_module_open(MCRYPT_RIJNDAEL_128, '', MCRYPT_MODE_ECB, '');
        $iv   = mcrypt_create_iv(mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
        mcrypt_generic_init($td, $key, $iv);
        $encrypt_str = mcrypt_generic($td, $str);
        mcrypt_generic_deinit($td);
        mcrypt_module_close($td);
        // $data = $this->base64url_encode($data);
        // return $data;

        return str_replace(['+', '/'], ['-', '_'], base64_encode($encrypt_str));
    }

    /**
     * 解密方法
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-01-17
     * @param    string   $str        待解密字符串
     * @return   string
     */
    public static function decrypt($str, $key = null)
    {
        if ($key === null) {
            $key = C('SECURE_CODE');
        }
        $key_length = strlen($key);
        if ($key_length < 16) {
            $key = str_pad($key, 16 - $key_length, "0", STR_PAD_LEFT);
        } elseif ($key_length > 16) {
            $key = substr($key, 0, 16);
        }
        //AES, 128 模式加密数据 CBC
        $str = base64_decode(str_replace(['-', '_'], ['+', '/'], $str));
        // $iv                        = mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_RIJNDAEL_128, MCRYPT_MODE_ECB), MCRYPT_RAND);
        // $encrypt_str               = mcrypt_decrypt(MCRYPT_RIJNDAEL_128, $key, $str, MCRYPT_MODE_ECB, $iv);
        //
        $encrypt_str = mcrypt_decrypt(
            MCRYPT_RIJNDAEL_128,
            //$sKey,
            $key,
            //base64_decode($sStr),
            $str,
            //$sStr,
            MCRYPT_MODE_ECB
        );

        // $encrypt_str               = trim($encrypt_str);

        $dec_s       = strlen($encrypt_str);
        $padding     = ord($encrypt_str[$dec_s - 1]);
        $encrypt_str = substr($encrypt_str, 0, -$padding);

        //return $decrypted;

        @list($time, $encrypt_str) = explode('|', $encrypt_str);
        return $encrypt_str;
    }

    public static function pkcs5_pad($text, $blocksize)
    {
        $pad = $blocksize - (strlen($text) % $blocksize);
        return $text . str_repeat(chr($pad), $pad);
    }

    /*
     * 去掉填充的字符
     */

    public static function trimEnd($text)
    {
        $len = strlen($text);
        $c   = $text[$len - 1];
        if (ord($c) == 0) {
            return rtrim($text, $c);
        }

        if (ord($c) < $len) {
            for ($i = $len - ord($c); $i < $len; $i++) {
                if ($text[$i] != $c) {
                    return $text;
                }
            }
            return substr($text, 0, $len - ord($c));
        }
        return $text;
    }
}
