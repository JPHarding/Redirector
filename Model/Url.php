<?php

class JP_Redirector_Model_Url extends Mage_Catalog_Model_Url
{
    protected function _refreshProductRewrite(Varien_Object $product, Varien_Object $category)
    {
        parent::_refreshProductRewrite($product, $category);

        if (!Mage::getStoreConfigFlag('web/seo/use_rewrites')) {
            return $this;
        }

        $storeId = (int)$category->getStoreId();
        if (!$storeId) {
            $storeId = (int)$product->getStoreId();
        }
        if (!$storeId) {
            return $this;
        }

        // Redirect FROM the core product URL (no category)
        $requestPath = 'catalog/product/view/id/' . (int)$product->getId();

        // Redirect TO the SEO friendly URL
        $targetPath = $this->_buildSeoProductPath($product, $storeId);

        // If we still cannot build a target, do nothing
        if (!$targetPath) {
            return $this;
        }

        $idPath = 'custom301/product/' . (int)$product->getId();

        $rewrite = Mage::getModel('core/url_rewrite');
        $rewrite->setStoreId($storeId)->loadByRequestPath($requestPath);

        $rewrite->setStoreId($storeId)
            ->setIsSystem(0)
            ->setIdPath($idPath)
            ->setRequestPath($requestPath)
            ->setTargetPath($targetPath)
            ->setOptions('RP') // 301
            ->setProductId((int)$product->getId())
            ->setCategoryId(null)
            ->save();

        return $this;
    }

    /**
     * Build SEO product path without relying on protected core methods
     */
    protected function _buildSeoProductPath(Varien_Object $product, $storeId)
    {
        // Best case - OpenMage already set url_path during indexing
        $urlPath = trim((string)$product->getUrlPath());
        if ($urlPath !== '') {
            return $urlPath;
        }

        // Fallback - build from url_key / name + suffix
        $urlKey = (string)$product->getUrlKey();
        if ($urlKey === '') {
            $urlKey = $product->getName();
        }

        $urlKey = $this->getProductModel()->formatUrlKey($urlKey);
        if ($urlKey === '') {
            return '';
        }

        $suffix = $this->getProductUrlSuffix($storeId);

        $fullPath = $urlKey . $suffix;

        if (strlen($fullPath) > self::MAX_REQUEST_PATH_LENGTH + self::ALLOWED_REQUEST_PATH_OVERFLOW) {
            $fullPath = substr($fullPath, 0, self::MAX_REQUEST_PATH_LENGTH) . $suffix;
        }

        return $fullPath;
    }
}
