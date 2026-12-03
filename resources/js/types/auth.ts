export type PerfilUsuarioValue = 'admin' | 'gestor' | 'operador';

export type AuthBadgeTone =
    | 'neutral'
    | 'accent'
    | 'success'
    | 'warning'
    | 'danger';

export type User = {
    id: number;
    name: string;
    email: string;
    perfil: PerfilUsuarioValue;
    perfil_label: string;
    perfil_tone?: AuthBadgeTone;
    ativo: boolean;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    [key: string]: unknown;
};

export type AuthPermissions = {
    manageUsers: boolean;
    manageCadastros?: boolean;
};

export type Auth = {
    user: User | null;
    can?: AuthPermissions;
};

export type FlashMessages = {
    success: string | null;
    error: string | null;
};
