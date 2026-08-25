<?php

namespace App\Support;

final class TenantPortalPermissions
{
    public const ROLE = 'tenant';

    public const ALL = [
        'tenant.dashboard',
        'tenant.profile.view',
        'tenant.room.view',
        'tenant.contract.view',
        'tenant.bill.view',
        'tenant.payment.view',
        'tenant.announcement.view',
        'tenant.maintenance.view',
        'tenant.maintenance.create',
        'tenant.document.view',
        'tenant.notification.view',
    ];
}
