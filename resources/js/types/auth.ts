export type User = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'reviewer' | 'coordinator';
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    can: {
        manageAcademic: boolean;
        performReviews: boolean;
        viewReports: boolean;
    };
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
