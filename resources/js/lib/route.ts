const routes: Record<string, string> = {
    home: '/',
    dashboard: '/dashboard',
    'tenants.index': '/tenants',
    'tenants.store': '/tenants',
    'tenants.switch': '/tenants/:tenant/switch',
    'tenants.destroy': '/tenants/:tenant',
    'tenant.settings.edit': '/tenant/settings',
    'tenant.settings.update': '/tenant/settings',
    'tenant.members.index': '/tenant/members',
    'tenant.members.store': '/tenant/members',
    'onboarding.wizard.show': '/onboarding',
    'onboarding.branding.update': '/onboarding/branding',
    'onboarding.member.invite': '/onboarding/invite',
    'onboarding.team.skip': '/onboarding/team/skip',
    'onboarding.checklist.index': '/onboarding/checklist',
    'onboarding.checklist.complete': '/onboarding/checklist/complete',
    'subscription.billing.index': '/billing',
    'subscription.billing.upgrade': '/billing/upgrade',
    'subscription.billing.downgrade': '/billing/downgrade',
    'subscription.billing.downgrade.immediate': '/billing/downgrade/immediate',
    'subscription.billing.cancel': '/billing/cancel',
    'subscription.audit-logs.index': '/billing/audit-logs',
};

export function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string {
    let url = routes[name] ?? `/${name.replace(/\./g, '/')}`;

    if (params && typeof params === 'object') {
        if (Array.isArray(params)) {
            for (const param of params) {
                url = url.replace(/:[a-zA-Z0-9_]+/, String(param));
            }
        } else {
            for (const [key, value] of Object.entries(params)) {
                if (url.includes(`:${key}`)) {
                    url = url.replace(`:${key}`, String(value));
                } else if (url.includes(`{${key}}`)) {
                    url = url.replace(`{${key}}`, String(value));
                }
            }
        }
    }

    return url;
}

declare global {
    interface Window {
        route: typeof route;
    }
}
