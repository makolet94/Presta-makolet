<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

require_once _PS_MODULE_DIR_.'soracaissepos/classes/SoraposToolsCore.php';

use PrestaShop\PrestaShop\Adapter\ContainerFinder;
use PrestaShop\PrestaShop\Core\Localization\Locale\Repository as LocaleRepository;
use PrestaShop\PrestaShop\Core\Addon\Module\ModuleManagerBuilder;

/**
 * Class SoraposTools PrestaShop 8.0 +
 */
class SoraposTools extends SoraposToolsCore
{
    const SERVICE_LOCALE_REPOSITORY = 'prestashop.core.localization.locale.repository';

    private static $instance = null;

    public static function getInstance()
    {
        if (is_null(self::$instance)) {

            self::$instance = new SoraposTools();
        }

        return self::$instance;
    }

    public static function displayPrice($price)
    {
        if (version_compare(_PS_VERSION_, '1.7.6.0', '>=')) {

            $context = Context::getContext();
            $currency = $context->currency;

            if (is_int($currency)) {
                $currency = Currency::getCurrencyInstance($currency);
            }

            $locale = static::getContextLocale($context);
            $currencyCode = is_array($currency) ? $currency['iso_code'] : $currency->iso_code;

            return $locale->formatPrice($price, $currencyCode);
        } else {
            return Tools::displayPrice($price);
        }
    }

    protected static function getContextLocale(Context $context)
    {
        $clocale = $context->getCurrentLocale();
        if (null !== $clocale) {
            return $clocale;
        }

        $containerFinder = new ContainerFinder($context);
        $container = $containerFinder->getContainer();
        if (null === $context->container) {
            $context->container = $container;
        }

        /** @var LocaleRepository $localeRepository */
        $localeRepository = $container->get(self::SERVICE_LOCALE_REPOSITORY);
        $locale = $localeRepository->getLocale(
            $context->language->getLocale()
        );

        return $locale;
    }

    public static function isInstalled($module_name, $isEnabled = true)
    {

        $moduleManagerBuilder = ModuleManagerBuilder::getInstance();
        $moduleManager = $moduleManagerBuilder->build();


        if ($moduleManager->isInstalled($module_name)) {
            if ((bool)$isEnabled === true  && !$moduleManager->isEnabled($module_name)) {
                    return false;
            }

            return true;
        }

        return false;
    }

    public static function isPasswd($passwd)
    {
        return Validate::isAcceptablePasswordLength($passwd);
    }

    public static function jsonDecode($sJson, $bArrayFormat = true)
    {
        return json_decode($sJson, $bArrayFormat);
    }

    public static function jsonEncode($mValue)
    {
        return json_encode($mValue);
    }
}
