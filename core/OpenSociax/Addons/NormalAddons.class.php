<?php
namespace Addons;

use Addons\AbstractAddons;

/**
 * 通常插件插件类
 * @author SamPeng <penglingjun@zhishisoft.com>
 * @version TS3.0
 */
abstract class NormalAddons extends AbstractAddons
{
    /**
     * 获取该插件所需的钩子列表
     * @param string $name 插件名称
     * @return array 插件所需的钩子列表
     */
    public function getHooksList($name)
    {
        $hooks     = $this->getHooksInfo();
        $hooksBase = get_class_methods('Hooks') ?: [];
        $list      = array();
        // 生成插件列表
        foreach ($hooks['list'] as $value) {
            $addonsName    = str_replace('Hooks', '', $value);
            $hookNamespace = 'Plugin\\' . $addonsName . '\\hooks\\' . $value;
            if (class_exists($hookNamespace)) {
                $classObj = new $hookNamespace();
                $hook     = array_diff(get_class_methods($classObj), $hooksBase);
                foreach ($hook as $v) {
                    $list[$v][$name][] = $value;
                }
            }
        }
        // 排序
        foreach ($hooks['sort'] as $key => $value) {
            if (isset($list[$name][$key])) {
                $temp = array();
                foreach ($value as $v) {
                    $temp[] = $hooks['list'][$v];
                }
                $list[$name][$key] = $temp;
            }
        }
        return $list;
    }
}
