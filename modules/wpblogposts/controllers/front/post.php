<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class WpblogpostsPostModuleFrontController extends ModuleFrontController
{
    /** @var array|null */
    protected $post;

    public function init()
    {
        parent::init();

        $slug = (string) Tools::getValue('slug');
        if ($slug !== '' && preg_match('/^[_a-zA-Z0-9%-]+$/', $slug)) {
            $post = $this->module->getClient()->getBySlug(rawurldecode($slug));
            if ($post) {
                $this->post = $this->module->decoratePosts([$post])[0];
            }
        }
    }

    public function initContent()
    {
        parent::initContent();

        if (!$this->post) {
            http_response_code(404);
        }

        $related = [];
        if ($this->post) {
            $limit = Configuration::get('WPBP_RELATED');
            $limit = $limit === false ? 4 : (int) $limit;
            $related = $this->module->decoratePosts($this->module->getClient()->getRelated($this->post, $limit));
        }

        $this->context->smarty->assign([
            'wpbp_post' => $this->post,
            'wpbp_related' => $related,
            'wpbp_blog_url' => $this->context->link->getModuleLink('wpblogposts', 'list'),
        ]);

        $this->setTemplate('module:wpblogposts/views/templates/front/post.tpl');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        if ($this->post) {
            $page['meta']['title'] = $this->post['title'];
            $page['meta']['description'] = $this->post['meta_description'];
        } else {
            $page['meta']['robots'] = 'noindex';
        }
        $page['body_classes']['wpbp-page-post'] = true;

        return $page;
    }

    public function getCanonicalURL()
    {
        return $this->post ? $this->post['url'] : '';
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => Configuration::get('WPBP_TITLE') ?: 'Blog',
            'url' => $this->context->link->getModuleLink('wpblogposts', 'list'),
        ];
        if ($this->post) {
            $breadcrumb['links'][] = ['title' => $this->post['title'], 'url' => $this->post['url']];
        }

        return $breadcrumb;
    }
}
