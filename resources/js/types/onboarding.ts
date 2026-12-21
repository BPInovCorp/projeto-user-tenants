export type OnboardingStep = 'branding' | 'team' | 'checklist' | 'completed';

export type ChecklistKey =
    | 'organization_created'
    | 'branding_configured'
    | 'preferences_configured'
    | 'invite_first_member'
    | 'explore_dashboard';

export type OnboardingData = {
    current_step: OnboardingStep;
    is_completed: boolean;
    completed_at?: string | null;
    progress_percentage: number;
    total_items: number;
    completed_items: number;
};

export type ChecklistItem = {
    id: number;
    key: ChecklistKey;
    title: string;
    description: string | null;
    action_url: string | null;
    is_completed: boolean;
    completed_at: string | null;
    sort_order: number;
};

export type BrandingData = {
    primary_color: string;
    secondary_color: string;
    logo_path: string | null;
};
