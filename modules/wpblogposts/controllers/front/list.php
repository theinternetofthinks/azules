<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class WpblogpostsListModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        $page = max(1, (int) Tools::getValue('page', 1));
        $perPage = (int) Configuration::get('WPBP_PER_PAGE') ?: 12;
        $result = $this->module->getClient()->getPosts($page, $perPage, (string) Configuration::get('WPBP_CATEGORY'));

        $baseUrl = $this->context->link->getModuleLink('wpblogposts', 'list');
        $sep = strpos($baseUrl, '?') === false ? '?' : '&';

        $this->context->smarty->assign([
            'wpbp_title' => Configuration::get('WPBP_TITLE') ?: 'Blog',
            'wpbp_posts' => $this->module->decoratePosts($result['posts']),
            'wpbp_page' => $page,
            'wpbp_total_pages' => $result['total_pages'],
            'wpbp_prev_url' => $page > 1 ? ($page === 2 ? $baseUrl : $baseUrl . $sep . 'page=' . ($page - 1)) : '',
            'wpbp_next_url' => $page < $result['total_pages'] ? $baseUrl . $sep . 'page=' . ($page + 1) : '',
        ]);

        $this->setTemplate('module:wpblogposts/views/templates/front/list.tpl');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = Configuration::get('WPBP_TITLE') ?: 'Blog';
        $page['body_classes']['wpbp-page-list'] = true;

        return $page;
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => Configuration::get('WPBP_TITLE') ?: 'Blog',
            'url' => $this->context->link->getModuleLink('wpblogposts', 'list'),
        ];

        return $breadcrumb;
    }
}
