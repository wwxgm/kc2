<?php 
namespace App\classroom\Lib\Widget\AppTestWidget;
use Eduline\Widget;
/**
* 应用内的widget 测试
*/
class AppTestWidget extends Widget
{

    public function render($data)
    {
        return '调用成功,这是应用模块下的widget';
    }
}