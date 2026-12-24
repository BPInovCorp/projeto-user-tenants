export type TenantSetting = {
    id?: number;
    timezone: string;
    locale: string;
    date_format: string;
    theme: string;
    logo_path?: string | null;
    primary_color?: string;
    secondary_color?: string;
    notifications_enabled?: boolean;
    preferences?: Record<string, unknown> | null;
};

import type { QuotaData, SubscriptionData } from './subscription';

export type ActiveTenant = {
    id: number;
    name: string;
    slug: string;
    is_owner: boolean;
    role: string | null;
    role_label: string | null;
    permissions: string[];
    setting: TenantSetting | null;
    subscription?: SubscriptionData | null;
    quota?: QuotaData | null;
    onboarding?: {
        current_step: string;
        is_completed: boolean;
    } | null;
};

export type AccessibleTenant = {
    id: number;
    name: string;
    slug: string;
    logo_path?: string | null;
    is_current: boolean;
};

export type TenantSharedData = {
    active: ActiveTenant | null;
    accessible: AccessibleTenant[];
    can_create: boolean;
};

export type TenantListItem = {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    is_owner: boolean;
    is_current: boolean;
    role: string | null;
    role_label: string | null;
    permissions: string[];
    owner: {
        id: number;
        name: string | null;
        email: string | null;
    };
    setting: TenantSetting | null;
};
