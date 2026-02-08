<?php

class ModuleRepository_091bb2f extends \PrestaShop\PrestaShop\Core\Module\ModuleRepository implements \ProxyManager\Proxy\VirtualProxyInterface
{
    private $valueHolder75ada = null;
    private $initializereacf4 = null;
    private static $publicPropertiesd4975 = [
        
    ];
    public function getList() : \PrestaShop\PrestaShop\Core\Module\ModuleCollection
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getList', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getList();
    }
    public function getInstalledModules() : \PrestaShop\PrestaShop\Core\Module\ModuleCollection
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getInstalledModules', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getInstalledModules();
    }
    public function getMustBeConfiguredModules() : \PrestaShop\PrestaShop\Core\Module\ModuleCollection
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getMustBeConfiguredModules', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getMustBeConfiguredModules();
    }
    public function getUpgradableModules() : \PrestaShop\PrestaShop\Core\Module\ModuleCollection
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getUpgradableModules', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getUpgradableModules();
    }
    public function getModule(string $moduleName) : \PrestaShop\PrestaShop\Core\Module\ModuleInterface
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getModule', array('moduleName' => $moduleName), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getModule($moduleName);
    }
    public function getModulePath(string $moduleName) : ?string
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getModulePath', array('moduleName' => $moduleName), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getModulePath($moduleName);
    }
    public function setActionUrls(\PrestaShop\PrestaShop\Core\Module\ModuleCollection $collection) : \PrestaShop\PrestaShop\Core\Module\ModuleCollection
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'setActionUrls', array('collection' => $collection), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->setActionUrls($collection);
    }
    public function clearCache(?string $moduleName = null, bool $allShops = false) : bool
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'clearCache', array('moduleName' => $moduleName, 'allShops' => $allShops), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->clearCache($moduleName, $allShops);
    }
    public static function staticProxyConstructor($initializer)
    {
        static $reflection;
        $reflection = $reflection ?? new \ReflectionClass(__CLASS__);
        $instance   = $reflection->newInstanceWithoutConstructor();
        \Closure::bind(function (\PrestaShop\PrestaShop\Core\Module\ModuleRepository $instance) {
            unset($instance->moduleDataProvider, $instance->adminModuleDataProvider, $instance->hookManager, $instance->cacheProvider, $instance->modulePath, $instance->installedModules, $instance->modulesFromHook, $instance->contextLangId);
        }, $instance, 'PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository')->__invoke($instance);
        $instance->initializereacf4 = $initializer;
        return $instance;
    }
    public function __construct(\PrestaShop\PrestaShop\Adapter\Module\ModuleDataProvider $moduleDataProvider, \PrestaShop\PrestaShop\Adapter\Module\AdminModuleDataProvider $adminModuleDataProvider, \Doctrine\Common\Cache\CacheProvider $cacheProvider, \PrestaShop\PrestaShop\Adapter\HookManager $hookManager, string $modulePath, int $contextLangId)
    {
        static $reflection;
        if (! $this->valueHolder75ada) {
            $reflection = $reflection ?? new \ReflectionClass('PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository');
            $this->valueHolder75ada = $reflection->newInstanceWithoutConstructor();
        \Closure::bind(function (\PrestaShop\PrestaShop\Core\Module\ModuleRepository $instance) {
            unset($instance->moduleDataProvider, $instance->adminModuleDataProvider, $instance->hookManager, $instance->cacheProvider, $instance->modulePath, $instance->installedModules, $instance->modulesFromHook, $instance->contextLangId);
        }, $this, 'PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository')->__invoke($this);
        }
        $this->valueHolder75ada->__construct($moduleDataProvider, $adminModuleDataProvider, $cacheProvider, $hookManager, $modulePath, $contextLangId);
    }
    public function & __get($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__get', ['name' => $name], $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        if (isset(self::$publicPropertiesd4975[$name])) {
            return $this->valueHolder75ada->$name;
        }
        $realInstanceReflection = new \ReflectionClass('PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository');
        if (! $realInstanceReflection->hasProperty($name)) {
            $targetObject = $this->valueHolder75ada;
            $backtrace = debug_backtrace(false, 1);
            trigger_error(
                sprintf(
                    'Undefined property: %s::$%s in %s on line %s',
                    $realInstanceReflection->getName(),
                    $name,
                    $backtrace[0]['file'],
                    $backtrace[0]['line']
                ),
                \E_USER_NOTICE
            );
            return $targetObject->$name;
        }
        $targetObject = $this->valueHolder75ada;
        $accessor = function & () use ($targetObject, $name) {
            return $targetObject->$name;
        };
        $backtrace = debug_backtrace(true, 2);
        $scopeObject = isset($backtrace[1]['object']) ? $backtrace[1]['object'] : new \ProxyManager\Stub\EmptyClassStub();
        $accessor = $accessor->bindTo($scopeObject, get_class($scopeObject));
        $returnValue = & $accessor();
        return $returnValue;
    }
    public function __set($name, $value)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__set', array('name' => $name, 'value' => $value), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        $realInstanceReflection = new \ReflectionClass('PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository');
        if (! $realInstanceReflection->hasProperty($name)) {
            $targetObject = $this->valueHolder75ada;
            $targetObject->$name = $value;
            return $targetObject->$name;
        }
        $targetObject = $this->valueHolder75ada;
        $accessor = function & () use ($targetObject, $name, $value) {
            $targetObject->$name = $value;
            return $targetObject->$name;
        };
        $backtrace = debug_backtrace(true, 2);
        $scopeObject = isset($backtrace[1]['object']) ? $backtrace[1]['object'] : new \ProxyManager\Stub\EmptyClassStub();
        $accessor = $accessor->bindTo($scopeObject, get_class($scopeObject));
        $returnValue = & $accessor();
        return $returnValue;
    }
    public function __isset($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__isset', array('name' => $name), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        $realInstanceReflection = new \ReflectionClass('PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository');
        if (! $realInstanceReflection->hasProperty($name)) {
            $targetObject = $this->valueHolder75ada;
            return isset($targetObject->$name);
        }
        $targetObject = $this->valueHolder75ada;
        $accessor = function () use ($targetObject, $name) {
            return isset($targetObject->$name);
        };
        $backtrace = debug_backtrace(true, 2);
        $scopeObject = isset($backtrace[1]['object']) ? $backtrace[1]['object'] : new \ProxyManager\Stub\EmptyClassStub();
        $accessor = $accessor->bindTo($scopeObject, get_class($scopeObject));
        $returnValue = $accessor();
        return $returnValue;
    }
    public function __unset($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__unset', array('name' => $name), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        $realInstanceReflection = new \ReflectionClass('PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository');
        if (! $realInstanceReflection->hasProperty($name)) {
            $targetObject = $this->valueHolder75ada;
            unset($targetObject->$name);
            return;
        }
        $targetObject = $this->valueHolder75ada;
        $accessor = function () use ($targetObject, $name) {
            unset($targetObject->$name);
            return;
        };
        $backtrace = debug_backtrace(true, 2);
        $scopeObject = isset($backtrace[1]['object']) ? $backtrace[1]['object'] : new \ProxyManager\Stub\EmptyClassStub();
        $accessor = $accessor->bindTo($scopeObject, get_class($scopeObject));
        $accessor();
    }
    public function __clone()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__clone', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        $this->valueHolder75ada = clone $this->valueHolder75ada;
    }
    public function __sleep()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__sleep', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return array('valueHolder75ada');
    }
    public function __wakeup()
    {
        \Closure::bind(function (\PrestaShop\PrestaShop\Core\Module\ModuleRepository $instance) {
            unset($instance->moduleDataProvider, $instance->adminModuleDataProvider, $instance->hookManager, $instance->cacheProvider, $instance->modulePath, $instance->installedModules, $instance->modulesFromHook, $instance->contextLangId);
        }, $this, 'PrestaShop\\PrestaShop\\Core\\Module\\ModuleRepository')->__invoke($this);
    }
    public function setProxyInitializer(\Closure $initializer = null) : void
    {
        $this->initializereacf4 = $initializer;
    }
    public function getProxyInitializer() : ?\Closure
    {
        return $this->initializereacf4;
    }
    public function initializeProxy() : bool
    {
        return $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'initializeProxy', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
    }
    public function isProxyInitialized() : bool
    {
        return null !== $this->valueHolder75ada;
    }
    public function getWrappedValueHolderValue()
    {
        return $this->valueHolder75ada;
    }
}
