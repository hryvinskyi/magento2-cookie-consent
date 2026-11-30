<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Harness;

use Magento\Framework\Interception\PluginListInterface;
use Magento\Framework\ObjectManager\ObjectManager;
use Magento\Framework\Session\SessionManager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Empties the session managers of an application the test framework has discarded, so the application can be freed
 *
 * A session manager that starts a session registers its own `writeClose()` as a shutdown function, and the process
 * keeps that callback, and so the session manager and every object it reaches, until it exits. A test with app
 * isolation discards the whole application it ran in, but the session managers of that application stay reachable
 * from their shutdown callbacks, and with them the configuration, the containers' factories and the rest of the
 * object graph: about twelve megabytes for each isolated test that started a session, which an administrator's
 * page test always does.
 *
 * The session managers the application holds are remembered when a test ends, before the framework discards the
 * application; a proxy's subject is remembered with it, since the framework resets the proxy. When the next test
 * starts preparing, each remembered session manager the current application no longer holds has every reference
 * it keeps dropped, and its plugin list swapped for one with no plugins. Its shutdown callback then only closes the
 * session, as `writeClose()` does, and reaches nothing else. A session manager the current application still holds
 * is left as it is.
 */
class DiscardedSessions
{
    private const SUBJECT = '_subject';
    private const PLUGIN_LIST = 'pluginList';

    /**
     * The remembered session managers, by object id
     *
     * @var array<int, \WeakReference<SessionManager>>
     */
    private array $remembered = [];

    /**
     * @param PluginListInterface $noPlugins
     */
    public function __construct(private readonly PluginListInterface $noPlugins)
    {
    }

    /**
     * Remember the session managers the current application holds
     *
     * @return void
     */
    public function remember(): void
    {
        foreach ($this->held() as $id => $session) {
            $this->remembered[$id] = \WeakReference::create($session);
        }
    }

    /**
     * Empty every remembered session manager the current application no longer holds
     *
     * @return void
     */
    public function releaseDiscarded(): void
    {
        $held = $this->held();
        foreach ($this->remembered as $id => $reference) {
            $session = $reference->get();
            if ($session === null) {
                unset($this->remembered[$id]);
                continue;
            }
            if (($held[$id] ?? null) === $session) {
                continue;
            }
            $this->empty($session);
            unset($this->remembered[$id]);
        }
    }

    /**
     * The session managers the current application holds: its shared ones, and the subjects of its shared proxies
     *
     * @return array<int, SessionManager>
     */
    private function held(): array
    {
        $sessions = [];
        foreach ($this->sharedObjects() as $object) {
            if (!$object instanceof SessionManager) {
                continue;
            }
            $sessions[spl_object_id($object)] = $object;
            $subject = $this->subjectOf($object);
            if ($subject !== null) {
                $sessions[spl_object_id($subject)] = $subject;
            }
        }

        return $sessions;
    }

    /**
     * The objects the test framework's container shares now
     *
     * @return list<object>
     */
    private function sharedObjects(): array
    {
        $container = Bootstrap::getObjectManager();
        if (!$container instanceof ObjectManager) {
            return [];
        }
        $shared = (new \ReflectionProperty(ObjectManager::class, '_sharedInstances'))->getValue($container);
        if (!is_array($shared)) {
            return [];
        }

        return array_values(array_filter($shared, 'is_object'));
    }

    /**
     * The session manager a generated proxy has created, if any
     *
     * @param SessionManager $session
     * @return SessionManager|null
     */
    private function subjectOf(SessionManager $session): ?SessionManager
    {
        $object = new \ReflectionObject($session);
        if (!$object->hasProperty(self::SUBJECT)) {
            return null;
        }
        $property = $object->getProperty(self::SUBJECT);
        $subject = $property->isInitialized($session) ? $property->getValue($session) : null;

        return $subject instanceof SessionManager ? $subject : null;
    }

    /**
     * Drop every object and array the session manager keeps, and give it a plugin list with no plugins
     *
     * @param SessionManager $session
     * @return void
     */
    private function empty(SessionManager $session): void
    {
        for ($class = new \ReflectionObject($session); $class !== false; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                if ($property->isStatic()
                    || $property->isReadOnly()
                    || $property->getDeclaringClass()->getName() !== $class->getName()
                    || !$property->isInitialized($session)
                ) {
                    continue;
                }
                $this->emptyProperty($session, $property);
            }
        }
    }

    /**
     * Drop what one property keeps, where its type allows
     *
     * @param SessionManager $session
     * @param \ReflectionProperty $property
     * @return void
     */
    private function emptyProperty(SessionManager $session, \ReflectionProperty $property): void
    {
        if ($property->getName() === self::PLUGIN_LIST) {
            $property->setValue($session, $this->noPlugins);
            return;
        }
        $value = $property->getValue($session);
        $type = $property->getType();
        if (is_object($value) && ($type === null || $type->allowsNull())) {
            $property->setValue($session, null);
            return;
        }
        if (is_array($value)) {
            $property->setValue($session, []);
        }
    }
}
