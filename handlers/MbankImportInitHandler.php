<?php

/**
 * MbankImportInitHandler
 *
 * Handler inicjalizacji pluginu LMSMbankImportPlugin
 */
class MbankImportInitHandler
{
    public function modulesDirInit(array $hook_data = array())
    {
        $plugin_modules = PLUGINS_DIR . DIRECTORY_SEPARATOR .
            LMSMbankImportPlugin::PLUGIN_DIRECTORY_NAME . DIRECTORY_SEPARATOR . 'modules';
        array_unshift($hook_data, $plugin_modules);
        return $hook_data;
    }

    public function smartyInit(Smarty $hook_data)
    {
        $template_dirs = $hook_data->getTemplateDir();
        $plugin_templates = PLUGINS_DIR . DIRECTORY_SEPARATOR .
            LMSMbankImportPlugin::PLUGIN_DIRECTORY_NAME . DIRECTORY_SEPARATOR . 'templates';
        array_unshift($template_dirs, $plugin_templates);
        $hook_data->setTemplateDir($template_dirs);
        return $hook_data;
    }

    public function menuInit(array $hook_data = array())
    {
        $menu_mbank = array(
            'cashimportmbank' => array(
                'name' => trans('Import mBank'),
                'link' => '?m=cashimportmbank',
                'tip' => trans('Import cash operations from mBank'),
                'prio' => 115,
            ),
        );

        if (isset($hook_data['finances']['submenu'])) {
            $hook_data['finances']['submenu'] = array_merge(
                $hook_data['finances']['submenu'],
                $menu_mbank
            );
        }

        return $hook_data;
    }

    public function accessTableInit()
    {
        $access = AccessRights::getInstance();

        if (DBVERSION >= '2020060900') {
            $permission = new Permission(
                'cashimport_mbank',
                trans('Access to mBank cash import'),
                '^cashimportmbank.*$',
                null,
                array(
                    'cashimportmbank' => Permission::MENU_ALL
                )
            );
        } else {
            $permission = new Permission(
                'cashimport_mbank',
                trans('Access to mBank cash import'),
                '^cashimportmbank.*$'
            );
        }

        $access->insertPermission($permission, AccessRights::FIRST_FORBIDDEN_PERMISSION);
    }
}
