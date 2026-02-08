<?php

class EntityManager_9a5be93 extends \Doctrine\ORM\EntityManager implements \ProxyManager\Proxy\VirtualProxyInterface
{
    private $valueHolder75ada = null;
    private $initializereacf4 = null;
    private static $publicPropertiesd4975 = [
        
    ];
    public function getConnection()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getConnection', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getConnection();
    }
    public function getMetadataFactory()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getMetadataFactory', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getMetadataFactory();
    }
    public function getExpressionBuilder()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getExpressionBuilder', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getExpressionBuilder();
    }
    public function beginTransaction()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'beginTransaction', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->beginTransaction();
    }
    public function getCache()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getCache', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getCache();
    }
    public function transactional($func)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'transactional', array('func' => $func), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->transactional($func);
    }
    public function wrapInTransaction(callable $func)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'wrapInTransaction', array('func' => $func), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->wrapInTransaction($func);
    }
    public function commit()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'commit', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->commit();
    }
    public function rollback()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'rollback', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->rollback();
    }
    public function getClassMetadata($className)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getClassMetadata', array('className' => $className), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getClassMetadata($className);
    }
    public function createQuery($dql = '')
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'createQuery', array('dql' => $dql), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->createQuery($dql);
    }
    public function createNamedQuery($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'createNamedQuery', array('name' => $name), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->createNamedQuery($name);
    }
    public function createNativeQuery($sql, \Doctrine\ORM\Query\ResultSetMapping $rsm)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'createNativeQuery', array('sql' => $sql, 'rsm' => $rsm), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->createNativeQuery($sql, $rsm);
    }
    public function createNamedNativeQuery($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'createNamedNativeQuery', array('name' => $name), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->createNamedNativeQuery($name);
    }
    public function createQueryBuilder()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'createQueryBuilder', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->createQueryBuilder();
    }
    public function flush($entity = null)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'flush', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->flush($entity);
    }
    public function find($className, $id, $lockMode = null, $lockVersion = null)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'find', array('className' => $className, 'id' => $id, 'lockMode' => $lockMode, 'lockVersion' => $lockVersion), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->find($className, $id, $lockMode, $lockVersion);
    }
    public function getReference($entityName, $id)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getReference', array('entityName' => $entityName, 'id' => $id), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getReference($entityName, $id);
    }
    public function getPartialReference($entityName, $identifier)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getPartialReference', array('entityName' => $entityName, 'identifier' => $identifier), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getPartialReference($entityName, $identifier);
    }
    public function clear($entityName = null)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'clear', array('entityName' => $entityName), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->clear($entityName);
    }
    public function close()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'close', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->close();
    }
    public function persist($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'persist', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->persist($entity);
    }
    public function remove($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'remove', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->remove($entity);
    }
    public function refresh($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'refresh', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->refresh($entity);
    }
    public function detach($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'detach', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->detach($entity);
    }
    public function merge($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'merge', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->merge($entity);
    }
    public function copy($entity, $deep = false)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'copy', array('entity' => $entity, 'deep' => $deep), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->copy($entity, $deep);
    }
    public function lock($entity, $lockMode, $lockVersion = null)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'lock', array('entity' => $entity, 'lockMode' => $lockMode, 'lockVersion' => $lockVersion), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->lock($entity, $lockMode, $lockVersion);
    }
    public function getRepository($entityName)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getRepository', array('entityName' => $entityName), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getRepository($entityName);
    }
    public function contains($entity)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'contains', array('entity' => $entity), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->contains($entity);
    }
    public function getEventManager()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getEventManager', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getEventManager();
    }
    public function getConfiguration()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getConfiguration', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getConfiguration();
    }
    public function isOpen()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'isOpen', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->isOpen();
    }
    public function getUnitOfWork()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getUnitOfWork', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getUnitOfWork();
    }
    public function getHydrator($hydrationMode)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getHydrator', array('hydrationMode' => $hydrationMode), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getHydrator($hydrationMode);
    }
    public function newHydrator($hydrationMode)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'newHydrator', array('hydrationMode' => $hydrationMode), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->newHydrator($hydrationMode);
    }
    public function getProxyFactory()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getProxyFactory', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getProxyFactory();
    }
    public function initializeObject($obj)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'initializeObject', array('obj' => $obj), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->initializeObject($obj);
    }
    public function getFilters()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'getFilters', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->getFilters();
    }
    public function isFiltersStateClean()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'isFiltersStateClean', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->isFiltersStateClean();
    }
    public function hasFilters()
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, 'hasFilters', array(), $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        return $this->valueHolder75ada->hasFilters();
    }
    public static function staticProxyConstructor($initializer)
    {
        static $reflection;
        $reflection = $reflection ?? new \ReflectionClass(__CLASS__);
        $instance   = $reflection->newInstanceWithoutConstructor();
        \Closure::bind(function (\Doctrine\ORM\EntityManager $instance) {
            unset($instance->config, $instance->conn, $instance->metadataFactory, $instance->unitOfWork, $instance->eventManager, $instance->proxyFactory, $instance->repositoryFactory, $instance->expressionBuilder, $instance->closed, $instance->filterCollection, $instance->cache);
        }, $instance, 'Doctrine\\ORM\\EntityManager')->__invoke($instance);
        $instance->initializereacf4 = $initializer;
        return $instance;
    }
    protected function __construct(\Doctrine\DBAL\Connection $conn, \Doctrine\ORM\Configuration $config, \Doctrine\Common\EventManager $eventManager)
    {
        static $reflection;
        if (! $this->valueHolder75ada) {
            $reflection = $reflection ?? new \ReflectionClass('Doctrine\\ORM\\EntityManager');
            $this->valueHolder75ada = $reflection->newInstanceWithoutConstructor();
        \Closure::bind(function (\Doctrine\ORM\EntityManager $instance) {
            unset($instance->config, $instance->conn, $instance->metadataFactory, $instance->unitOfWork, $instance->eventManager, $instance->proxyFactory, $instance->repositoryFactory, $instance->expressionBuilder, $instance->closed, $instance->filterCollection, $instance->cache);
        }, $this, 'Doctrine\\ORM\\EntityManager')->__invoke($this);
        }
        $this->valueHolder75ada->__construct($conn, $config, $eventManager);
    }
    public function & __get($name)
    {
        $this->initializereacf4 && ($this->initializereacf4->__invoke($valueHolder75ada, $this, '__get', ['name' => $name], $this->initializereacf4) || 1) && $this->valueHolder75ada = $valueHolder75ada;
        if (isset(self::$publicPropertiesd4975[$name])) {
            return $this->valueHolder75ada->$name;
        }
        $realInstanceReflection = new \ReflectionClass('Doctrine\\ORM\\EntityManager');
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
        $realInstanceReflection = new \ReflectionClass('Doctrine\\ORM\\EntityManager');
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
        $realInstanceReflection = new \ReflectionClass('Doctrine\\ORM\\EntityManager');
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
        $realInstanceReflection = new \ReflectionClass('Doctrine\\ORM\\EntityManager');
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
        \Closure::bind(function (\Doctrine\ORM\EntityManager $instance) {
            unset($instance->config, $instance->conn, $instance->metadataFactory, $instance->unitOfWork, $instance->eventManager, $instance->proxyFactory, $instance->repositoryFactory, $instance->expressionBuilder, $instance->closed, $instance->filterCollection, $instance->cache);
        }, $this, 'Doctrine\\ORM\\EntityManager')->__invoke($this);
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
