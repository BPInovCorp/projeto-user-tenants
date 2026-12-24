import type { Auth } from './auth';
import type { TenantSharedData } from './tenant';

export * from './auth';
export * from './navigation';
export * from './onboarding';
export * from './subscription';
export * from './tenant';
export * from './ui';

export type SharedData = {
    name: string;
    auth: Auth;
    tenantContext: TenantSharedData;
    flash: {
        success: string | null;
        error: string | null;
    };
    sidebarOpen: boolean;
    [key: string]: unknown;
};
