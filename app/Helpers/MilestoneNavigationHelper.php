<?php

namespace App\Helpers;

use App\Services\MilestoneService;

class MilestoneNavigationHelper
{
    protected $milestoneService;

    public function __construct(MilestoneService $milestoneService)
    {
        $this->milestoneService = $milestoneService;
    }

    /**
     * Filter navigation items based on current milestone
     */
    public function filterNavigation(array $navigationItems): array
    {
        if (!$this->milestoneService->isMilestoneMode()) {
            return $navigationItems;
        }

        $enabledItems = $this->milestoneService->getEnabledNavigation();

        return array_filter($navigationItems, function ($item) use ($enabledItems) {
            $itemKey = $item['key'] ?? $item['name'] ?? '';
            return in_array($itemKey, $enabledItems);
        });
    }

    /**
     * Check if navigation item should be visible
     */
    public function isNavigationVisible(string $navigationKey): bool
    {
        return $this->milestoneService->isNavigationEnabled($navigationKey);
    }

    /**
     * Get milestone-aware navigation structure
     */
    public function getMilestoneNavigation(): array
    {
        $currentMilestone = $this->milestoneService->getCurrentMilestone();
        $enabledItems = $this->milestoneService->getEnabledNavigation();

        $navigation = [
            'milestone_info' => [
                'current' => $currentMilestone['name'],
                'version' => $currentMilestone['version'],
                'features_count' => count($currentMilestone['features'])
            ],
            'enabled_sections' => $enabledItems,
            'menu_items' => $this->buildMenuItems($enabledItems)
        ];

        return $navigation;
    }

    /**
     * Build menu items based on enabled sections
     */
    protected function buildMenuItems(array $enabledItems): array
    {
        $allMenuItems = [
            'dashboard' => [
                'name' => 'Dashboard',
                'icon' => 'fas fa-tachometer-alt',
                'route' => 'dashboard',
                'order' => 1
            ],
            'users' => [
                'name' => 'Users',
                'icon' => 'fas fa-users',
                'route' => 'users.index',
                'order' => 2,
                'children' => [
                    'customers' => ['name' => 'Customers', 'route' => 'users.customers'],
                    'manage' => ['name' => 'Manage Users', 'route' => 'users.index']
                ]
            ],
            'categories' => [
                'name' => 'Categories',
                'icon' => 'fas fa-tags',
                'route' => 'categories.index',
                'order' => 3,
                'children' => [
                    'categories' => ['name' => 'Categories', 'route' => 'categories.index'],
                    'subcategories' => ['name' => 'Subcategories', 'route' => 'subcategories.index']
                ]
            ],
            'addresses' => [
                'name' => 'Address Master',
                'icon' => 'fas fa-map-marked-alt',
                'route' => 'addresses.index',
                'order' => 4
            ],
            'services' => [
                'name' => 'Services',
                'icon' => 'fas fa-concierge-bell',
                'route' => 'services.index',
                'order' => 5
            ],
            'providers' => [
                'name' => 'Providers',
                'icon' => 'fas fa-user-tie',
                'route' => 'eProviders.list',
                'order' => 5,
                'children' => [
                    'list' => ['name' => 'All Providers', 'route' => 'eProviders.list'],
                    'pending' => ['name' => 'Pending Approval', 'route' => 'eProviders.pending'],
                    'verified' => ['name' => 'Verified', 'route' => 'eProviders.verified']
                ]
            ],
            'bookings' => [
                'name' => 'Bookings',
                'icon' => 'fas fa-calendar-check',
                'route' => 'bookings.index',
                'order' => 6,
                'children' => [
                    'all' => ['name' => 'All Bookings', 'route' => 'bookings.index'],
                    'pending' => ['name' => 'Pending', 'route' => 'bookings.pending'],
                    'active' => ['name' => 'Active', 'route' => 'bookings.active'],
                    'completed' => ['name' => 'Completed', 'route' => 'bookings.completed']
                ]
            ],
            'payments' => [
                'name' => 'Payments',
                'icon' => 'fas fa-credit-card',
                'route' => 'payments.index',
                'order' => 7,
                'children' => [
                    'transactions' => ['name' => 'Transactions', 'route' => 'payments.transactions'],
                    'refunds' => ['name' => 'Refunds', 'route' => 'payments.refunds'],
                    'payouts' => ['name' => 'Vendor Payouts', 'route' => 'payments.payouts']
                ]
            ],
            'notifications' => [
                'name' => 'Notifications',
                'icon' => 'fas fa-bell',
                'route' => 'notifications.index',
                'order' => 8,
                'children' => [
                    'templates' => ['name' => 'Templates', 'route' => 'notifications.templates'],
                    'send' => ['name' => 'Send Notification', 'route' => 'notifications.send'],
                    'history' => ['name' => 'History', 'route' => 'notifications.history']
                ]
            ],
            'analytics' => [
                'name' => 'Analytics',
                'icon' => 'fas fa-chart-bar',
                'route' => 'analytics.index',
                'order' => 9,
                'children' => [
                    'overview' => ['name' => 'Overview', 'route' => 'analytics.overview'],
                    'bookings' => ['name' => 'Booking Analytics', 'route' => 'analytics.bookings'],
                    'revenue' => ['name' => 'Revenue', 'route' => 'analytics.revenue']
                ]
            ],
            'monitoring' => [
                'name' => 'Monitoring',
                'icon' => 'fas fa-heartbeat',
                'route' => 'monitoring.index',
                'order' => 10,
                'children' => [
                    'system' => ['name' => 'System Health', 'route' => 'monitoring.system'],
                    'performance' => ['name' => 'Performance', 'route' => 'monitoring.performance'],
                    'logs' => ['name' => 'Logs', 'route' => 'monitoring.logs']
                ]
            ],
            'settings' => [
                'name' => 'Settings',
                'icon' => 'fas fa-cog',
                'route' => 'settings.index',
                'order' => 11,
                'children' => [
                    'general' => ['name' => 'General', 'route' => 'settings.general'],
                    'system' => ['name' => 'System', 'route' => 'settings.system']
                ]
            ]
        ];

        // Filter and sort menu items
        $menuItems = [];
        foreach ($enabledItems as $itemKey) {
            if (isset($allMenuItems[$itemKey])) {
                $menuItems[$itemKey] = $allMenuItems[$itemKey];
            }
        }

        // Sort by order
        uasort($menuItems, function ($a, $b) {
            return ($a['order'] ?? 999) <=> ($b['order'] ?? 999);
        });

        return $menuItems;
    }

    /**
     * Get milestone progress for navigation display
     */
    public function getMilestoneProgress(): array
    {
        return $this->milestoneService->getMilestoneProgress();
    }

    /**
     * Check if user can access a specific route based on milestone
     */
    public function canAccessRoute(string $routeName): bool
    {
        // Map routes to navigation keys
        $routeMapping = [
            'categories.*' => 'categories',
            'addresses.*' => 'addresses',
            'services.*' => 'services',
            'vendors.*' => 'vendors',
            'bookings.*' => 'bookings',
            'payments.*' => 'payments',
            'notifications.*' => 'notifications',
            'analytics.*' => 'analytics',
            'monitoring.*' => 'monitoring',
            'users.*' => 'users',
            'settings.*' => 'settings',
            'dashboard' => 'dashboard'
        ];

        foreach ($routeMapping as $pattern => $navigationKey) {
            if (fnmatch($pattern, $routeName)) {
                return $this->isNavigationVisible($navigationKey);
            }
        }

        return true; // Allow access if no mapping found
    }
}
