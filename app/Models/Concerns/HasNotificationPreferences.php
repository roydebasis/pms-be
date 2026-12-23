<?php

namespace App\Models\Concerns;

/**
 * Shared notification-preference shape for staff users and renters. Stored as
 * a nullable JSON column and always returned merged with the contract defaults
 * so clients never receive a partial tree.
 */
trait HasNotificationPreferences
{
    /**
     * @return array{channels: array{email: bool, sms: bool, push: bool}, categories: array{rent_due: bool, maintenance_updates: bool, announcements: bool}}
     */
    public static function defaultNotificationPreferences(): array
    {
        return [
            'channels' => [
                'email' => true,
                'sms' => false,
                'push' => false,
            ],
            'categories' => [
                'rent_due' => true,
                'maintenance_updates' => true,
                'announcements' => true,
            ],
        ];
    }

    /**
     * @param  array{channels?: array<string, bool>, categories?: array<string, bool>}  $incoming
     * @return array{channels: array{email: bool, sms: bool, push: bool}, categories: array{rent_due: bool, maintenance_updates: bool, announcements: bool}}
     */
    public function mergeNotificationPreferences(array $incoming): array
    {
        $current = $this->resolvedNotificationPreferences();

        foreach (['channels', 'categories'] as $group) {
            $values = is_array($incoming[$group] ?? null) ? $incoming[$group] : [];

            foreach (array_keys($current[$group]) as $key) {
                if (array_key_exists($key, $values)) {
                    $current[$group][$key] = (bool) $values[$key];
                }
            }
        }

        return $current;
    }

    /**
     * @return array{channels: array{email: bool, sms: bool, push: bool}, categories: array{rent_due: bool, maintenance_updates: bool, announcements: bool}}
     */
    public function resolvedNotificationPreferences(): array
    {
        $defaults = self::defaultNotificationPreferences();
        $stored = is_array($this->notification_preferences) ? $this->notification_preferences : [];
        $channels = is_array($stored['channels'] ?? null) ? $stored['channels'] : [];
        $categories = is_array($stored['categories'] ?? null) ? $stored['categories'] : [];

        return [
            'channels' => [
                'email' => (bool) ($channels['email'] ?? $defaults['channels']['email']),
                'sms' => (bool) ($channels['sms'] ?? $defaults['channels']['sms']),
                'push' => (bool) ($channels['push'] ?? $defaults['channels']['push']),
            ],
            'categories' => [
                'rent_due' => (bool) ($categories['rent_due'] ?? $defaults['categories']['rent_due']),
                'maintenance_updates' => (bool) ($categories['maintenance_updates'] ?? $defaults['categories']['maintenance_updates']),
                'announcements' => (bool) ($categories['announcements'] ?? $defaults['categories']['announcements']),
            ],
        ];
    }
}
