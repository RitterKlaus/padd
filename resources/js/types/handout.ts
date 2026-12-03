export type Handout = {
    id: number;
    title: string;
    body: string;
    theme: string;
    is_active: boolean;
    is_visible: boolean;
};

export type ThemeOption = {
    value: string;
    label: string;
};
